<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ManpowerRequest;
use App\Models\RosterRevision;
use App\Models\ShiftAssignment;
use App\Models\ShiftSlot;
use App\Services\ShiftBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RosterActionController extends Controller
{
    public function replace(Request $request, ShiftSlot $slot, ShiftBookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'replacement_employee_id' => ['required', 'exists:employees,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($slot, $data, $request, $bookingService) {
                $lockedSlot = ShiftSlot::whereKey($slot->id)->lockForUpdate()->with(['item.request'])->firstOrFail();
                $oldAssignment = $lockedSlot->current_assignment_id
                    ? ShiftAssignment::whereKey($lockedSlot->current_assignment_id)->lockForUpdate()->first()
                    : null;

                if (! $oldAssignment || ! in_array($oldAssignment->status, ['booked', 'confirmed'], true)) {
                    throw ValidationException::withMessages(['slot' => 'Slot ini tidak memiliki assignment aktif yang bisa diganti.']);
                }

                $newEmployee = Employee::whereKey($data['replacement_employee_id'])->lockForUpdate()->firstOrFail();
                if ($newEmployee->status !== 'active') {
                    throw ValidationException::withMessages(['replacement_employee_id' => 'Pekerja pengganti tidak aktif.']);
                }
                if ((int) $newEmployee->id === (int) $oldAssignment->employee_id) {
                    throw ValidationException::withMessages(['replacement_employee_id' => 'Pekerja pengganti harus berbeda dari pekerja saat ini.']);
                }

                [$candidateStart, $candidateEnd] = $bookingService->candidateWindow($lockedSlot);
                // ignore assignment lama karena akan di-replace dalam transaksi ini
                $bookingService->assertNoConflict($newEmployee->id, $lockedSlot->id, $candidateStart, $candidateEnd, $oldAssignment->id);

                $now = now();
                $actorId = $request->user()->id;

                $oldAssignment->update([
                    'status' => 'replaced',
                    'cancelled_at' => $now,
                    'cancel_reason' => $data['reason'],
                ]);

                $newAssignment = ShiftAssignment::create([
                    'shift_slot_id' => $lockedSlot->id,
                    'employee_id' => $newEmployee->id,
                    'work_date' => $lockedSlot->work_date,
                    'start_time' => $lockedSlot->start_time,
                    'end_time' => $lockedSlot->end_time,
                    'planned_duration_minutes' => $bookingService->plannedMinutes($lockedSlot->planned_duration_minutes),
                    'assigned_by' => $actorId,
                    'assignment_source' => 'admin',
                    'status' => 'booked',
                    'booked_at' => $now,
                    'replaces_assignment_id' => $oldAssignment->id,
                    'notes' => 'Pengganti assignment #' . $oldAssignment->id,
                ]);

                $oldAssignment->update(['replaced_by_assignment_id' => $newAssignment->id]);
                $lockedSlot->update(['status' => 'filled', 'current_assignment_id' => $newAssignment->id]);

                $bookingService->recordEvent($oldAssignment, 'replaced', 'booked', 'replaced', $actorId, $newAssignment->id, $data['reason'], $now);
                $bookingService->recordEvent($newAssignment, 'booked', null, 'booked', $actorId, $oldAssignment->id, 'Pengganti untuk assignment #' . $oldAssignment->id, $now);

                RosterRevision::create([
                    'manpower_request_id' => $lockedSlot->item?->manpower_request_id,
                    'work_date' => $lockedSlot->work_date,
                    'shift_slot_id' => $lockedSlot->id,
                    'old_employee_id' => $oldAssignment->employee_id,
                    'new_employee_id' => $newEmployee->id,
                    'change_type' => 'replacement',
                    'reason' => $data['reason'],
                    'old_required_qty' => null,
                    'new_required_qty' => null,
                    'affected_open_slots' => 0,
                    'affected_filled_slots' => 1,
                    'changed_by' => $actorId,
                    'changed_at' => $now,
                    'notified_to_client_at' => null,
                    'notes' => $lockedSlot->item?->request?->roster_sent_at ? 'Perubahan setelah roster dikirim ke HRD' : null,
                ]);
            });
        } catch (ValidationException $e) {
            throw $e;
        }

        return back()->with('success', 'Pekerja berhasil diganti. Riwayat tersimpan.');
    }

    public function markSent(Request $request, ManpowerRequest $manpowerRequest): RedirectResponse
    {
        $now = now();
        $manpowerRequest->update([
            'roster_sent_at' => $manpowerRequest->roster_sent_at ?? $now,
            'roster_sent_by' => $manpowerRequest->roster_sent_by ?? $request->user()->id,
        ]);

        return back()->with('success', 'Roster ditandai sudah dikirim ke HRD.');
    }
}