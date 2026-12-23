<?php

namespace App\Support;

class TicketStatus
{
    public const WAITING_ASSIGNMENT = 'waiting_assignment';

    public const WAITING_CONFIRMATION = 'waiting_confirmation';

    public const ASSIGNED = 'assigned';

    public const IN_PROGRESS = 'in_progress';

    public const WAITING_USER = 'waiting_user';

    public const WAITING_USER_CONFIRMATION = 'waiting_user_confirmation';

    public const RESOLVED = 'resolved';

    public const CLOSED = 'closed';

    public const CANCELLED = 'cancelled';

    public const LABELS = [
        self::WAITING_ASSIGNMENT => 'Menunggu Penugasan',
        self::WAITING_CONFIRMATION => 'Menunggu Konfirmasi Teknisi',
        self::ASSIGNED => 'Ditugaskan',
        self::IN_PROGRESS => 'Sedang Diproses',
        self::WAITING_USER => 'Menunggu Respons User',
        self::WAITING_USER_CONFIRMATION => 'Menunggu Konfirmasi User',
        self::RESOLVED => 'Selesai',
        self::CLOSED => 'Ditutup',
        self::CANCELLED => 'Dibatalkan',
    ];

    public const BADGES = [
        self::WAITING_ASSIGNMENT => 'warning',
        self::WAITING_CONFIRMATION => 'info',
        self::ASSIGNED => 'primary',
        self::IN_PROGRESS => 'indigo',
        self::WAITING_USER => 'purple',
        self::WAITING_USER_CONFIRMATION => 'warning',
        self::RESOLVED => 'success',
        self::CLOSED => 'secondary',
        self::CANCELLED => 'danger',
    ];

    /** Status tiket yang masih memakai kapasitas teknisi. */
    public const ACTIVE = [
        self::WAITING_CONFIRMATION,
        self::ASSIGNED,
        self::IN_PROGRESS,
        self::WAITING_USER,
        self::WAITING_USER_CONFIRMATION,
    ];

    /** Status yang boleh ditangani teknisi secara operasional. */
    public const TECHNICIAN_WORKABLE = [
        self::ASSIGNED,
        self::IN_PROGRESS,
        self::WAITING_USER,
    ];

    public static function label(?string $status): string
    {
        return self::LABELS[$status] ?? ucfirst((string) $status);
    }

    public static function badge(?string $status): string
    {
        return self::BADGES[$status] ?? 'secondary';
    }

    public static function options(): array
    {
        return self::LABELS;
    }
}
