<?php

namespace App\Http\Controllers;

use App\Models\ShiftAssignment;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkerAttendanceController extends Controller
{
    public function show(Request $request, AttendanceService $service): View|RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;
        $tokenPlain = strtoupper(trim((string) $request->query('token', '')));

        if (! $employee) {
            return redirect()->route('worker.slots.index')->withErrors(['slot' => 'Akun Anda belum terhubung ke data pekerja.']);
        }

        $token = null;
        $tokenError = null;
        $assignments = collect();

        if ($tokenPlain !== '') {
            try {
                $token = $service->resolveValidToken($tokenPlain);
                $assignments = ShiftAssignment::query()
                    ->with(['slot.division', 'slot.location', 'attendance'])
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $token->work_date?->format('Y-m-d'))
                    ->whereIn('status', ['booked', 'confirmed', 'checked_in'])
                    ->whereHas('slot', function ($q) use ($token) {
                        $q->where('location_id', $token->location_id);
                        if ($token->division_id) {
                            $q->where('division_id', $token->division_id);
                        }
                    })
                    ->orderBy('start_time')
                    ->get();
            } catch (\Illuminate\Validation\ValidationException $e) {
                $tokenError = collect($e->errors())->flatten()->first();
            }
        }

        // Assignments yang sudah check-in (untuk checkout) - tampilkan walau token tidak ada
        $checkoutAssignments = ShiftAssignment::query()
            ->with(['slot.division', 'slot.location', 'attendance'])
            ->where('employee_id', $employee->id)
            ->where('status', 'checked_in')
            ->whereHas('attendance', fn ($q) => $q->whereNotNull('check_in_at')->whereNull('check_out_at'))
            ->orderBy('work_date')
            ->orderBy('start_time')
            ->get();

        return view('worker.attendance.show', compact('employee', 'token', 'tokenPlain', 'tokenError', 'assignments', 'checkoutAssignments'));
    }

    public function store(Request $request, AttendanceService $service): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;
        if (! $employee) {
            return back()->withErrors(['assignment' => 'Akun Anda belum terhubung ke data pekerja.']);
        }

        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
            'shift_assignment_id' => ['required', 'integer', 'exists:shift_assignments,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'integer', 'min:0', 'max:50000'],
        ], [
            'lat.required' => 'Lokasi GPS wajib diizinkan untuk check-in.',
            'lng.required' => 'Lokasi GPS wajib diizinkan untuk check-in.',
        ]);

        $assignment = ShiftAssignment::whereKey($data['shift_assignment_id'])
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        $token = $service->resolveValidToken($data['token']);
        $service->checkInWithToken($assignment, $token, $user->id, [
            'lat' => (float) $data['lat'],
            'lng' => (float) $data['lng'],
            'accuracy_m' => $data['accuracy_m'] ?? null,
        ]);

        return redirect()->route('worker.attendance.show', ['token' => strtoupper(trim($data['token']))])
            ->with('success', 'Check-in berhasil dicatat (GPS tersimpan).');
    }

    public function checkout(Request $request, AttendanceService $service): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;
        if (! $employee) {
            return back()->withErrors(['assignment' => 'Akun Anda belum terhubung ke data pekerja.']);
        }

        $data = $request->validate([
            'shift_assignment_id' => ['required', 'integer', 'exists:shift_assignments,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'integer', 'min:0', 'max:50000'],
        ], [
            'lat.required' => 'Lokasi GPS wajib diizinkan untuk checkout.',
            'lng.required' => 'Lokasi GPS wajib diizinkan untuk checkout.',
        ]);

        $assignment = ShiftAssignment::whereKey($data['shift_assignment_id'])
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        $service->checkOut($assignment, $user->id, [
            'lat' => (float) $data['lat'],
            'lng' => (float) $data['lng'],
            'accuracy_m' => $data['accuracy_m'] ?? null,
        ], 'self');

        return redirect()->route('worker.attendance.show')
            ->with('success', 'Checkout berhasil dicatat. Jam selesai aktual tersimpan.');
    }
}