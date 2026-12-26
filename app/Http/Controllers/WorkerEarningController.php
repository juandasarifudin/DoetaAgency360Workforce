<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Services\TransferFeeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkerEarningController extends Controller
{
    public function index(Request $request, TransferFeeService $fees): View
    {
        $employee = $request->user()->employee;
        $payrolls = collect();
        $transactions = collect();
        $summary = ['count' => 0, 'gross' => 0, 'fee' => 0, 'net' => 0, 'total' => 0];

        if ($employee) {
            $query = Payroll::query()
                ->with(['division', 'location', 'employee'])
                ->where('employee_id', $employee->id)
                ->orderByDesc('work_date')
                ->orderByDesc('id');

            // Group into payment transactions so the transfer fee is charged
            // once per payment transaction, never per workday.
            $transactions = $fees->workerTransactions((clone $query)->get());
            $summary = [
                'count' => (clone $query)->count(),
                'gross' => (int) $transactions->sum('gross'),
                'fee' => (int) $transactions->sum('fee'),
                'net' => (int) $transactions->sum('net'),
                'total' => (int) $transactions->sum('net'),
            ];
            $payrolls = $query->paginate(20);
        }

        return view('worker.earnings.index', compact('employee', 'payrolls', 'summary', 'transactions'));
    }
}
