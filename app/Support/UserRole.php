<?php

namespace App\Support;

class UserRole
{
    public const ADMIN = 'admin';

    public const TECHNICIAN = 'technician';

    public const USER = 'user';

    public const LABELS = [
        self::ADMIN => 'Administrator',
        self::TECHNICIAN => 'Teknisi',
        self::USER => 'Pengguna',
    ];

    public const BADGES = [
        self::ADMIN => 'danger',
        self::TECHNICIAN => 'primary',
        self::USER => 'info',
    ];

    public static function label(?string $role): string
    {
        return self::LABELS[$role] ?? ucfirst((string) $role);
    }
}
