<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payroll extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'attendance_id', 'payroll_batch_id', 'shift_assignment_id', 'employee_id', 'shift_slot_id', 'location_id', 'division_id',
        'work_date', 'check_in_at', 'check_out_at', 'actual_work_minutes', 'is_night_shift',
        'client_base_amount', 'client_ot_hours', 'client_ot_rate', 'client_ot_amount', 'client_admin_fee', 'client_total_amount',
        'worker_base_amount', 'worker_ot_hours', 'worker_ot_rate', 'worker_ot_amount', 'worker_total_amount', 'loyalty_unpaid_hours',
        'gross_margin_amount', 'rate_snapshot', 'status', 'transfer_fee_amount',
        'generated_by', 'reviewed_by', 'reviewed_at', 'submitted_to_finance_at', 'submitted_to_finance_by', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'generated_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'submitted_to_finance_at' => 'datetime',
            'is_night_shift' => 'boolean',
            'actual_work_minutes' => 'integer',
            'client_base_amount' => 'integer',
            'client_ot_hours' => 'integer',
            'client_ot_rate' => 'integer',
            'client_ot_amount' => 'integer',
            'client_admin_fee' => 'integer',
            'client_total_amount' => 'integer',
            'worker_base_amount' => 'integer',
            'worker_ot_hours' => 'integer',
            'worker_ot_rate' => 'integer',
            'worker_ot_amount' => 'integer',
            'worker_total_amount' => 'integer',
            'loyalty_unpaid_hours' => 'integer',
            'gross_margin_amount' => 'integer',
            'transfer_fee_amount' => 'integer',
        ];
    }

    public function attendance(): BelongsTo { return $this->belongsTo(Attendance::class); }
    public function batch(): BelongsTo { return $this->belongsTo(PayrollBatch::class, 'payroll_batch_id'); }
    public function assignment(): BelongsTo { return $this->belongsTo(ShiftAssignment::class, 'shift_assignment_id'); }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function slot(): BelongsTo { return $this->belongsTo(ShiftSlot::class, 'shift_slot_id'); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function division(): BelongsTo { return $this->belongsTo(Division::class); }
    public function generator(): BelongsTo { return $this->belongsTo(User::class, 'generated_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_to_finance_by'); }

    public function isLocked(): bool
    {
        return $this->payroll_batch_id !== null || $this->submitted_to_finance_at !== null;
    }
}