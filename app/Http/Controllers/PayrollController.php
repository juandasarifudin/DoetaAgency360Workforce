<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Payroll;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        [$dateFrom, $dateTo, $status, $query] = $this->filteredQuery($request);

        $payrolls = (clone $query)->paginate(25)->withQueryString();

        $summary = [
            'count' => (clone $query)->count(),
            'client_total' => (clone $query)->sum('client_total_amount'),
            'eligible_unprocessed' => Attendance::query()
                ->whereNotNull('check_in_at')
                ->whereNotNull('check_out_at')
                ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
                ->whereDoesntHave('payroll')
                ->count(),
        ];

        return view('payrolls.index', compact('payrolls', 'dateFrom', 'dateTo', 'status', 'summary'));
    }

    public function export(Request $request): StreamedResponse
    {
        [$dateFrom, $dateTo, $status, $query] = $this->filteredQuery($request);
        $rows = (clone $query)->get();

        $from = $dateFrom ?: 'awal';
        $to = $dateTo ?: 'akhir';
        $filename = "rekap-payroll-borobudur_{$from}_sd_{$to}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Tanggal Kerja', 'Kode Pekerja', 'Nama Pekerja', 'Divisi', 'Lokasi',
                'Check In Aktual', 'Check Out Aktual', 'Durasi (Menit)', 'Durasi (Jam)',
                'Tipe Shift', 'Tarif Dasar (9 Jam)', 'Jam OT', 'Tarif OT/Jam', 'Nominal OT',
                'Biaya Admin', 'Total Tagihan Client', 'Status',
            ]);

            foreach ($rows as $p) {
                $hours = intdiv((int) $p->actual_work_minutes, 60);
                $minutes = ((int) $p->actual_work_minutes) % 60;
                fputcsv($out, [
                    $p->work_date?->format('Y-m-d'),
                    $p->employee?->employee_code,
                    $p->employee?->full_name,
                    $p->division?->name,
                    $p->location?->name,
                    $p->check_in_at?->format('Y-m-d H:i'),
                    $p->check_out_at?->format('Y-m-d H:i'),
                    $p->actual_work_minutes,
                    $hours.' jam '.$minutes.' menit',
                    $p->is_night_shift ? 'Malam' : 'Siang',
                    $p->client_base_amount,
                    $p->client_ot_hours,
                    $p->client_ot_rate,
                    $p->client_ot_amount,
                    $p->client_admin_fee,
                    $p->client_total_amount,
                    $p->status,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function generate(Request $request, PayrollService $service): RedirectResponse
    {
        // Legacy endpoint: keep for backward compatibility, but the official flow is
        // HRD/PIC Attendance Review -> Submit to Payroll (batch) -> Finance.
        abort_unless(in_array($request->user()->role?->value ?? $request->user()->role, ['super_admin','admin'], true), 403, 'Generate payroll manual hanya untuk admin internal. Gunakan Attendance Review (HRD) -> Submit to Payroll.');

        $request->merge([
            'date_from' => $request->input('date_from') ?: null,
            'date_to' => $request->input('date_to') ?: null,
        ]);
        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $count = $service->generateFromAttendances($request->user()->id, $data['date_from'] ?? null, $data['date_to'] ?? null);
        return back()->with('success', "Payroll diproses untuk {$count} attendance checkout. (Legacy) Gunakan alur HRD Review untuk submit resmi ke Finance.");
    }
    public function show(Payroll $payroll): View
    {
        $payroll->load(['employee', 'division', 'location', 'attendance', 'assignment.slot', 'generator', 'batch']);
        return view('payrolls.show', compact('payroll'));
    }

    public function finalize(Request $request, Payroll $payroll): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->value ?? $request->user()->role, ['super_admin','admin'], true), 403);
        if ($payroll->isLocked()) {
            return back()->withErrors(['status' => 'Payroll yang sudah disubmit ke Finance terkunci.']);
        }
        $payroll->update(['status' => 'finalized']);
        return back()->with('success', 'Payroll ditandai finalized.');
    }

    public function markPaid(Request $request, Payroll $payroll): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->value ?? $request->user()->role, ['super_admin','admin'], true), 403);
        if ($payroll->isLocked()) {
            return back()->withErrors(['status' => 'Status paid untuk batch harus diubah dari menu Batch Payroll (Finance).']);
        }
        $payroll->update(['status' => 'paid']);
        return back()->with('success', 'Payroll ditandai paid.');
    }
    private function filteredQuery(Request $request): array
    {
        $dateFrom = $request->query('date_from') ?: null;
        $dateTo = $request->query('date_to') ?: null;
        $status = $request->query('status') ?: null;

        $query = Payroll::query()
            ->with(['employee', 'division', 'location', 'attendance'])
            ->when($dateFrom, fn ($q) => $q->whereDate('work_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('work_date', '<=', $dateTo))
            ->when(in_array($status, ['draft', 'finalized', 'paid'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        return [$dateFrom, $dateTo, $status, $query];
    }
}