<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRevision;
use App\Models\Division;
use App\Models\Payroll;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceReviewController extends Controller
{
    public function index(Request $request, PayrollService $service): View
    {
        $dateFrom = $request->query('date_from', now()->toDateString());
        $dateTo = $request->query('date_to', now()->toDateString());
        $divisionId = $request->query('division_id');
        $worker = $request->query('worker');
        $status = $request->query('status', 'pending_review'); // pending_review|submitted|all|incomplete

        $divisions = Division::orderBy('name')->get();

        $query = Attendance::query()
            ->with(['employee', 'slot.division', 'slot.location', 'payroll.batch', 'revisions.reviser'])
            ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
            ->when($divisionId, fn ($q) => $q->whereHas('slot', fn ($s) => $s->where('division_id', $divisionId)))
            ->when($worker, function ($q) use ($worker) {
                $q->whereHas('employee', function ($e) use ($worker) {
                    $e->where('full_name', 'like', "%{$worker}%")
                      ->orWhere('employee_code', 'like', "%{$worker}%");
                });
            })
            ->when($status === 'pending_review', fn ($q) => $q->whereNotNull('check_in_at')->whereNotNull('check_out_at')->whereDoesntHave('payroll', fn ($p) => $p->whereNotNull('payroll_batch_id')))
            ->when($status === 'submitted', fn ($q) => $q->whereHas('payroll', fn ($p) => $p->whereNotNull('payroll_batch_id')))
            ->when($status === 'incomplete', fn ($q) => $q->where(function ($qq) { $qq->whereNull('check_in_at')->orWhereNull('check_out_at'); }))
            ->orderByDesc('work_date')
            ->orderBy('employee_id');

        $attendances = $query->paginate(50)->withQueryString();

        // Attach preview calculation for display (not persisted)
        $attendances->getCollection()->transform(function (Attendance $a) use ($service) {
            $a->preview = null;
            if ($a->check_in_at && $a->check_out_at) {
                try {
                    $a->preview = $service->calculate($a->check_in_at, $a->check_out_at);
                } catch (\Throwable $e) {
                    $a->preview = null;
                }
            }
            return $a;
        });

        $baseSummaryQuery = Attendance::query()
            ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
            ->when($divisionId, fn ($q) => $q->whereHas('slot', fn ($s) => $s->where('division_id', $divisionId)))
            ->when($worker, function ($q) use ($worker) {
                $q->whereHas('employee', function ($e) use ($worker) {
                    $e->where('full_name', 'like', "%{$worker}%")
                      ->orWhere('employee_code', 'like', "%{$worker}%");
                });
            });

        $summary = [
            'total' => (clone $baseSummaryQuery)->count(),
            'pending_review' => (clone $baseSummaryQuery)->whereNotNull('check_in_at')->whereNotNull('check_out_at')->whereDoesntHave('payroll', fn ($p) => $p->whereNotNull('payroll_batch_id'))->count(),
            'submitted' => (clone $baseSummaryQuery)->whereHas('payroll', fn ($p) => $p->whereNotNull('payroll_batch_id'))->count(),
            'incomplete' => (clone $baseSummaryQuery)->where(function ($qq) { $qq->whereNull('check_in_at')->orWhereNull('check_out_at'); })->count(),
        ];

        return view('pic.attendance-review.index', compact('attendances', 'divisions', 'dateFrom', 'dateTo', 'divisionId', 'worker', 'status', 'summary'));
    }

    public function revise(Request $request, Attendance $attendance, PayrollService $service): RedirectResponse
    {
        $data = $request->validate([
            'check_in_at' => ['required', 'date'],
            'check_out_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Alasan revisi wajib diisi.',
        ]);

        try {
            $service->reviseAttendance(
                $attendance,
                Carbon::parse($data['check_in_at']),
                Carbon::parse($data['check_out_at']),
                $data['reason'],
                $request->user()->id
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Attendance berhasil direvisi. Audit trail tersimpan.');
    }

    public function submit(Request $request, PayrollService $service): RedirectResponse
    {
        $data = $request->validate([
            'attendance_ids' => ['required', 'array', 'min:1'],
            'attendance_ids.*' => ['integer', 'distinct', 'exists:attendances,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ], [
            'attendance_ids.required' => 'Pilih minimal satu attendance untuk disubmit.',
        ]);

        try {
            $batch = $service->submitToPayrollBatch(
                array_map('intval', $data['attendance_ids']),
                $request->user()->id,
                $data['date_from'] ?? null,
                $data['date_to'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', "Batch {$batch->batch_code} berhasil disubmit ke Finance ({$batch->total_workers} pekerja, total Rp ".number_format($batch->total_amount, 0, ',', '.')."). Data terkunci.");
    }

    public function destroy(Request $request, Attendance $attendance, PayrollService $service): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->softDeleteAttendance($attendance, $request->user()->id, (string) ($data['reason'] ?? ''));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Attendance dihapus (soft delete). Data tidak tampil di review, riwayat tetap tersimpan di database.');
    }
}