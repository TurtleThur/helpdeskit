<?php

namespace App\Support;

class AssignmentStatus
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const REJECTED = 'rejected';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const LABELS = [
        self::PENDING => 'Menunggu Konfirmasi',
        self::ACCEPTED => 'Diterima',
        self::REJECTED => 'Ditolak',
        self::EXPIRED => 'Kedaluwarsa',
        self::CANCELLED => 'Dibatalkan',
        self::COMPLETED => 'Selesai',
    ];

    public const BADGES = [
        self::PENDING => 'warning',
        self::ACCEPTED => 'success',
        self::REJECTED => 'danger',
        self::EXPIRED => 'secondary',
        self::CANCELLED => 'secondary',
        self::COMPLETED => 'primary',
    ];

    public static function label(?string $status): string
    {
        return self::LABELS[$status] ?? ucfirst((string) $status);
    }
}
