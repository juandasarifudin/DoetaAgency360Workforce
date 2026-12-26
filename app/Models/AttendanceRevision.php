<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRevision extends Model
{
    protected $fillable = [
        'attendance_id', 'revised_by',
        'old_check_in_at', 'old_check_out_at',
        'new_check_in_at', 'new_check_out_at',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'old_check_in_at' => 'datetime',
            'old_check_out_at' => 'datetime',
            'new_check_in_at' => 'datetime',
            'new_check_out_at' => 'datetime',
        ];
    }

    public function attendance(): BelongsTo { return $this->belongsTo(Attendance::class); }
    public function reviser(): BelongsTo { return $this->belongsTo(User::class, 'revised_by'); }
}