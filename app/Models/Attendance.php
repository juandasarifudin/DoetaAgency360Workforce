<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'shift_assignment_id', 'employee_id', 'shift_slot_id', 'work_date',
        'check_in_at', 'check_in_method', 'check_in_token_id', 'checked_in_by',
        'check_in_lat', 'check_in_lng', 'check_in_accuracy_m', 'check_in_distance_m', 'check_in_captured_at',
        'check_out_at', 'check_out_method', 'checked_out_by',
        'check_out_lat', 'check_out_lng', 'check_out_accuracy_m', 'check_out_distance_m', 'check_out_captured_at',
        'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_captured_at' => 'datetime',
            'check_out_captured_at' => 'datetime',
            'check_in_lat' => 'decimal:7',
            'check_in_lng' => 'decimal:7',
            'check_out_lat' => 'decimal:7',
            'check_out_lng' => 'decimal:7',
            'check_in_accuracy_m' => 'integer',
            'check_out_accuracy_m' => 'integer',
            'check_in_distance_m' => 'integer',
            'check_out_distance_m' => 'integer',
        ];
    }

    public function assignment(): BelongsTo { return $this->belongsTo(ShiftAssignment::class, 'shift_assignment_id'); }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function slot(): BelongsTo { return $this->belongsTo(ShiftSlot::class, 'shift_slot_id'); }
    public function checkInToken(): BelongsTo { return $this->belongsTo(AttendanceToken::class, 'check_in_token_id'); }
    public function checkedInBy(): BelongsTo { return $this->belongsTo(User::class, 'checked_in_by'); }
    public function checkedOutBy(): BelongsTo { return $this->belongsTo(User::class, 'checked_out_by'); }
    public function payroll(): HasOne { return $this->hasOne(Payroll::class); }
    public function revisions(): HasMany { return $this->hasMany(AttendanceRevision::class)->latest(); }

    public function isComplete(): bool
    {
        return $this->check_in_at !== null && $this->check_out_at !== null;
    }
}