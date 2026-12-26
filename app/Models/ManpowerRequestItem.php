<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManpowerRequestItem extends Model
{
    protected $fillable = [
        'manpower_request_id', 'division_id', 'start_time', 'end_time', 'planned_duration_minutes', 'required_qty', 'special_notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_duration_minutes' => 'integer',
            'required_qty' => 'integer',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ManpowerRequest::class, 'manpower_request_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ShiftSlot::class);
    }
}