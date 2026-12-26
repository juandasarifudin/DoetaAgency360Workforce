<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ManpowerRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'location_id', 'request_date', 'work_date', 'requested_by_name', 'notes',
        'status', 'published_at', 'published_by', 'roster_sent_at', 'roster_sent_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'work_date' => 'date',
            'published_at' => 'datetime',
            'roster_sent_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ManpowerRequestItem::class);
    }

    public function rosterRevisions(): HasMany
    {
        return $this->hasMany(RosterRevision::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rosterSender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'roster_sent_by');
    }
}