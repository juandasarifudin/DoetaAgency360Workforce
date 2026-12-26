<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Location;
use App\Models\ManpowerRequest;
use App\Models\ManpowerRequestItem;
use App\Models\ShiftSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManpowerRequestController extends Controller
{
    public function index(Request $request): View
    {
        $workDate = $request->query('work_date');
        $status = $request->query('status');

        $requests = ManpowerRequest::query()
            ->with(['location'])
            ->withCount('items')
            ->when($workDate, fn ($q) => $q->whereDate('work_date', $workDate))
            ->when(in_array($status, ['draft', 'published', 'closed', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('manpower-requests.index', compact('requests', 'workDate', 'status'));
    }

    public function create(): View
    {
        return view('manpower-requests.create', [
            'requestModel' => new ManpowerRequest([
                'request_date' => now()->toDateString(),
                'work_date' => now()->addDay()->toDateString(),
                'status' => 'draft',
            ]),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'request_date' => ['required', 'date'],
            'work_date' => ['required', 'date', 'after_or_equal:request_date'],
            'requested_by_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'work_date.after_or_equal' => 'Tanggal kerja tidak boleh sebelum tanggal request diterima.',
        ]);

        $data['status'] = 'draft';
        $data['created_by'] = $request->user()->id;

        $manpowerRequest = ManpowerRequest::create($data);

        return redirect()->route('manpower-requests.show', $manpowerRequest)
            ->with('success', 'Request dibuat. Tambahkan item kebutuhan divisi lalu generate slot.');
    }

    public function show(ManpowerRequest $manpowerRequest): View
    {
        $manpowerRequest->load([
            'location',
            'items.division',
            'items.slots.currentAssignment.employee',
        ]);

        $divisions = Division::where('location_id', $manpowerRequest->location_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $slotSummary = [
            'total' => ShiftSlot::whereHas('item', fn ($q) => $q->where('manpower_request_id', $manpowerRequest->id))->count(),
            'open' => ShiftSlot::whereHas('item', fn ($q) => $q->where('manpower_request_id', $manpowerRequest->id))->where('status', 'open')->count(),
            'filled' => ShiftSlot::whereHas('item', fn ($q) => $q->where('manpower_request_id', $manpowerRequest->id))->where('status', 'filled')->count(),
        ];

        return view('manpower-requests.show', compact('manpowerRequest', 'divisions', 'slotSummary'));
    }

    public function addItem(Request $request, ManpowerRequest $manpowerRequest): RedirectResponse
    {
        if (in_array($manpowerRequest->status, ['cancelled', 'closed'], true)) {
            return back()->withErrors(['status' => 'Item tidak bisa ditambah pada request yang sudah cancelled/closed.']);
        }

        $data = $request->validate([
            'division_id' => ['required', 'exists:divisions,id'],
            'start_time' => ['required', 'date_format:H:i'],
            'required_qty' => ['required', 'integer', 'min:1', 'max:200'],
            'special_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $division = Division::findOrFail($data['division_id']);
        if ((int) $division->location_id !== (int) $manpowerRequest->location_id) {
            throw ValidationException::withMessages(['division_id' => 'Divisi tidak sesuai lokasi request.']);
        }

        // Jam selesai tidak diinput saat request. Actual checkout dicatat saat absensi (Tahap 6).
        $data['end_time'] = null;
        $data['planned_duration_minutes'] = 540; // estimasi validasi bentrok saja, bukan jam selesai aktual / bukan dasar payroll

        $manpowerRequest->items()->create($data);

        return back()->with('success', 'Item kebutuhan ditambahkan. Klik Generate/Publish Slot untuk membuat slot.');
    }

    public function deleteItem(ManpowerRequest $manpowerRequest, ManpowerRequestItem $item): RedirectResponse
    {
        if ($manpowerRequest->status !== 'draft' || (int) $item->manpower_request_id !== (int) $manpowerRequest->id) {
            return back()->withErrors(['status' => 'Item hanya bisa dihapus saat request masih draft.']);
        }

        $item->delete();

        return back()->with('success', 'Item dihapus.');
    }

    public function publish(Request $request, ManpowerRequest $manpowerRequest): RedirectResponse
    {
        if ($manpowerRequest->items()->count() === 0) {
            return back()->withErrors(['items' => 'Tambahkan minimal 1 item sebelum publish/generate slot.']);
        }

        if (in_array($manpowerRequest->status, ['cancelled', 'closed'], true)) {
            return back()->withErrors(['status' => 'Request ini tidak bisa dipublish.']);
        }

        DB::transaction(function () use ($manpowerRequest, $request) {
            $locked = ManpowerRequest::whereKey($manpowerRequest->id)->lockForUpdate()->firstOrFail();
            $locked->load('items');

            $now = now();
            foreach ($locked->items as $item) {
                $existingMax = ShiftSlot::where('manpower_request_item_id', $item->id)->max('slot_no');
                $startNo = $existingMax ? ((int) $existingMax + 1) : 1;
                $existingCount = ShiftSlot::where('manpower_request_item_id', $item->id)->count();
                $toCreate = max(0, ((int) $item->required_qty) - $existingCount);

                for ($i = 0; $i < $toCreate; $i++) {
                    ShiftSlot::create([
                        'manpower_request_item_id' => $item->id,
                        'location_id' => $locked->location_id,
                        'division_id' => $item->division_id,
                        'work_date' => $locked->work_date,
                        'start_time' => $item->start_time,
                        'end_time' => $item->end_time, // null saat request; actual checkout dicatat saat absensi
                        'planned_duration_minutes' => $item->planned_duration_minutes ?: 540,
                        'slot_no' => $startNo + $i,
                        'status' => 'open',
                        'published_at' => $now,
                        'created_by' => $request->user()->id,
                    ]);
                }
            }

            $locked->update([
                'status' => 'published',
                'published_at' => $locked->published_at ?? $now,
                'published_by' => $locked->published_by ?? $request->user()->id,
            ]);
        });

        return back()->with('success', 'Slot berhasil digenerate (idempotent). Slot baru ditambahkan tanpa menghapus slot/booking existing.');
    }

    public function destroy(ManpowerRequest $manpowerRequest): RedirectResponse
    {
        if ($manpowerRequest->status !== 'draft') {
            return back()->withErrors(['status' => 'Hanya request draft yang bisa dihapus.']);
        }

        $hasSlots = ShiftSlot::whereHas('item', fn ($q) => $q->where('manpower_request_id', $manpowerRequest->id))->exists();
        if ($hasSlots) {
            return back()->withErrors(['status' => 'Request yang sudah memiliki slot tidak bisa dihapus.']);
        }

        DB::transaction(function () use ($manpowerRequest) {
            $manpowerRequest->items()->delete();
            $manpowerRequest->delete(); // soft delete model; aman untuk draft salah input
        });

        return redirect()->route('manpower-requests.index')->with('success', 'Request draft berhasil dihapus.');
    }
}