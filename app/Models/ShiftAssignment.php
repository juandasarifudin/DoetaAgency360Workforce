<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShiftAssignment extends Model
{
    protected $fillable = [
        'shift_slot_id', 'employee_id', 'work_date', 'start_time', 'end_time', 'planned_duration_minutes',
        'assigned_by', 'assignment_source', 'status',
        'booked_at', 'cancelled_at', 'cancel_reason', 'replaces_assignment_id',
        'replaced_by_assignment_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'booked_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'planned_duration_minutes' => 'integer',
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ShiftSlot::class, 'shift_slot_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_assignment_id');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_assignment_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShiftAssignmentEvent::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }
}