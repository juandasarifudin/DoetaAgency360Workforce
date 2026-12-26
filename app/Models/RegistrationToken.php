<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationToken extends Model
{
    protected $table = 'registration_tokens';

    protected $fillable = [
        'id', 'token_hash', 'token_encrypted', 'expires_at', 'rotated_at', 'rotated_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'rotated_at' => 'datetime',
        ];
    }

    public function rotator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rotated_by');
    }
}
