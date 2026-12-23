<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkSchedule extends Model
{
    protected $fillable = [
        'technician_id', 'day_of_week', 'shift', 'start_time', 'end_time',
        'break_start', 'break_end', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'day_of_week' => 'integer'];

    public const DAYS = [
        0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
        4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
    ];

    /** Untuk Shift 1-3, jam selalu mengikuti konfigurasi shift, bukan kolom per baris. */
    private function shiftTime(string $key, mixed $stored): ?string
    {
        $definition = config('helpdesk.shifts.'.($this->attributes['shift'] ?? ''));

        return $definition ? $definition[$key] : $stored;
    }

    protected function startTime(): Attribute
    {
        return Attribute::get(fn ($value) => $this->shiftTime('start', $value));
    }

    protected function endTime(): Attribute
    {
        return Attribute::get(fn ($value) => $this->shiftTime('end', $value));
    }

    protected function breakStart(): Attribute
    {
        return Attribute::get(fn ($value) => $this->shiftTime('break_start', $value));
    }

    protected function breakEnd(): Attribute
    {
        return Attribute::get(fn ($value) => $this->shiftTime('break_end', $value));
    }

    public function shiftLabel(): string
    {
        return config('helpdesk.shifts.'.$this->shift.'.label') ?? ucfirst($this->shift);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function dayLabel(): string
    {
        return self::DAYS[$this->day_of_week] ?? '-';
    }
}
