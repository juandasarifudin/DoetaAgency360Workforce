<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ManpowerRequest;
use App\Models\RosterRevision;
use App\Models\ShiftSlot;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RosterController extends Controller
{
    public function index(Request $request): View
    {
        $workDate = $request->query('work_date', now()->toDateString());

        $slots = ShiftSlot::query()
            ->with(['division', 'location', 'currentAssignment.employee', 'item.request'])
            ->when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))
            ->orderBy('work_date')
            ->orderBy('division_id')
            ->orderBy('start_time')
            ->orderByRaw("CASE WHEN status = 'filled' THEN 0 WHEN status = 'open' THEN 1 ELSE 2 END")
            ->orderBy('slot_no')
            ->paginate(50)
            ->withQueryString();

        $summary = [
            'total' => ShiftSlot::when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))->count(),
            'open' => ShiftSlot::when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))->where('status', 'open')->count(),
            'filled' => ShiftSlot::when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))->where('status', 'filled')->count(),
        ];

        $employees = Employee::where('status', 'active')->orderBy('full_name')->get(['id', 'employee_code', 'full_name']);

        $revisions = RosterRevision::query()
            ->with(['oldEmployee', 'newEmployee', 'slot.division'])
            ->when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))
            ->orderByDesc('changed_at')
            ->limit(20)
            ->get();

        $requestsForDate = ManpowerRequest::query()
            ->when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))
            ->orderByDesc('id')
            ->get(['id', 'work_date', 'status', 'roster_sent_at']);

        return view('roster.index', compact('slots', 'workDate', 'summary', 'employees', 'revisions', 'requestsForDate'));
    }
}