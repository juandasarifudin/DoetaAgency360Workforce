<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterRevision extends Model
{
    protected $fillable = [
        'manpower_request_id', 'work_date', 'shift_slot_id', 'old_employee_id', 'new_employee_id',
        'change_type', 'reason',
        'old_required_qty', 'new_required_qty', 'affected_open_slots', 'affected_filled_slots',
        'changed_by', 'changed_at', 'notified_to_client_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'changed_at' => 'datetime',
            'notified_to_client_at' => 'datetime',
            'old_required_qty' => 'integer',
            'new_required_qty' => 'integer',
            'affected_open_slots' => 'integer',
            'affected_filled_slots' => 'integer',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ManpowerRequest::class, 'manpower_request_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ShiftSlot::class, 'shift_slot_id');
    }

    public function oldEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'old_employee_id');
    }

    public function newEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'new_employee_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}