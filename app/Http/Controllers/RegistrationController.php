<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AuditLogger;
use App\Services\EmployeeRegistrationService;
use App\Services\RegistrationTokenService;
use App\Services\WorkerLoginNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RegistrationController extends Controller
{
    // -----------------------------------------------------------------
    // Path A: guest self-registration (gated by daily 6-digit token)
    // -----------------------------------------------------------------

    public function showToken(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('registration.token');
    }

    public function verifyToken(Request $request, RegistrationTokenService $tokens): RedirectResponse
    {
        $tokens->assertNotBlocked();

        $data = $request->validate([
            'access_token' => ['required', 'digits:6'],
        ], [
            'access_token.required' => 'Masukkan token akses registrasi 6 digit.',
            'access_token.digits' => 'Token akses harus terdiri dari 6 angka.',
        ]);

        if (! $tokens->verify($data['access_token'])) {
            $tokens->recordFailure();
            $remaining = $tokens->remainingAttempts();

            if ($remaining === 0) {
                return back()->withErrors([
                    'access_token' => 'Token salah berulang kali. Akses registrasi diblock sementara selama 15 menit.',
                ])->onlyInput('access_token');
            }

            return back()->withErrors([
                'access_token' => "Token akses tidak valid. Sisa percobaan: {$remaining}.",
            ])->onlyInput('access_token');
        }

        $tokens->resetFailures();
        $request->session()->put('registration_token_verified_at', now()->timestamp);
        $request->session()->regenerate();

        AuditLogger::log('registration.token_verified', null, 'registration_token', 1, [
            'expires_at_wib' => $tokens->expiresAtWib()->format('Y-m-d H:i:s'),
        ]);

        return redirect()->route('register.form');
    }

    public function showForm(): View
    {
        return view('registration.form', ['feeConfig' => app(\App\Services\TransferFeeService::class)->config()]);
    }

    public function store(Request $request, EmployeeRegistrationService $service): RedirectResponse
    {
        $data = $this->validateRegistration($request, true);

        $employee = $service->createSelfRegistered($data, $request->file('ktp'));
        $request->session()->forget('registration_token_verified_at');

        return redirect()->route('login')->with(
            'success',
            "Registrasi berhasil dikirim dengan ID Pekerja {$employee->employee_code}. Akun Anda berstatus Pending; ID Login akan dikirim ke email setelah diverifikasi Admin."
        );
    }

    // -----------------------------------------------------------------
    // Path B & verification: Admin only (backend-enforced)
    // -----------------------------------------------------------------

    public function manualCreate(): View
    {
        return view('registration.manual', ['feeConfig' => app(\App\Services\TransferFeeService::class)->config()]);
    }

    public function manualStore(Request $request, EmployeeRegistrationService $service): RedirectResponse
    {
        $data = $this->validateRegistration($request, false);

        $employee = $service->createManual($data, $request->user()->id);
        $sent = app(WorkerLoginNotificationService::class)->send($employee, true, $request->user()->id);

        return redirect()->route('registration.verifications.index', ['status' => 'approved'])
            ->with('success', "Pekerja {$employee->full_name} (ID Login: {$employee->employee_code}) berhasil ditambahkan manual dan langsung Approved. "
                .($sent ? 'ID Login telah dikirim ke email pekerja.' : 'Pengiriman email ID Login gagal; sampaikan ID Login secara aman.'));
    }

    public function verificationIndex(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'pending');

        $query = Employee::query()
            ->with(['ktpVerifier', 'registrationDecider', 'user'])
            ->whereNotNull('email')
            ->when($q !== '', function ($sub) use ($q) {
                $sub->where(function ($inner) use ($q) {
                    $inner->where('full_name', 'like', "%{$q}%")
                        ->orWhere('employee_code', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($sub) => $sub->where('registration_status', $status))
            ->orderByDesc('id');

        $employees = $query->paginate(15)->withQueryString();

        $counts = [
            'pending' => Employee::query()->where('registration_status', 'pending')->count(),
            'approved' => Employee::query()->where('registration_status', 'approved')->whereNotNull('email')->count(),
            'rejected' => Employee::query()->where('registration_status', 'rejected')->count(),
        ];

        return view('registration.verifications.index', compact('employees', 'q', 'status', 'counts'));
    }

    public function showKtp(Employee $employee): Response
    {
        abort_unless($employee->registration_status === 'pending', 404);
        abort_unless($employee->ktp_path, 404);

        $path = app(EmployeeRegistrationService::class)->ktpAbsolutePath($employee);
        abort_unless($path && is_file($path), 404);

        AuditLogger::log('registration.ktp_viewed', auth()->user()?->id, 'employee', $employee->id, [
            'employee_code' => $employee->employee_code,
        ]);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return response(file_get_contents($path), 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="ktp-verification"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, Employee $employee, EmployeeRegistrationService $service): RedirectResponse
    {
        $data = $request->validate([
            'ktp_name_match' => ['required', 'accepted'],
            'ktp_address_match' => ['required', 'accepted'],
            'ktp_account_holder_match' => ['required', 'accepted'],
            'verification_note' => ['nullable', 'string', 'max:500'],
        ], [
            'ktp_name_match.required' => 'Konfirmasi kecocokan nama lengkap dengan KTP wajib dicentang.',
            'ktp_address_match.required' => 'Konfirmasi kecocokan alamat KTP wajib dicentang.',
            'ktp_account_holder_match.required' => 'Konfirmasi kecocokan nama pemilik rekening dengan KTP wajib dicentang.',
        ]);

        try {
            $approved = $service->approve(
                $employee,
                $request->user()->id,
                [
                    'name' => true,
                    'address' => true,
                    'account_holder' => true,
                ],
                $data['verification_note'] ?? null
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $sent = app(WorkerLoginNotificationService::class)->send($approved, false, $request->user()->id);

        return back()->with('success', "Registrasi {$approved->employee_code} disetujui. KTP telah dihapus permanen, akun pekerja diaktifkan. "
            .($sent ? 'ID Login telah dikirim ke email pekerja.' : 'Pengiriman email ID Login gagal; sampaikan ID Login secara aman.'));
    }

    public function reject(Request $request, Employee $employee, EmployeeRegistrationService $service): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $service->reject($employee, $request->user()->id, $data['reason']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "Registrasi {$employee->employee_code} ditolak. KTP telah dihapus permanen.");
    }

    // -----------------------------------------------------------------
    // Authorized token view/rotation (Super Admin or permitted Admin)
    // -----------------------------------------------------------------

    public function showTokenManagement(Request $request, RegistrationTokenService $tokens): View|Response
    {
        abort_unless($request->user()->canManageRegistrationToken(), 403, 'Anda tidak memiliki izin mengelola token registrasi.');

        $token = $tokens->active($request->user()->id);
        $plain = $tokens->revealPlain($token);
        $expiresAtWib = $tokens->expiresAtWib();
        $canRotate = $request->user()->canManageRegistrationToken();

        return response()
            ->view('registration.token-management', compact('token', 'plain', 'expiresAtWib', 'canRotate'))
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function rotateToken(Request $request, RegistrationTokenService $tokens): RedirectResponse
    {
        abort_unless($request->user()->canManageRegistrationToken(), 403, 'Anda tidak memiliki izin mengelola token registrasi.');

        $tokens->rotate($request->user()->id);
        AuditLogger::log('registration.token_manual_rotate', $request->user()->id, 'registration_token', 1);

        return redirect()->route('registration.token.index')->with('success', 'Token registrasi harian berhasil dirotasi. Token lama langsung tidak berlaku.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRegistration(Request $request, bool $requireKtp): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'min:3', 'max:120'],
            'bank_account_no' => ['required', 'string', 'min:5', 'max:50'],
            'bank_name' => ['required', 'string', 'max:80'],
            'bank_account_name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'min:8', 'max:30'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'address_ktp' => ['required', 'string', 'min:10', 'max:2000'],
            'emergency_contact_name' => ['required', 'string', 'max:120'],
            'emergency_contact_phone' => ['required', 'string', 'min:8', 'max:30'],
            'education' => ['required', 'string', 'max:100'],
            'first_work_date' => ['nullable', 'date'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($requireKtp) {
            $rules['ktp'] = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        }

        return $request->validate($rules, [
            'full_name.required' => 'Nama lengkap sesuai KTP wajib diisi.',
            'bank_account_no.required' => 'Nomor rekening wajib diisi.',
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_name.required' => 'Nama pemilik rekening wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'address_ktp.required' => 'Alamat sesuai KTP wajib diisi.',
            'ktp.required' => 'Upload KTP wajib dilakukan.',
            'ktp.max' => 'Ukuran file KTP maksimal 4 MB.',
            'emergency_contact_name.required' => 'Nama kontak darurat wajib diisi.',
            'emergency_contact_phone.required' => 'Nomor telepon kontak darurat wajib diisi.',
            'education.required' => 'Pendidikan terakhir wajib diisi.',
        ]);
    }
}
