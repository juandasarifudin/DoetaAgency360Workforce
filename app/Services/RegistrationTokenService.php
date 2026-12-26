<?php

namespace App\Services;

use App\Models\RegistrationToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationTokenService
{
    public const TIMEZONE = 'Asia/Jakarta';
    public const MAX_FAILURES = 5;
    public const BLOCK_MINUTES = 15;

    /**
     * Returns the single active token row, rotating automatically at 00:00 WIB.
     * No daily history is stored: row id=1 is overwritten in place.
     */
    public function active(?int $actorUserId = null): RegistrationToken
    {
        return DB::transaction(function () use ($actorUserId) {
            $token = RegistrationToken::query()->whereKey(1)->lockForUpdate()->first();

            if (! $token || $token->expires_at?->lte(now())) {
                return $this->rotateInTransaction($actorUserId);
            }

            return $token;
        });
    }

    public function rotate(?int $actorUserId = null): RegistrationToken
    {
        return DB::transaction(fn () => $this->rotateInTransaction($actorUserId));
    }

    public function revealPlain(RegistrationToken $token): string
    {
        return (string) decrypt($token->token_encrypted);
    }

    public function expiresAtWib(): Carbon
    {
        return $this->active()->expires_at->copy()->timezone(self::TIMEZONE);
    }

    public function verify(string $input): bool
    {
        if (! preg_match('/^\d{6}$/', $input)) {
            return false;
        }

        $token = $this->active();

        return hash_equals($token->token_hash, hash('sha256', $input));
    }

    public function isBlocked(?string $ip = null): bool
    {
        return Cache::has($this->blockKey($ip));
    }

    public function blockedUntil(?string $ip = null): ?Carbon
    {
        $ts = Cache::get($this->blockKey($ip));

        return $ts ? Carbon::createFromTimestamp((int) $ts) : null;
    }

    public function remainingAttempts(?string $ip = null): int
    {
        if ($this->isBlocked($ip)) {
            return 0;
        }

        return max(0, self::MAX_FAILURES - (int) Cache::get($this->failKey($ip), 0));
    }

    public function recordFailure(?string $ip = null): void
    {
        $failKey = $this->failKey($ip);
        $attempts = (int) Cache::get($failKey, 0) + 1;

        Cache::put($failKey, $attempts, now()->addMinutes(self::BLOCK_MINUTES));

        if ($attempts >= self::MAX_FAILURES) {
            $until = now()->addMinutes(self::BLOCK_MINUTES);
            Cache::put($this->blockKey($ip), $until->timestamp, $until);
            Cache::forget($failKey);

            AuditLogger::log('registration.token_blocked', null, 'registration_token', 1, [
                'ip' => $this->clientIp($ip),
                'failed_attempts' => $attempts,
                'blocked_until' => $until->toIso8601String(),
            ], $this->clientIp($ip));
        }
    }

    public function resetFailures(?string $ip = null): void
    {
        Cache::forget($this->failKey($ip));
        Cache::forget($this->blockKey($ip));
    }

    public function assertNotBlocked(?string $ip = null): void
    {
        if ($this->isBlocked($ip)) {
            $until = $this->blockedUntil($ip)?->timezone(self::TIMEZONE)->format('H:i');

            throw ValidationException::withMessages([
                'access_token' => "Terlalu banyak percobaan token salah. Akses diblock sementara hingga {$until} WIB.",
            ]);
        }
    }

    private function rotateInTransaction(?int $actorUserId): RegistrationToken
    {
        $plain = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        // Next 00:00 Asia/Jakarta (WIB), converted to app storage timezone.
        $nextMidnightWib = Carbon::now(self::TIMEZONE)->addDay()->startOfDay();

        $token = RegistrationToken::updateOrCreate(
            ['id' => 1],
            [
                'token_hash' => hash('sha256', $plain),
                'token_encrypted' => encrypt($plain),
                'expires_at' => $nextMidnightWib->utc(),
                'rotated_at' => now(),
                'rotated_by' => $actorUserId,
            ]
        );

        AuditLogger::log('registration.token_rotated', $actorUserId, 'registration_token', 1, [
            'expires_at_wib' => $nextMidnightWib->format('Y-m-d H:i:s'),
            'reason' => $actorUserId ? 'manual_rotate' : 'auto_daily_or_initial',
        ]);

        return $token;
    }

    private function failKey(?string $ip): string
    {
        return 'reg_token_fail:'.hash('sha256', $this->clientIp($ip));
    }

    private function blockKey(?string $ip): string
    {
        return 'reg_token_block:'.hash('sha256', $this->clientIp($ip));
    }

    private function clientIp(?string $ip): string
    {
        return $ip ?? request()?->ip() ?? 'unknown';
    }
}
