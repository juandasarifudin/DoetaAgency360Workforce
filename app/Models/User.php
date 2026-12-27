<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Services\LoginIdService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'login_id',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
        'last_login_at',
        'can_manage_registration_token',
        'pic_division_id',
        'must_change_password',
        'temporary_password_sent_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->login_id)) {
                $role = $user->role instanceof UserRole ? $user->role->value : ($user->role ?? UserRole::WORKER->value);
                $user->login_id = app(LoginIdService::class)->generate((string) $role);
            }
        });
    }

    /**
     * ID-based authentication (login_id instead of email).
     */
    public function getAuthIdentifierName(): string
    {
        return 'login_id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->getAttribute('login_id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'temporary_password_sent_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'can_manage_registration_token' => 'boolean',
            'role' => UserRole::class,
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function picDivision(): BelongsTo
    {
        return $this->belongsTo(PicDivision::class);
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $roleValue = $this->role instanceof UserRole ? $this->role->value : $this->role;

        foreach ($roles as $role) {
            $value = $role instanceof UserRole ? $role->value : $role;
            if ($roleValue === $value) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::SUPER_ADMIN, UserRole::ADMIN);
    }

    public function canManageRegistrationToken(): bool
    {
        return $this->hasRole(UserRole::SUPER_ADMIN) || (bool) $this->can_manage_registration_token;
    }
}
