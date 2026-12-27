<?php

namespace App\Services;

use App\Mail\WorkerApprovedMail;
use App\Models\Employee;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the worker their login ID (JDA-XXXX) once the registration is approved.
 * Delivery failures are audited but never roll back the approval decision.
 */
class WorkerLoginNotificationService
{
    public function send(Employee $employee, bool $manual = false, ?int $actorUserId = null): bool
    {
        $recipient = $employee->email ?: $employee->user?->email;
        if (! $recipient) {
            return false;
        }

        try {
            Mail::to($recipient)->send(new WorkerApprovedMail($employee->fresh() ?? $employee, $manual));

            AuditLogger::log('registration.approval_email_sent', $actorUserId, 'employee', $employee->id, [
                'employee_code' => $employee->employee_code,
                'target_email' => $recipient,
                'manual' => $manual,
            ]);

            return true;
        } catch (Throwable $e) {
            AuditLogger::log('registration.approval_email_failed', $actorUserId, 'employee', $employee->id, [
                'employee_code' => $employee->employee_code,
                'target_email' => $recipient,
            ]);

            return false;
        }
    }
}
