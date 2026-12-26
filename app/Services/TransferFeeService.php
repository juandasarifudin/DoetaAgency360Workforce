<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollBatch;
use Illuminate\Support\Collection;

class TransferFeeService
{
    public const SETTING_KEY = 'transfer_fee';
    public const DEFAULT_CONFIG = ['bca' => 0, 'non_bca' => 2500];

    /**
     * @return array{bca: int, non_bca: int}
     */
    public function config(): array
    {
        $value = AppSetting::value(self::SETTING_KEY, self::DEFAULT_CONFIG);

        return [
            'bca' => max(0, (int) ($value['bca'] ?? 0)),
            'non_bca' => max(0, (int) ($value['non_bca'] ?? 2500)),
        ];
    }

    public function isBca(?string $bankName): bool
    {
        $name = strtoupper(trim((string) $bankName));
        if ($name === '') {
            return false;
        }

        return str_contains($name, 'BCA') || str_contains($name, 'BANK CENTRAL ASIA');
    }

    public function feeForBank(?string $bankName): int
    {
        $config = $this->config();

        return $this->isBca($bankName) ? $config['bca'] : $config['non_bca'];
    }

    /**
     * Transfer fee is charged once per payment transaction (batch), never per workday.
     * Fee is capped at gross THP so net THP is never negative.
     *
     * @return array{gross: int, fee: int, net: int}
     */
    public function calculate(int $gross, ?string $bankName): array
    {
        $gross = max(0, $gross);
        $fee = min($gross, $this->feeForBank($bankName));

        return [
            'gross' => $gross,
            'fee' => $fee,
            'net' => $gross - $fee,
        ];
    }

    /**
     * Build the per-worker payment breakdown frozen at batch submission time.
     * Keyed by employee_id; one entry per worker in this payment transaction.
     *
     * @param  Collection<int, Payroll>  $payrolls
     * @return array<int|string, array<string, mixed>>
     */
    public function buildBatchBreakdown(Collection $payrolls): array
    {
        $breakdown = [];

        foreach ($payrolls->groupBy('employee_id') as $employeeId => $rows) {
            $employee = $rows->first()?->employee;
            $gross = (int) $rows->sum('worker_total_amount');
            $calc = $this->calculate($gross, $employee?->bank_name);

            $breakdown[(string) $employeeId] = [
                'employee_id' => (int) $employeeId,
                'employee_code' => $employee?->employee_code,
                'full_name' => $employee?->full_name,
                'bank_name' => $employee?->bank_name,
                'bank_account_no' => $employee?->bank_account_no,
                'gross' => $calc['gross'],
                'fee' => $calc['fee'],
                'net' => $calc['net'],
            ];
        }

        return $breakdown;
    }

    /**
     * Resolve locked batch payment breakdown; fall back to on-the-fly calculation
     * for legacy batches created before the transfer-fee feature.
     *
     * @return array{rows: array<int, array<string, mixed>>, gross_total: int, fee_total: int, net_total: int}
     */
    public function batchPaymentSummary(PayrollBatch $batch): array
    {
        $snapshot = is_array($batch->worker_payment_breakdown) ? $batch->worker_payment_breakdown : null;
        $rows = [];

        if ($snapshot) {
            foreach ($snapshot as $entry) {
                $rows[] = [
                    'employee_id' => (int) ($entry['employee_id'] ?? 0),
                    'employee_code' => $entry['employee_code'] ?? '-',
                    'full_name' => $entry['full_name'] ?? '-',
                    'bank_name' => $entry['bank_name'] ?? '-',
                    'bank_account_no' => $entry['bank_account_no'] ?? '-',
                    'gross' => (int) ($entry['gross'] ?? 0),
                    'fee' => (int) ($entry['fee'] ?? 0),
                    'net' => (int) ($entry['net'] ?? 0),
                ];
            }
        } else {
            $payrolls = $batch->payrolls()->with('employee')->get();
            foreach ($this->buildBatchBreakdown($payrolls) as $entry) {
                $rows[] = $entry;
            }
        }

        usort($rows, static fn (array $a, array $b) => strcmp((string) $a['full_name'], (string) $b['full_name']));

        return [
            'rows' => $rows,
            'gross_total' => array_sum(array_column($rows, 'gross')),
            'fee_total' => array_sum(array_column($rows, 'fee')),
            'net_total' => array_sum(array_column($rows, 'net')),
        ];
    }

    /**
     * Group an employee's payroll slips into payment transactions (per batch)
     * so the transfer fee is applied exactly once per transaction.
     *
     * @param  Collection<int, Payroll>  $payrolls
     * @return Collection<int, array<string, mixed>>
     */
    public function workerTransactions(Collection $payrolls, ?Collection $batches = null): Collection
    {
        $batches ??= PayrollBatch::query()->whereIn('id', $payrolls->pluck('payroll_batch_id')->filter()->unique())->get()->keyBy('id');

        return $payrolls->groupBy(fn (Payroll $p) => $p->payroll_batch_id ? 'batch_'.$p->payroll_batch_id : 'standalone_'.$p->id)
            ->map(function (Collection $rows, string $key) use ($batches) {
                $batch = $rows->first()?->payroll_batch_id ? $batches->get($rows->first()->payroll_batch_id) : null;
                $employee = $rows->first()?->employee;
                $gross = (int) $rows->sum('worker_total_amount');

                $fee = null;
                if ($batch && is_array($batch->worker_payment_breakdown)) {
                    $entry = $batch->worker_payment_breakdown[(string) ($employee?->id ?? '')]
                        ?? $batch->worker_payment_breakdown[(int) ($employee?->id ?? 0)]
                        ?? null;
                    if (is_array($entry)) {
                        $fee = (int) $entry['fee'];
                    }
                }

                if ($fee === null) {
                    $fee = min($gross, $this->feeForBank($employee?->bank_name));
                }

                $status = $batch?->status === 'paid' || (! $batch && $rows->contains('status', 'paid'))
                    ? 'paid'
                    : ($batch?->status === 'rejected' ? 'rejected' : ($batch ? 'submitted' : ($rows->first()?->status ?? 'draft')));

                return [
                    'key' => $key,
                    'batch_code' => $batch?->batch_code,
                    'period' => $batch
                        ? $batch->period_start?->format('d M Y').' - '.$batch->period_end?->format('d M Y')
                        : $rows->first()?->work_date?->format('d M Y'),
                    'slip_count' => $rows->count(),
                    'bank_name' => $employee?->bank_name,
                    'gross' => $gross,
                    'fee' => min($gross, $fee),
                    'net' => $gross - min($gross, $fee),
                    'status' => $status,
                    'paid_at' => $batch?->finance_marked_at,
                ];
            })
            ->sortByDesc('period')
            ->values();
    }
}
