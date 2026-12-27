<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeRegistrationService
{
    public const KTP_DISK = 'ktp_private';
    public const KTP_DIRECTORY = 'ktp';

    /**
     * Generate unique JDA-XXXX Worker ID with a cache lock plus unique DB constraint guard.
     * Safe against concurrent self-registration and manual admin creation.
     */
    public function generateEmployeeCode(): string
    {
        $locked = Cache::lock('employee_code_generation', 10)->block(5, function () {
            $base = ((int) Employee::withTrashed()->max('id')) + 1;

            for ($i = 0; $i < 200; $i++) {
                $code = 'JDA-'.str_pad((string) ($base + $i), 4, '0', STR_PAD_LEFT);
                if (! Employee::withTrashed()->where('employee_code', $code)->exists()) {
                    return $code;
                }
            }

            for ($i = 0; $i < 50; $i++) {
                $code = 'JDA-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
                if (! Employee::withTrashed()->where('employee_code', $code)->exists()) {
                    return $code;
                }
            }

            return null;
        });

        if (! $locked) {
            throw ValidationException::withMessages(['employee_code' => 'Gagal membuat Kode Pekerja karena proses bersamaan. Silakan coba lagi.']);
        }

        return $locked;
    }

    /**
     * Path A: worker self-registration with KTP upload. Always pending until Admin verification.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSelfRegistered(array $data, UploadedFile $ktp): Employee
    {
        return DB::transaction(function () use ($data, $ktp) {
            $code = $this->safeGenerateCode();
            $user = User::create([
                'login_id' => $code,
                'name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['whatsapp'],
                'password' => Hash::make($data['password']),
                'role' => UserRole::WORKER->value,
                'is_active' => false,
            ]);

            $employee = Employee::create($this->employeePayload($data, $user->id, 'pending', 'inactive', null, $code));

            try {
                $path = $this->storeKtp($employee->id, $ktp);
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['ktp' => 'Gagal menyimpan file KTP secara aman. Silakan coba lagi.']);
            }

            $employee->update(['ktp_path' => $path]);

            AuditLogger::log('registration.self_submitted', null, 'employee', $employee->id, [
                'employee_code' => $employee->employee_code,
                'email' => $employee->email,
                'ktp_stored_privately' => true,
            ]);

            return $employee->fresh();
        });
    }

    /**
     * Path B: Admin manual registration. Immediately Approved, no KTP upload needed.
     *
     * @param  array<string, mixed>  $data
     */
    public function createManual(array $data, int $actorUserId): Employee
    {
        return DB::transaction(function () use ($data, $actorUserId) {
            $code = $this->safeGenerateCode();
            $user = User::create([
                'login_id' => $code,
                'name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['whatsapp'],
                'password' => Hash::make($data['password']),
                'role' => UserRole::WORKER->value,
                'is_active' => true,
            ]);

            $employee = Employee::create($this->employeePayload($data, $user->id, 'approved', 'active', $actorUserId, $code));

            AuditLogger::log('registration.manual_created', $actorUserId, 'employee', $employee->id, [
                'employee_code' => $employee->employee_code,
                'email' => $employee->email,
                'status' => 'approved',
            ]);

            return $employee->fresh();
        });
    }

    /**
     * Admin approves a self-registered worker after matching KTP against
     * full name, KTP address, and bank account holder name.
     * KTP file is permanently deleted; only verification fact/admin/time remain.
     *
     * @param  array<string, bool>  $checks
     */
    public function approve(Employee $employee, int $actorUserId, array $checks = [], ?string $note = null): Employee
    {
        return DB::transaction(function () use ($employee, $actorUserId, $checks, $note) {
            $locked = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            if ($locked->registration_status === 'approved') {
                // Retry-safe: already decided; ensure no KTP file remains.
                if ($locked->ktp_path) {
                    $this->forceDeleteKtp($locked->ktp_path);
                    $locked->update(['ktp_path' => null, 'ktp_deleted_at' => now()]);
                }

                return $locked->fresh();
            }
            if ($locked->registration_status !== 'pending') {
                throw ValidationException::withMessages(['employee' => 'Registrasi ini sudah ditolak dan tidak dapat disetujui.']);
            }

            $oldPath = $locked->ktp_path;
            if ($oldPath && ! $this->forceDeleteKtp($oldPath)) {
                throw ValidationException::withMessages(['ktp' => 'Gagal menghapus file KTP permanen. Persetujuan dibatalkan untuk menjaga keamanan data.']);
            }

            $locked->update([
                'registration_status' => 'approved',
                'status' => 'active',
                'ktp_verified_by' => $actorUserId,
                'ktp_verified_at' => now(),
                'ktp_path' => null,
                'ktp_deleted_at' => $locked->ktp_deleted_at ?? now(),
                'registration_decision_by' => $actorUserId,
                'registration_decision_at' => now(),
                'registration_rejection_reason' => null,
                'notes' => $note ? trim(($locked->notes ? $locked->notes."\n" : '').'[Verifikasi KTP] '.$note) : $locked->notes,
                'updated_by' => $actorUserId,
            ]);

            $locked->user?->update([
                'is_active' => true,
                'login_id' => $locked->employee_code,
            ]);

            AuditLogger::log('registration.approved', $actorUserId, 'employee', $locked->id, [
                'employee_code' => $locked->employee_code,
                'ktp_matches' => $checks,
                'ktp_deleted_permanently' => true,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Final rejection: KTP permanently deleted, account remains inactive.
     */
    public function reject(Employee $employee, int $actorUserId, string $reason): Employee
    {
        return DB::transaction(function () use ($employee, $actorUserId, $reason) {
            $locked = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            if ($locked->registration_status === 'rejected') {
                if ($locked->ktp_path) {
                    $this->forceDeleteKtp($locked->ktp_path);
                    $locked->update(['ktp_path' => null, 'ktp_deleted_at' => now()]);
                }

                return $locked->fresh();
            }
            if ($locked->registration_status !== 'pending') {
                throw ValidationException::withMessages(['employee' => 'Hanya registrasi Pending yang dapat ditolak.']);
            }

            $oldPath = $locked->ktp_path;
            if ($oldPath && ! $this->forceDeleteKtp($oldPath)) {
                throw ValidationException::withMessages(['ktp' => 'Gagal menghapus file KTP permanen. Penolakan dibatalkan.']);
            }

            $locked->update([
                'registration_status' => 'rejected',
                'status' => 'inactive',
                'ktp_verified_by' => $actorUserId,
                'ktp_verified_at' => now(),
                'ktp_path' => null,
                'ktp_deleted_at' => $locked->ktp_deleted_at ?? now(),
                'registration_decision_by' => $actorUserId,
                'registration_decision_at' => now(),
                'registration_rejection_reason' => $reason,
                'updated_by' => $actorUserId,
            ]);

            $locked->user?->update(['is_active' => false]);

            AuditLogger::log('registration.rejected', $actorUserId, 'employee', $locked->id, [
                'employee_code' => $locked->employee_code,
                'reason' => $reason,
                'ktp_deleted_permanently' => true,
            ]);

            return $locked->fresh();
        });
    }

    public function ktpAbsolutePath(Employee $employee): ?string
    {
        if (! $employee->ktp_path || $employee->registration_status !== 'pending') {
            return null;
        }

        $disk = Storage::disk(self::KTP_DISK);
        $path = $this->safePath($employee->ktp_path);

        return $path && $disk->exists($path) ? $disk->path($path) : null;
    }

    /**
     * Delete any orphaned KTP files not referenced by a pending registration.
     *
     * @return int number of files deleted
     */
    public function cleanupOrphanedKtpFiles(): int
    {
        $disk = Storage::disk(self::KTP_DISK);
        $activePaths = Employee::query()
            ->where('registration_status', 'pending')
            ->whereNotNull('ktp_path')
            ->pluck('ktp_path')
            ->map(fn ($p) => $this->safePath((string) $p))
            ->filter()
            ->all();

        $deleted = 0;
        foreach ($disk->files(self::KTP_DIRECTORY) as $file) {
            if (! in_array($file, $activePaths, true) && $disk->delete($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function safeGenerateCode(): string
    {
        try {
            return $this->generateEmployeeCode();
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['employee_code' => 'Gagal membuat Kode Pekerja unik. Silakan coba lagi.']);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function employeePayload(array $data, int $userId, string $registrationStatus, string $status, ?int $actorUserId, ?string $code = null): array
    {
        $code = $code ?? $this->safeGenerateCode();

        return [
            'user_id' => $userId,
            'employee_code' => $code,
            'full_name' => $data['full_name'],
            'phone' => $data['whatsapp'],
            'whatsapp' => $data['whatsapp'],
            'email' => $data['email'],
            'bank_name' => $data['bank_name'],
            'bank_account_no' => $data['bank_account_no'],
            'bank_account_name' => $data['bank_account_name'],
            'address_ktp' => $data['address_ktp'],
            'emergency_contact_name' => $data['emergency_contact_name'],
            'emergency_contact_phone' => $data['emergency_contact_phone'],
            'education' => $data['education'],
            'first_work_date' => $data['first_work_date'] ?? null,
            'status' => $status,
            'registration_status' => $registrationStatus,
            'registration_decision_by' => $actorUserId,
            'registration_decision_at' => $actorUserId ? now() : null,
            'created_by' => $actorUserId,
            'updated_by' => $actorUserId,
        ];
    }

    private function storeKtp(int $employeeId, UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages(['ktp' => 'Format KTP harus JPG, JPEG, PNG, atau WEBP.']);
        }

        $filename = $employeeId.'-'.Str::random(24).'.'.$ext;
        $path = self::KTP_DIRECTORY.'/'.$filename;

        $stored = Storage::disk(self::KTP_DISK)->putFileAs(self::KTP_DIRECTORY, $file, $filename, 'private');
        if (! $stored) {
            throw new \RuntimeException('KTP storage failed');
        }

        return $path;
    }

    private function forceDeleteKtp(string $path): bool
    {
        $safe = $this->safePath($path);
        if (! $safe) {
            AuditLogger::log('registration.ktp_delete_failed', null, 'employee', null, ['reason' => 'invalid_path']);

            return false;
        }

        $disk = Storage::disk(self::KTP_DISK);
        try {
            if (! $disk->exists($safe)) {
                return true; // already permanently removed: retry-safe
            }

            return (bool) $disk->delete($safe);
        } catch (\Throwable $e) {
            AuditLogger::log('registration.ktp_delete_failed', null, 'employee', null, ['reason' => 'storage_error']);

            return false;
        }
    }

    private function safePath(string $path): ?string
    {
        $prefix = self::KTP_DIRECTORY.'/';
        if (! str_starts_with($path, $prefix) || str_contains($path, '..')) {
            return null;
        }

        $name = basename($path);
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }

        return $prefix.$name;
    }
}
