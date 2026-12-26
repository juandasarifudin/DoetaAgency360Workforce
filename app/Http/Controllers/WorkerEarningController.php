<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkerEarningController extends Controller
{
    public function index(Request $request): View
    {
        $employee = $request->user()->employee;
        $payrolls = collect();
        $summary = ['total' => 0, 'count' => 0];

        if ($employee) {
            $query = Payroll::query()
                ->with(['division', 'location'])
                ->where('employee_id', $employee->id)
                ->orderByDesc('work_date')
                ->orderByDesc('id');

            $summary['count'] = (clone $query)->count();
            $summary['total'] = (clone $query)->sum('worker_total_amount');
            $payrolls = $query->paginate(20);
        }

        return view('worker.earnings.index', compact('employee', 'payrolls', 'summary'));
    }
}