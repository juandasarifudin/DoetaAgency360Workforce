<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceRevision;
use App\Models\Payroll;
use App\Models\PayrollBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    // Default client billing rules (overridable via Super Admin -> Pengaturan, frozen in payroll rate_snapshot)
    public const CLIENT_DAY_BASE = PayrollConfigService::DEFAULT_CONFIG['client_day_base'];
    public const CLIENT_NIGHT_BASE = PayrollConfigService::DEFAULT_CONFIG['client_night_base'];
    public const CLIENT_DAY_OT = PayrollConfigService::DEFAULT_CONFIG['client_day_ot'];
    public const CLIENT_NIGHT_OT = PayrollConfigService::DEFAULT_CONFIG['client_night_ot'];
    public const CLIENT_ADMIN_FEE = PayrollConfigService::DEFAULT_CONFIG['client_admin_fee'];

    // Default internal worker pay rules
    public const WORKER_BASE = PayrollConfigService::DEFAULT_CONFIG['worker_base'];
    public const WORKER_OT = PayrollConfigService::DEFAULT_CONFIG['worker_ot'];
    public const WORKER_LOYALTY_UNPAID_HOUR = PayrollConfigService::DEFAULT_CONFIG['worker_ot_from_hour'] - 1;

    public function calculate(Carbon $checkInAt, Carbon $checkOutAt): array
    {
        $rules = app(PayrollConfigService::class)->config();
        $start = $checkInAt->copy();
        $end = $checkOutAt->copy();
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay(); // cross-midnight safety
        }

        $actualMinutes = max(0, $start->diffInMinutes($end));
        $actualHours = intdiv($actualMinutes, 60); // floor to full hours

        $isNight = ((int) $start->format('H')) >= $rules['night_start_hour'];

        $baseHours = $rules['overtime_after_hours'];
        $clientBase9h = $isNight ? $rules['client_night_base'] : $rules['client_day_base'];
        $clientOtRate = $isNight ? $rules['client_night_ot'] : $rules['client_day_ot'];
        $clientAdminFee = $rules['client_admin_fee'];
        $proratedUnder = $rules['prorated_under_hours'];

        if ($actualHours < $proratedUnder) {
            $clientBase = (int) round(($clientBase9h * $actualHours) / $baseHours);
            $clientOtHours = 0;
            $clientOtAmount = 0;
        } else {
            $clientBase = $clientBase9h;
            $clientOtHours = max(0, $actualHours - $baseHours);
            $clientOtAmount = $clientOtHours * $clientOtRate;
        }
        $clientTotal = $clientBase + $clientOtAmount + $clientAdminFee;

        // Internal worker snapshot (kept; not exposed in finance recap)
        if ($actualHours < $proratedUnder) {
            $workerBase = (int) round(($rules['worker_base'] * $actualHours) / $baseHours);
            $workerOtHours = 0;
            $workerOtAmount = 0;
            $loyaltyUnpaidHours = 0;
        } else {
            $workerBase = $rules['worker_base'];
            $workerOtHours = max(0, $actualHours - ($rules['worker_ot_from_hour'] - 1));
            $workerOtAmount = $workerOtHours * $rules['worker_ot'];
            $loyaltyUnpaidHours = ($actualHours >= ($rules['worker_ot_from_hour'] - 1)) ? 1 : 0;
        }
        $workerTotal = $workerBase + $workerOtAmount;
        $grossMargin = $clientTotal - $workerTotal;

        $snapshot = [
            'rules' => array_merge($rules, [
                'client_day_base_9h' => $rules['client_day_base'],
                'client_night_base_9h' => $rules['client_night_base'],
                'client_day_ot_per_hour' => $rules['client_day_ot'],
                'client_night_ot_per_hour' => $rules['client_night_ot'],
                'client_admin_fee' => $rules['client_admin_fee'],
                'client_total_formula' => 'base(+prorata if <'.$proratedUnder.'h) + (ot_hours * ot_rate) + admin_fee',
                'night_shift_if_checkin_at_or_after' => sprintf('%02d:00', $rules['night_start_hour']),
                'prorated_if_duration_under_hours' => $proratedUnder,
                'actual_end_source' => 'attendance.check_out_at (or HRD revised time)',
                'worker_base_9h_incl_1h_break' => $rules['worker_base'],
                'worker_ot_per_hour_from_'.$rules['worker_ot_from_hour'].'th' => $rules['worker_ot'],
                'worker_loyalty_unpaid_hour' => $rules['worker_ot_from_hour'] - 1,
            ]),
            'computed' => [
                'actual_minutes' => $actualMinutes,
                'actual_hours_floored' => $actualHours,
                'is_night_shift' => $isNight,
                'prorated' => $actualHours < $proratedUnder,
            ],
        ];

        return [
            'actual_work_minutes' => $actualMinutes,
            'is_night_shift' => $isNight,
            'client_base_amount' => $clientBase,
            'client_ot_hours' => $clientOtHours,
            'client_ot_rate' => $clientOtRate,
            'client_ot_amount' => $clientOtAmount,
            'client_admin_fee' => $clientAdminFee,
            'client_total_amount' => $clientTotal,
            'worker_base_amount' => $workerBase,
            'worker_ot_hours' => $workerOtHours,
            'worker_ot_rate' => $rules['worker_ot'],
            'worker_ot_amount' => $workerOtAmount,
            'worker_total_amount' => $workerTotal,
            'loyalty_unpaid_hours' => $loyaltyUnpaidHours,
            'gross_margin_amount' => $grossMargin,
            'rate_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
        ];
    }

    public function reviseAttendance(Attendance $attendance, Carbon $newCheckIn, Carbon $newCheckOut, string $reason, int $actorUserId): Attendance
    {
        return DB::transaction(function () use ($attendance, $newCheckIn, $newCheckOut, $reason, $actorUserId) {
            $locked = Attendance::whereKey($attendance->id)->lockForUpdate()->with('payroll')->firstOrFail();

            if ($locked->payroll && $locked->payroll->isLocked()) {
                throw ValidationException::withMessages(['attendance' => 'Attendance sudah disubmit ke payroll/finance dan tidak bisa direvisi.']);
            }

            if ($newCheckOut->lessThanOrEqualTo($newCheckIn)) {
                // allow cross-midnight by assuming next day when same/earlier? safer to require explicit; but handle common case
                if ($newCheckOut->format('H:i:s') === $newCheckIn->format('H:i:s')) {
                    throw ValidationException::withMessages(['check_out_at' => 'Jam keluar harus setelah jam masuk.']);
                }
                $newCheckOut = $newCheckOut->copy()->addDay();
            }

            AttendanceRevision::create([
                'attendance_id' => $locked->id,
                'revised_by' => $actorUserId,
                'old_check_in_at' => $locked->check_in_at,
                'old_check_out_at' => $locked->check_out_at,
                'new_check_in_at' => $newCheckIn,
                'new_check_out_at' => $newCheckOut,
                'reason' => $reason,
            ]);

            $locked->update([
                'check_in_at' => $newCheckIn,
                'check_out_at' => $newCheckOut,
                'notes' => trim(($locked->notes ? $locked->notes."\n" : '').'[HRD revise] '.$reason),
            ]);

            // If a draft payroll exists (not submitted), keep it in sync by regenerating.
            if ($locked->payroll && ! $locked->payroll->isLocked()) {
                $this->generateForAttendance($locked->fresh(), $actorUserId, true);
            }

            return $locked->fresh();
        });
    }

    public function generateForAttendance(Attendance $attendance, ?int $actorUserId = null, bool $force = false): Payroll
    {
        return DB::transaction(function () use ($attendance, $actorUserId, $force) {
            $lockedAttendance = Attendance::whereKey($attendance->id)->lockForUpdate()->with(['assignment.slot', 'employee', 'payroll'])->firstOrFail();

            if (! $lockedAttendance->check_in_at || ! $lockedAttendance->check_out_at) {
                throw ValidationException::withMessages(['attendance' => 'Payroll hanya bisa dibuat dari attendance yang sudah checkout (jam selesai aktual tercatat).']);
            }

            $existing = Payroll::where('attendance_id', $lockedAttendance->id)->lockForUpdate()->first();
            if ($existing && $existing->isLocked()) {
                throw ValidationException::withMessages(['attendance' => 'Payroll sudah disubmit ke finance dan terkunci.']);
            }
            if ($existing && ! $force) {
                return $existing;
            }

            $calc = $this->calculate($lockedAttendance->check_in_at, $lockedAttendance->check_out_at);
            $assignment = $lockedAttendance->assignment;
            $slot = $assignment?->slot ?? $lockedAttendance->slot;

            $payload = array_merge([
                'attendance_id' => $lockedAttendance->id,
                'shift_assignment_id' => $lockedAttendance->shift_assignment_id,
                'employee_id' => $lockedAttendance->employee_id,
                'shift_slot_id' => $lockedAttendance->shift_slot_id,
                'location_id' => $slot?->location_id,
                'division_id' => $slot?->division_id,
                'work_date' => $lockedAttendance->work_date?->format('Y-m-d') ?? $lockedAttendance->check_in_at?->toDateString(),
                'check_in_at' => $lockedAttendance->check_in_at,
                'check_out_at' => $lockedAttendance->check_out_at,
                'status' => $existing?->status ?? 'draft',
                'generated_by' => $actorUserId,
                'generated_at' => now(),
            ], $calc);

            if ($existing) {
                $existing->fill($payload)->save();
                return $existing->fresh();
            }

            return Payroll::create($payload);
        });
    }

    /**
     * Submit selected attendances into a locked payroll batch for finance.
     * @param array<int> $attendanceIds
     */
    public function submitToPayrollBatch(array $attendanceIds, int $actorUserId, ?string $dateFrom = null, ?string $dateTo = null): PayrollBatch
    {
        if (empty($attendanceIds)) {
            throw ValidationException::withMessages(['attendance_ids' => 'Pilih minimal satu attendance.']);
        }

        return DB::transaction(function () use ($attendanceIds, $actorUserId, $dateFrom, $dateTo) {
            $attendances = Attendance::query()
                ->whereIn('id', $attendanceIds)
                ->lockForUpdate()
                ->with(['payroll', 'employee'])
                ->orderBy('work_date')
                ->orderBy('id')
                ->get();

            if ($attendances->count() !== count(array_unique($attendanceIds))) {
                throw ValidationException::withMessages(['attendance_ids' => 'Sebagian data attendance tidak ditemukan. Muat ulang halaman.']);
            }

            $errors = [];
            foreach ($attendances as $a) {
                if (! $a->check_in_at || ! $a->check_out_at) {
                    $errors[] = "Attendance #{$a->id} ({$a->employee?->full_name}) belum lengkap check-in/out.";
                }
                if ($a->payroll && $a->payroll->isLocked()) {
                    $errors[] = "Attendance #{$a->id} ({$a->employee?->full_name}) sudah pernah disubmit ke payroll.";
                }
            }
            if (! empty($errors)) {
                throw ValidationException::withMessages(['attendance_ids' => implode(' ', $errors)]);
            }

            $minDate = $dateFrom ?: $attendances->min('work_date')?->format('Y-m-d');
            $maxDate = $dateTo ?: $attendances->max('work_date')?->format('Y-m-d');

            // Guard: prevent same worker + same work date being submitted twice in locked payroll
            foreach ($attendances as $a) {
                $dup = Payroll::query()
                    ->where('employee_id', $a->employee_id)
                    ->whereDate('work_date', $a->work_date?->format('Y-m-d'))
                    ->whereNotNull('payroll_batch_id')
                    ->where('id', '!=', optional($a->payroll)->id)
                    ->exists();
                if ($dup) {
                    throw ValidationException::withMessages(['attendance_ids' => "Pekerja {$a->employee?->full_name} pada tanggal {$a->work_date?->format('Y-m-d')} sudah pernah disubmit ke payroll."]);
                }
            }

            $batch = PayrollBatch::create([
                'batch_code' => $this->generateBatchCode(),
                'period_start' => $minDate,
                'period_end' => $maxDate,
                'status' => 'submitted', // submitted to finance, awaiting payment
                'submitted_by' => $actorUserId,
                'submitted_at' => now(),
                'total_workers' => $attendances->pluck('employee_id')->unique()->count(),
                'total_amount' => 0,
            ]);

            $total = 0;
            $submittedPayrolls = collect();
            foreach ($attendances as $attendance) {
                $payroll = $this->generateForAttendance($attendance, $actorUserId, true);
                $payroll->update([
                    'payroll_batch_id' => $batch->id,
                    'status' => 'pending_payment',
                    'reviewed_by' => $actorUserId,
                    'reviewed_at' => now(),
                    'submitted_to_finance_at' => now(),
                    'submitted_to_finance_by' => $actorUserId,
                ]);
                $total += (int) $payroll->client_total_amount;
                $submittedPayrolls->push($payroll->load('employee'));
            }

            // Snapshot worker THP breakdown: transfer fee is charged once per worker
            // for this payment transaction (batch), never per workday.
            $feeService = app(TransferFeeService::class);
            $breakdown = $feeService->buildBatchBreakdown($submittedPayrolls);

            $batch->update([
                'total_amount' => $total,
                'transfer_fee_total' => array_sum(array_column($breakdown, 'fee')),
                'worker_payment_breakdown' => $breakdown,
                'worker_payment_calculated_at' => now(),
                'worker_payment_calculated_by' => $actorUserId,
            ]);

            AuditLogger::log('payroll.batch_submitted', $actorUserId, 'payroll_batch', $batch->id, [
                'batch_code' => $batch->batch_code,
                'total_amount' => $total,
                'transfer_fee_total' => $batch->transfer_fee_total,
                'workers' => count($breakdown),
            ]);

            return $batch->fresh();
        });
    }

    public function generateBatchCode(): string
    {
        $prefix = 'PB-'.now()->format('Ymd').'-';
        for ($i = 0; $i < 5; $i++) {
            $code = $prefix.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            if (! PayrollBatch::where('batch_code', $code)->exists()) {
                return $code;
            }
        }
        return $prefix.strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    }

    /**
     * Soft delete attendance (HRD authority). Only allowed when not submitted/locked.
     */
    public function softDeleteAttendance(Attendance $attendance, int $actorUserId, string $reason = ''): void
    {
        DB::transaction(function () use ($attendance, $actorUserId, $reason) {
            $locked = Attendance::whereKey($attendance->id)->lockForUpdate()->with('payroll')->firstOrFail();

            if ($locked->payroll && $locked->payroll->isLocked()) {
                throw ValidationException::withMessages(['attendance' => 'Attendance sudah disubmit ke finance dan tidak bisa dihapus.']);
            }

            // keep audit note before soft delete
            $note = trim(($locked->notes ? $locked->notes."\n" : '').'[HRD delete] '.($reason !== '' ? $reason : 'Dihapus oleh HRD'));
            $locked->notes = $note;
            $locked->save();

            if ($locked->payroll && ! $locked->payroll->isLocked()) {
                $locked->payroll->delete(); // soft delete draft payroll snapshot
            }

            $locked->delete(); // soft delete attendance
        });
    }

    /**
     * Legacy/admin helper. Generates draft payroll rows (not submitted to finance).
     */
    public function generateFromAttendances(int $actorUserId, ?string $dateFrom = null, ?string $dateTo = null): int
    {
        $query = Attendance::query()
            ->whereNotNull('check_in_at')
            ->whereNotNull('check_out_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
            ->orderBy('id');

        $count = 0;
        $query->chunkById(100, function ($attendances) use (&$count, $actorUserId) {
            foreach ($attendances as $attendance) {
                try {
                    $this->generateForAttendance($attendance, $actorUserId, false);
                    $count++;
                } catch (ValidationException $e) {
                    // skip locked rows in legacy bulk mode
                }
            }
        });

        return $count;
    }
}