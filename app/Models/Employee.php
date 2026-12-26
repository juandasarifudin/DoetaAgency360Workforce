<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'employee_code',
        'full_name',
        'phone',
        'bank_name',
        'bank_account_no',
        'bank_account_name',
        'status',
        'notes',
        'created_by',
        'updated_by',
        'email',
        'whatsapp',
        'address_ktp',
        'ktp_path',
        'ktp_deleted_at',
        'ktp_verified_by',
        'ktp_verified_at',
        'emergency_contact_name',
        'emergency_contact_phone',
        'education',
        'first_work_date',
        'registration_status',
        'registration_decision_by',
        'registration_decision_at',
        'registration_rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'ktp_deleted_at' => 'datetime',
            'ktp_verified_at' => 'datetime',
            'first_work_date' => 'date',
            'registration_decision_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ktpVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ktp_verified_by');
    }

    public function registrationDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registration_decision_by');
    }

    public function isPending(): bool
    {
        return $this->registration_status === 'pending';
    }
}
