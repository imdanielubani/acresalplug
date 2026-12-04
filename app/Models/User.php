<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, TracksUsers;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isUser(): bool
    {
        return $this->role === Role::User;
    }

    public function applications(): HasMany
    {
        return $this->hasMany(EiaApplication::class, 'user_id');
    }
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class, 'user_id');
    }
    public function hasCompleteProfile(): bool
    {
        if (! $this->isUser()) {
            return true;
        }

        return (bool) $this->profile?->isComplete();
    }
}