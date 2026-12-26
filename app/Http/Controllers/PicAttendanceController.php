<?php

namespace App\Http\Controllers;

use App\Models\AttendanceToken;
use App\Models\Division;
use App\Models\Location;
use App\Models\ShiftAssignment;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PicAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $locationId = $request->query('location_id');
        $divisionId = $request->query('division_id');
        $workDate = $request->query('work_date', now()->toDateString());

        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $divisions = Division::where('is_active', true)
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->orderBy('name')
            ->get();

        $assignments = ShiftAssignment::query()
            ->with(['employee', 'slot.division', 'slot.location', 'attendance'])
            ->whereDate('work_date', $workDate)
            ->when($locationId, fn ($q) => $q->whereHas('slot', fn ($s) => $s->where('location_id', $locationId)))
            ->when($divisionId, fn ($q) => $q->whereHas('slot', fn ($s) => $s->where('division_id', $divisionId)))
            ->whereIn('status', ['booked', 'confirmed', 'checked_in', 'completed'])
            ->orderByRaw("CASE WHEN status = 'checked_in' THEN 0 WHEN status IN ('booked','confirmed') THEN 1 WHEN status = 'completed' THEN 2 ELSE 3 END")
            ->orderBy('start_time')
            ->get();

        $activeToken = AttendanceToken::query()
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($divisionId, fn ($q) => $q->where('division_id', $divisionId), fn ($q) => $q->whereNull('division_id'))
            ->whereDate('work_date', $workDate)
            ->where('expires_at', '>=', now()->subSeconds(AttendanceService::TOKEN_GRACE_SECONDS))
            ->latest('id')
            ->first();

        $checkinUrl = $activeToken ? route('worker.attendance.show', ['token' => $activeToken->token_plain]) : null;

        return view('pic.attendance.index', compact(
            'locations', 'divisions', 'locationId', 'divisionId', 'workDate', 'assignments', 'activeToken', 'checkinUrl'
        ));
    }

    public function token(Request $request, AttendanceService $service): JsonResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'work_date' => ['required', 'date'],
        ]);

        $divisionId = $data['division_id'] ?? null;
        if ($divisionId) {
            $ok = Division::whereKey($divisionId)->where('location_id', $data['location_id'])->exists();
            if (! $ok) {
                return response()->json(['message' => 'Divisi tidak sesuai lokasi.'], 422);
            }
        }

        $token = $service->createToken((int) $data['location_id'], $divisionId ? (int) $divisionId : null, $data['work_date'], $request->user()->id);
        $url = route('worker.attendance.show', ['token' => $token->token_plain]);

        return response()->json([
            'token' => $token->token_plain,
            'expires_at' => $token->expires_at?->toIso8601String(),
            'expires_in' => AttendanceService::TOKEN_TTL_SECONDS,
            'url' => $url,
        ]);
    }

    public function checkout(Request $request, ShiftAssignment $assignment, AttendanceService $service): RedirectResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'integer', 'min:0', 'max:50000'],
        ], [
            'lat.required' => 'Lokasi GPS wajib diizinkan untuk checkout.',
            'lng.required' => 'Lokasi GPS wajib diizinkan untuk checkout.',
        ]);

        $service->checkOut($assignment, $request->user()->id, [
            'lat' => (float) $data['lat'],
            'lng' => (float) $data['lng'],
            'accuracy_m' => $data['accuracy_m'] ?? null,
        ], 'pic');

        return back()->with('success', 'Checkout berhasil dicatat oleh PIC.');
    }
}