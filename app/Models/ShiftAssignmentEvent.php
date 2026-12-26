<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftAssignmentEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'shift_assignment_id', 'shift_slot_id', 'employee_id', 'event_type',
        'from_status', 'to_status', 'actor_user_id', 'related_assignment_id', 'reason', 'occurred_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'shift_assignment_id');
    }
}
