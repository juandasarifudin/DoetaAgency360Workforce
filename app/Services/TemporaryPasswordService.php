<?php

namespace App\Services;

use App\Mail\TemporaryPasswordMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class TemporaryPasswordService
{
    /**
     * Generate an unambiguous temporary password (letters + numbers, no symbols).
     */
    public function generate(): string
    {
        return Str::password(12, letters: true, numbers: true, symbols: false);
    }

    /**
     * Set a new temporary password, require change on next login, and email it.
     * The plain password is returned to the caller once for one-time on-screen display;
     * it is never stored in the database or audit logs.
     *
     * @return array{plain: string, email_sent: bool}
     */
    public function issue(User $user, ?int $actorUserId, string $reason): array
    {
        $plain = $this->generate();

        DB::transaction(function () use ($user, $actorUserId, $plain, $reason) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'password' => $plain, // hashed automatically by User cast
                'must_change_password' => true,
                'temporary_password_sent_at' => now(),
            ]);

            AuditLogger::log('user.temporary_password_issued', $actorUserId, 'user', $locked->id, [
                'target_email' => $locked->email,
                'role' => $locked->role?->value ?? $locked->role,
                'reason' => $reason,
            ]);
        });

        $sent = true;
        try {
            Mail::to($user->email)->send(new TemporaryPasswordMail($user->fresh(), $plain));
        } catch (Throwable $e) {
            $sent = false;
            AuditLogger::log('user.temporary_password_email_failed', $actorUserId, 'user', $user->id, [
                'target_email' => $user->email,
            ]);
        }

        return ['plain' => $plain, 'email_sent' => $sent];
    }

    public function markChanged(User $user, ?int $actorUserId = null): void
    {
        $user->update([
            'must_change_password' => false,
            'temporary_password_sent_at' => null,
        ]);

        AuditLogger::log('user.password_changed', $actorUserId ?? $user->id, 'user', $user->id, [
            'target_email' => $user->email,
        ]);
    }
}
