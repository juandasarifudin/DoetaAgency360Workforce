<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceToken;
use App\Models\Location;
use App\Models\ShiftAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const TOKEN_TTL_SECONDS = 60; // dynamic QR refresh window
    public const TOKEN_GRACE_SECONDS = 30; // accept previous token briefly to reduce scan race

    public function createToken(int $locationId, ?int $divisionId, string $workDate, int $creatorUserId): AttendanceToken
    {
        $plain = strtoupper(Str::random(10));

        return AttendanceToken::create([
            'location_id' => $locationId,
            'division_id' => $divisionId,
            'work_date' => $workDate,
            'token_hash' => hash('sha256', $plain),
            'token_plain' => $plain,
            'expires_at' => now()->addSeconds(self::TOKEN_TTL_SECONDS),
            'created_by' => $creatorUserId,
        ]);
    }

    public function resolveValidToken(string $plain): AttendanceToken
    {
        $hash = hash('sha256', strtoupper(trim($plain)));
        $token = AttendanceToken::query()
            ->where('token_hash', $hash)
            ->where('expires_at', '>=', now()->subSeconds(self::TOKEN_GRACE_SECONDS))
            ->latest('id')
            ->first();

        if (! $token) {
            throw ValidationException::withMessages(['token' => 'QR/token absensi tidak valid atau sudah kedaluwarsa. Minta PIC menampilkan QR terbaru.']);
        }

        return $token;
    }

    /**
     * @param array{lat:float,lng:float,accuracy_m?:int|null,captured_at?:string|null} $gps
     */
    public function checkInWithToken(ShiftAssignment $assignment, AttendanceToken $token, int $actorUserId, array $gps): Attendance
    {
        return DB::transaction(function () use ($assignment, $token, $actorUserId, $gps) {
            $lockedAssignment = ShiftAssignment::whereKey($assignment->id)->lockForUpdate()->with('slot.location')->firstOrFail();

            if (! in_array($lockedAssignment->status, ['booked', 'confirmed'], true)) {
                throw ValidationException::withMessages(['assignment' => 'Assignment tidak dalam status yang bisa check-in.']);
            }

            $slot = $lockedAssignment->slot;
            if (! $slot) {
                throw ValidationException::withMessages(['assignment' => 'Slot assignment tidak ditemukan.']);
            }

            if ((int) $token->location_id !== (int) $slot->location_id) {
                throw ValidationException::withMessages(['token' => 'Token tidak sesuai lokasi kerja.']);
            }

            if ($token->division_id && (int) $token->division_id !== (int) $slot->division_id) {
                throw ValidationException::withMessages(['token' => 'Token tidak sesuai divisi.']);
            }

            if ($token->work_date?->format('Y-m-d') !== $lockedAssignment->work_date?->format('Y-m-d')) {
                throw ValidationException::withMessages(['token' => 'Token tidak sesuai tanggal kerja.']);
            }

            if ($token->isExpired() && $token->expires_at?->lt(now()->subSeconds(self::TOKEN_GRACE_SECONDS))) {
                throw ValidationException::withMessages(['token' => 'Token sudah kedaluwarsa.']);
            }

            $existing = Attendance::where('shift_assignment_id', $lockedAssignment->id)->lockForUpdate()->first();
            if ($existing && $existing->check_in_at) {
                throw ValidationException::withMessages(['assignment' => 'Sudah check-in.']);
            }

            $location = $slot->location;
            $geo = $this->validateGeofence($location, $gps, 'check-in');

            $now = now();
            $attendance = Attendance::updateOrCreate(
                ['shift_assignment_id' => $lockedAssignment->id],
                [
                    'employee_id' => $lockedAssignment->employee_id,
                    'shift_slot_id' => $lockedAssignment->shift_slot_id,
                    'work_date' => $lockedAssignment->work_date,
                    'check_in_at' => $existing?->check_in_at ?? $now,
                    'check_in_method' => 'qr',
                    'check_in_token_id' => $token->id,
                    'checked_in_by' => $actorUserId,
                    'check_in_lat' => $geo['lat'],
                    'check_in_lng' => $geo['lng'],
                    'check_in_accuracy_m' => $geo['accuracy_m'],
                    'check_in_distance_m' => $geo['distance_m'],
                    'check_in_captured_at' => $geo['captured_at'],
                    'status' => 'checked_in',
                ]
            );

            $lockedAssignment->update(['status' => 'checked_in']);

            return $attendance;
        });
    }

    /**
     * @param array{lat:float,lng:float,accuracy_m?:int|null,captured_at?:string|null} $gps
     */
    public function checkOut(ShiftAssignment $assignment, int $actorUserId, array $gps, string $method = 'self'): Attendance
    {
        return DB::transaction(function () use ($assignment, $actorUserId, $gps, $method) {
            $lockedAssignment = ShiftAssignment::whereKey($assignment->id)->lockForUpdate()->with('slot.location')->firstOrFail();

            if ($lockedAssignment->status !== 'checked_in') {
                throw ValidationException::withMessages(['assignment' => 'Hanya assignment yang sudah check-in yang bisa checkout.']);
            }

            $attendance = Attendance::where('shift_assignment_id', $lockedAssignment->id)->lockForUpdate()->first();
            if (! $attendance || ! $attendance->check_in_at) {
                throw ValidationException::withMessages(['assignment' => 'Data check-in tidak ditemukan.']);
            }
            if ($attendance->check_out_at) {
                throw ValidationException::withMessages(['assignment' => 'Sudah checkout.']);
            }

            $location = $lockedAssignment->slot?->location;
            $geo = $this->validateGeofence($location, $gps, 'checkout');

            $now = now();
            $attendance->update([
                'check_out_at' => $now,
                'check_out_method' => $method,
                'checked_out_by' => $actorUserId,
                'check_out_lat' => $geo['lat'],
                'check_out_lng' => $geo['lng'],
                'check_out_accuracy_m' => $geo['accuracy_m'],
                'check_out_distance_m' => $geo['distance_m'],
                'check_out_captured_at' => $geo['captured_at'],
                'status' => 'checked_out',
            ]);

            $lockedAssignment->update(['status' => 'completed']);

            return $attendance->fresh();
        });
    }

    /**
     * @param array{lat:float,lng:float,accuracy_m?:int|null,captured_at?:string|null} $gps
     * @return array{lat:float,lng:float,accuracy_m:?int,distance_m:?int,captured_at:\Illuminate\Support\Carbon}
     */
    public function validateGeofence(?Location $location, array $gps, string $actionLabel): array
    {
        $lat = isset($gps['lat']) ? (float) $gps['lat'] : null;
        $lng = isset($gps['lng']) ? (float) $gps['lng'] : null;
        $accuracy = isset($gps['accuracy_m']) && $gps['accuracy_m'] !== null ? (int) $gps['accuracy_m'] : null;

        if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw ValidationException::withMessages(['gps' => "Lokasi GPS untuk {$actionLabel} tidak valid. Aktifkan izin lokasi lalu coba lagi."]);
        }

        // Basic sanity: reject wildly inaccurate fix for geofence enforcement.
        if ($accuracy !== null && $accuracy > 1000) {
            throw ValidationException::withMessages(['gps' => "Akurasi GPS terlalu rendah ({$accuracy} m). Coba lagi di area sinyal lebih baik."]);
        }

        $distance = null;
        if ($location && $location->latitude !== null && $location->longitude !== null) {
            $distance = $this->distanceMeters($lat, $lng, (float) $location->latitude, (float) $location->longitude);
            $radius = (int) ($location->geofence_radius_m ?: 100);
            $allowed = $radius + min(max((int) ($accuracy ?? 0), 0), 100); // small accuracy allowance, capped
            if ($distance > $allowed) {
                throw ValidationException::withMessages([
                    'gps' => "Lokasi {$actionLabel} di luar radius kerja ({$distance} m dari titik lokasi, batas {$radius} m). Pastikan Anda berada di lokasi kerja.",
                ]);
            }
        }

        return [
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'accuracy_m' => $accuracy,
            'distance_m' => $distance,
            'captured_at' => now(),
        ];
    }

    public function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (int) round($earthRadius * $c);
    }
}