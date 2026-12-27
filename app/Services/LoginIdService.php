<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Central generator for ID-based login across all roles
 * (Super Admin, Admin, Finance, HRD, PIC, worker).
 */
class LoginIdService
{
    private const PREFIXES = [
        'super_admin' => 'SA',
        'admin' => 'ADM',
        'finance' => 'FIN',
        'hrd' => 'HRD',
        'pic' => 'PIC',
        'recruitment' => 'REC',
        'worker' => 'JDA',
    ];

    public static function prefixFor(UserRole|string $role): string
    {
        $value = $role instanceof UserRole ? $role->value : (string) $role;

        return self::PREFIXES[$value] ?? 'USR';
    }

    public static function normalize(?string $loginId): string
    {
        return strtoupper(trim((string) $loginId));
    }

    /**
     * Generate a unique per-role sequential ID (e.g. SA-0001, ADM-0001, PIC-0002, JDA-0001).
     */
    public function generate(UserRole|string $role): string
    {
        $prefix = self::prefixFor($role);

        $generated = Cache::lock('login_id_generation', 10)->block(5, function () use ($prefix) {
            $max = 0;
            foreach (User::query()->where('login_id', 'like', $prefix.'-%')->pluck('login_id') as $existing) {
                if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $existing, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }

            for ($i = 1; $i <= 500; $i++) {
                $candidate = sprintf('%s-%04d', $prefix, $max + $i);
                if (! User::query()->where('login_id', $candidate)->exists()) {
                    return $candidate;
                }
            }

            return null;
        });

        if (! $generated) {
            throw ValidationException::withMessages(['login_id' => 'Gagal membuat ID Login unik. Silakan coba lagi.']);
        }

        return $generated;
    }

    public function isAvailable(string $loginId, ?int $ignoreUserId = null): bool
    {
        $normalized = self::normalize($loginId);
        if ($normalized === '') {
            return false;
        }

        return ! User::query()
            ->where('login_id', $normalized)
            ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->exists();
    }
}
