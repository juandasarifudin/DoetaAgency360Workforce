<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ManpowerRequestItem;
use App\Models\ShiftAssignment;
use App\Models\ShiftSlot;
use App\Services\ShiftBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkerBookingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee;
        $workDate = $request->query('work_date');

        $openGroups = ShiftSlot::query()
            ->select([
                'manpower_request_item_id',
                'work_date',
                'division_id',
                'location_id',
                'start_time',
                DB::raw('COUNT(*) as open_slots'),
            ])
            ->where('status', 'open')
            ->whereNull('current_assignment_id')
            ->when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))
            ->groupBy('manpower_request_item_id', 'work_date', 'division_id', 'location_id', 'start_time')
            ->orderBy('work_date')
            ->orderBy('start_time')
            ->orderBy('division_id')
            ->get();

        $itemIds = $openGroups->pluck('manpower_request_item_id')->filter()->unique()->values();
        $items = ManpowerRequestItem::query()
            ->with(['division', 'request.location'])
            ->whereIn('id', $itemIds)
            ->get()
            ->keyBy('id');

        $openGroups = $openGroups->map(function ($row) use ($items) {
            $item = $items->get($row->manpower_request_item_id);
            $row->division_name = $item?->division?->name ?? '-';
            $row->location_name = $item?->request?->location?->name ?? '-';
            $row->special_notes = $item?->special_notes;
            $row->required_qty = $item?->required_qty;
            return $row;
        });

        $myAssignments = collect();
        if ($employee) {
            $myAssignments = ShiftAssignment::query()
                ->with(['slot.division', 'slot.location'])
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['booked', 'confirmed', 'checked_in'])
                ->orderBy('work_date')
                ->orderBy('start_time')
                ->get();
        }

        return view('worker.bookings.index', compact('openGroups', 'myAssignments', 'workDate', 'employee'));
    }

    public function store(Request $request, ManpowerRequestItem $item, ShiftBookingService $bookingService): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;

        if (! $employee) {
            return back()->withErrors(['slot' => 'Akun Anda belum terhubung ke data pekerja. Hubungi Admin/Recruitment.']);
        }

        $bookingService->bookFirstAvailableSlot($item->id, $employee, $user->id, 'worker_self');

        return back()->with('success', 'Slot berhasil dibooking.');
    }
}