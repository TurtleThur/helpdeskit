<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleException extends Model
{
    protected $fillable = [
        'technician_id', 'all_technicians', 'type', 'start_date', 'end_date',
        'start_time', 'end_time', 'reason', 'created_by',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'all_technicians' => 'boolean'];

    public const TYPES = [
        'holiday' => 'Hari Libur',
        'leave' => 'Cuti',
        'sick' => 'Sakit',
        'break' => 'Istirahat Tambahan',
    ];

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetName(): string
    {
        return $this->all_technicians ? 'Semua Teknisi' : (string) $this->technician?->user?->name;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
