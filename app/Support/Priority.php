<?php

namespace App\Support;

class Priority
{
    public const LOW = 'low';

    public const MEDIUM = 'medium';

    public const HIGH = 'high';

    public const URGENT = 'urgent';

    public const LABELS = [
        self::LOW => 'Rendah',
        self::MEDIUM => 'Sedang',
        self::HIGH => 'Tinggi',
        self::URGENT => 'Mendesak',
    ];

    public const WEIGHTS = [
        self::LOW => 1,
        self::MEDIUM => 2,
        self::HIGH => 3,
        self::URGENT => 4,
    ];

    public const BADGES = [
        self::LOW => 'secondary',
        self::MEDIUM => 'info',
        self::HIGH => 'warning',
        self::URGENT => 'danger',
    ];

    public static function weight(string $priority): int
    {
        return self::WEIGHTS[$priority] ?? 2;
    }

    public static function label(?string $priority): string
    {
        return self::LABELS[$priority] ?? ucfirst((string) $priority);
    }
}
