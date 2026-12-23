<?php

namespace App\Models;

use App\Services\TechnicianCodeGenerator;
use App\Services\TechnicianEligibilityService;
use App\Support\AssignmentStatus;
use App\Support\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Technician extends Model
{
    protected $fillable = [
        'user_id', 'employee_code', 'specialization', 'max_active_tickets',
        'availability', 'last_assigned_at', 'total_completed',
    ];

    protected $casts = [
        'last_assigned_at' => 'datetime',
        'max_active_tickets' => 'integer',
        'total_completed' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Technician $technician) {
            $technician->employee_code ??= app(TechnicianCodeGenerator::class)->next();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'technician_categories')->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_technician_id');
    }

    public function activeTickets(): HasMany
    {
        return $this->tickets()->whereIn('status', TicketStatus::ACTIVE);
    }

    public function activeAssignments(): HasMany
    {
        return $this->assignments()->whereIn('status', [AssignmentStatus::PENDING, AssignmentStatus::ACCEPTED]);
    }

    public function presenceStatus(): string
    {
        return app(TechnicianEligibilityService::class)->status($this);
    }

    public function availabilityLabel(): string
    {
        return match ($this->presenceStatus()) {
            'ready' => 'Online',
            'busy' => 'Busy',
            'unscheduled' => 'Belum Terjadwal',
            default => 'Offline',
        };
    }

    public function skillNames(): string
    {
        return $this->categories->pluck('name')->implode(', ') ?: '-';
    }
}
