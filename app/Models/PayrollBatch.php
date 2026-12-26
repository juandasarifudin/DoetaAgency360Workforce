<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollBatch extends Model
{
    protected $fillable = [
        'batch_code', 'period_start', 'period_end', 'status',
        'submitted_by', 'submitted_at', 'finance_marked_by', 'finance_marked_at',
        'rejected_by', 'rejected_at', 'rejection_reason',
        'total_workers', 'total_amount', 'notes',
        'transfer_fee_total', 'worker_payment_breakdown', 'worker_payment_calculated_at', 'worker_payment_calculated_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'submitted_at' => 'datetime',
            'finance_marked_at' => 'datetime',
            'rejected_at' => 'datetime',
            'worker_payment_calculated_at' => 'datetime',
            'worker_payment_breakdown' => 'array',
            'transfer_fee_total' => 'integer',
            'total_workers' => 'integer',
            'total_amount' => 'integer',
        ];
    }

    public function payrolls(): HasMany { return $this->hasMany(Payroll::class); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }
    public function financeMarker(): BelongsTo { return $this->belongsTo(User::class, 'finance_marked_by'); }
    public function rejector(): BelongsTo { return $this->belongsTo(User::class, 'rejected_by'); }
}