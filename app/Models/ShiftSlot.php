<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftSlot extends Model
{
    protected $fillable = [
        'manpower_request_item_id', 'location_id', 'division_id', 'work_date',
        'start_time', 'end_time', 'planned_duration_minutes', 'slot_no', 'status', 'published_at', 'created_by', 'current_assignment_id',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'published_at' => 'datetime',
            'planned_duration_minutes' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ManpowerRequestItem::class, 'manpower_request_item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function currentAssignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'current_assignment_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class);
    }
}