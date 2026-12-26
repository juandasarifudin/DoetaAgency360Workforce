<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Services\AuditLogger;
use App\Services\TransferFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FinanceBatchController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $status = $request->query('status');

        $query = PayrollBatch::query()
            ->with(['submitter', 'financeMarker'])
            ->when($dateFrom, fn ($q) => $q->whereDate('period_end', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('period_start', '<=', $dateTo))
            ->when(in_array($status, ['submitted', 'paid', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');

        $batches = $query->paginate(20)->withQueryString();
        $summary = [
            'count' => (clone $query)->count(),
            'total_amount' => (clone $query)->sum('total_amount'),
            'pending_amount' => (clone $query)->where('status', 'submitted')->sum('total_amount'),
            'paid_amount' => (clone $query)->where('status', 'paid')->sum('total_amount'),
        ];

        return view('finance.batches.index', compact('batches', 'dateFrom', 'dateTo', 'status', 'summary'));
    }

    public function show(PayrollBatch $batch, TransferFeeService $fees): View
    {
        $batch->load(['submitter', 'financeMarker', 'payrolls.employee', 'payrolls.division', 'payrolls.location']);
        $payrolls = $batch->payrolls()->with(['employee', 'division', 'location'])->orderBy('work_date')->orderBy('employee_id')->get();
        $payment = $fees->batchPaymentSummary($batch);
        $feeConfig = $fees->config();

        return view('finance.batches.show', compact('batch', 'payrolls', 'payment', 'feeConfig'));
    }

    public function export(PayrollBatch $batch, \App\Services\PayrollExcelExportService $excel): Response
    {
        $batch->load(['submitter', 'financeMarker', 'payrolls.employee', 'payrolls.division', 'payrolls.location']);
        $rows = $batch->payrolls()->with(['employee', 'division', 'location'])->orderBy('work_date')->orderBy('employee_id')->get();

        $filename = "rekap-borobudur-{$batch->batch_code}.xls"; // SpreadsheetML (Excel-compatible)
        $xml = $excel->buildBatchXml($batch, $rows);

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function markPaid(Request $request, PayrollBatch $batch): RedirectResponse
    {
        if ($batch->status === 'paid') {
            return back()->with('success', 'Batch sudah ditandai paid.');
        }
        if ($batch->status === 'rejected') {
            return back()->withErrors(['batch' => 'Batch yang sudah direject tidak bisa ditandai paid.']);
        }

        DB::transaction(function () use ($request, $batch) {
            $locked = PayrollBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid') {
                return;
            }
            $locked->payrolls()->whereNotNull('payroll_batch_id')->update(['status' => 'paid']);
            $locked->update([
                'status' => 'paid',
                'finance_marked_by' => $request->user()->id,
                'finance_marked_at' => now(),
            ]);

            AuditLogger::log('finance.batch_marked_paid', $request->user()->id, 'payroll_batch', $locked->id, [
                'batch_code' => $locked->batch_code,
                'transfer_fee_total' => $locked->transfer_fee_total,
            ]);
        });

        return back()->with('success', "Batch {$batch->batch_code} ditandai PAID.");
    }

    public function reject(Request $request, PayrollBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Alasan reject wajib diisi.',
        ]);

        if ($batch->status === 'paid') {
            return back()->withErrors(['batch' => 'Batch yang sudah paid tidak bisa direject.']);
        }
        if ($batch->status === 'rejected') {
            return back()->with('success', 'Batch sudah berstatus rejected.');
        }

        DB::transaction(function () use ($request, $batch, $data) {
            $locked = PayrollBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'submitted') {
                return;
            }

            // Unlock payroll rows so HRD can review/revise/resubmit. Keep payroll row as draft snapshot.
            $locked->payrolls()->whereNotNull('payroll_batch_id')->update([
                'payroll_batch_id' => null,
                'status' => 'draft',
                'submitted_to_finance_at' => null,
                'submitted_to_finance_by' => null,
            ]);

            $locked->update([
                'status' => 'rejected',
                'rejected_by' => $request->user()->id,
                'rejected_at' => now(),
                'rejection_reason' => $data['reason'],
            ]);

            AuditLogger::log('finance.batch_rejected', $request->user()->id, 'payroll_batch', $locked->id, [
                'batch_code' => $locked->batch_code,
                'reason' => $data['reason'],
            ]);
        });

        return back()->with('success', "Batch {$batch->batch_code} direject dan dikembalikan ke HRD untuk review ulang.");
    }
}