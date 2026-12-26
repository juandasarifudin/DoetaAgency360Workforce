<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\ShiftAssignmentEvent;
use App\Models\ShiftSlot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftBookingService
{
    public const DEFAULT_PLANNED_MINUTES = 540; // estimasi validasi bentrok saja, BUKAN jam selesai aktual / bukan dasar payroll

    public function bookSlot(ShiftSlot $slot, Employee $employee, int $actorUserId, string $source = 'worker_self'): ShiftAssignment
    {
        return DB::transaction(function () use ($slot, $employee, $actorUserId, $source) {
            $lockedSlot = ShiftSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            $lockedEmployee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            $this->assertSlotBookable($lockedSlot);

            if ($lockedEmployee->status !== 'active') {
                throw ValidationException::withMessages(['employee' => 'Status pekerja tidak aktif.']);
            }

            [$candidateStart, $candidateEnd] = $this->candidateWindow($lockedSlot);
            $this->assertNoConflict($lockedEmployee->id, $lockedSlot->id, $candidateStart, $candidateEnd);

            $now = now();
            $assignment = ShiftAssignment::create([
                'shift_slot_id' => $lockedSlot->id,
                'employee_id' => $lockedEmployee->id,
                'work_date' => $lockedSlot->work_date,
                'start_time' => $lockedSlot->start_time,
                'end_time' => $lockedSlot->end_time, // nullable; BUKAN jam selesai aktual
                'planned_duration_minutes' => $this->plannedMinutes($lockedSlot->planned_duration_minutes),
                'assigned_by' => $actorUserId,
                'assignment_source' => $source,
                'status' => 'booked',
                'booked_at' => $now,
            ]);

            $lockedSlot->update([
                'status' => 'filled',
                'current_assignment_id' => $assignment->id,
            ]);

            $this->recordEvent($assignment, 'booked', null, 'booked', $actorUserId, null, null, $now);
            $assignment->setRelation('slot', $lockedSlot);

            return $assignment;
        });
    }

    public function bookFirstAvailableSlot(int $manpowerRequestItemId, Employee $employee, int $actorUserId, string $source = 'worker_self'): ShiftAssignment
    {
        return DB::transaction(function () use ($manpowerRequestItemId, $employee, $actorUserId, $source) {
            $lockedEmployee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($lockedEmployee->status !== 'active') {
                throw ValidationException::withMessages(['employee' => 'Status pekerja tidak aktif.']);
            }

            $slot = ShiftSlot::query()
                ->where('manpower_request_item_id', $manpowerRequestItemId)
                ->where('status', 'open')
                ->whereNull('current_assignment_id')
                ->orderBy('slot_no')
                ->lockForUpdate()
                ->first();

            if (! $slot) {
                throw ValidationException::withMessages(['slot' => 'Kuota slot untuk pilihan ini sudah habis. Silakan pilih divisi/jam lain.']);
            }

            $this->assertSlotBookable($slot);

            [$candidateStart, $candidateEnd] = $this->candidateWindow($slot);
            $this->assertNoConflict($lockedEmployee->id, $slot->id, $candidateStart, $candidateEnd);

            $now = now();
            $assignment = ShiftAssignment::create([
                'shift_slot_id' => $slot->id,
                'employee_id' => $lockedEmployee->id,
                'work_date' => $slot->work_date,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time, // nullable; BUKAN jam selesai aktual
                'planned_duration_minutes' => $this->plannedMinutes($slot->planned_duration_minutes),
                'assigned_by' => $actorUserId,
                'assignment_source' => $source,
                'status' => 'booked',
                'booked_at' => $now,
            ]);

            $slot->update([
                'status' => 'filled',
                'current_assignment_id' => $assignment->id,
            ]);

            $this->recordEvent($assignment, 'booked', null, 'booked', $actorUserId, null, null, $now);
            $assignment->setRelation('slot', $slot);

            return $assignment;
        });
    }

    public function assertSlotBookable(ShiftSlot $slot): void
    {
        if (! in_array($slot->status, ['open'], true) || $slot->current_assignment_id !== null) {
            throw ValidationException::withMessages(['slot' => 'Slot sudah tidak tersedia.']);
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function candidateWindow(ShiftSlot $slot): array
    {
        $start = $this->startAt($slot->work_date?->format('Y-m-d') ?? (string) $slot->work_date, (string) $slot->start_time);
        $end = $start->copy()->addMinutes($this->plannedMinutes($slot->planned_duration_minutes));
        return [$start, $end];
    }

    public function assertNoConflict(int $employeeId, int $candidateSlotId, Carbon $candidateStart, Carbon $candidateEnd, ?int $ignoreAssignmentId = null): void
    {
        $windowStart = $candidateStart->copy()->subDay()->startOfDay();
        $windowEnd = $candidateEnd->copy()->addDay()->endOfDay();

        $activeStatuses = ['booked', 'confirmed', 'checked_in'];

        $existing = ShiftAssignment::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', $activeStatuses)
            ->when($candidateSlotId, fn ($q) => $q->where('shift_slot_id', '!=', $candidateSlotId))
            ->when($ignoreAssignmentId, fn ($q) => $q->where('id', '!=', $ignoreAssignmentId))
            ->whereNotNull('work_date')
            ->whereDate('work_date', '>=', $windowStart->toDateString())
            ->whereDate('work_date', '<=', $windowEnd->toDateString())
            ->get();

        foreach ($existing as $assignment) {
            // Jika masih checked_in dan checkout aktual belum tercatat, jangan izinkan booking baru (potensi bentrok / jam selesai belum diketahui).
            if ($assignment->status === 'checked_in') {
                $hasActualCheckout = false;
                if (method_exists($assignment, 'attendance')) {
                    $attendance = $assignment->relationLoaded('attendance') ? $assignment->attendance : $assignment->attendance()->first();
                    $hasActualCheckout = $attendance && $attendance->check_out_at;
                }
                if (! $hasActualCheckout) {
                    throw ValidationException::withMessages([
                        'slot' => 'Pekerja masih memiliki shift yang belum checkout. Selesaikan checkout dulu sebelum mengambil shift lain.',
                    ]);
                }
            }

            $existingStart = $this->startAt(
                $assignment->work_date?->format('Y-m-d') ?? (string) $assignment->work_date,
                (string) $assignment->start_time
            );
            $existingEnd = $existingStart->copy()->addMinutes($this->plannedMinutes($assignment->planned_duration_minutes));

            $overlaps = $candidateStart->lt($existingEnd) && $existingStart->lt($candidateEnd);
            if ($overlaps) {
                throw ValidationException::withMessages([
                    'slot' => 'Jadwal bentrok dengan shift lain (' . $existingStart->format('d M Y H:i') . ' - ' . $existingEnd->format('H:i') . ' estimasi). Pilih slot lain.',
                ]);
            }
        }
    }

    public function recordEvent(ShiftAssignment $assignment, string $eventType, ?string $fromStatus, ?string $toStatus, ?int $actorUserId, ?int $relatedAssignmentId, ?string $reason, $occurredAt = null): void
    {
        ShiftAssignmentEvent::create([
            'shift_assignment_id' => $assignment->id,
            'shift_slot_id' => $assignment->shift_slot_id,
            'employee_id' => $assignment->employee_id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_user_id' => $actorUserId,
            'related_assignment_id' => $relatedAssignmentId,
            'reason' => $reason,
            'occurred_at' => $occurredAt ?? now(),
            'created_at' => now(),
        ]);
    }

    public function startAt(string $workDate, string $startTime): Carbon
    {
        $time = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        return Carbon::parse($workDate . ' ' . $time, config('app.timezone'));
    }

    public function plannedMinutes($minutes): int
    {
        $value = (int) $minutes;
        return $value > 0 ? $value : self::DEFAULT_PLANNED_MINUTES;
    }
}