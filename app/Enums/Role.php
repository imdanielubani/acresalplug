<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::User => 'User',
        };
    }

    // Super Admin is CRUD. Admin and User are CRU (no delete).
    public function canDelete(): bool
    {
        return $this === self::SuperAdmin;
    }
}