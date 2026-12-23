<?php

namespace App\Models;

use App\Support\AssignmentStatus;
use App\Support\Priority;
use App\Support\TicketStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number', 'user_id', 'category_id', 'assigned_technician_id', 'subject',
        'description', 'priority', 'priority_weight', 'status', 'source',
        'assignment_expires_at', 'first_response_at', 'resolved_at', 'user_confirmed_at', 'closed_at',
        'cancelled_at', 'cancel_reason', 'reopened_count', 'last_status_change_at',
    ];

    protected $casts = [
        'assignment_expires_at' => 'datetime',
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
        'user_confirmed_at' => 'datetime',
        'closed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'last_status_change_at' => 'datetime',
        'reopened_count' => 'integer',
        'priority_weight' => 'integer',
        'queued_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket) {
            $ticket->ticket_number ??= 'TMP-'.Str::uuid();
        });

        // Setiap kali tiket (kembali) masuk antrean, waktu antre dihitung dari awal.
        static::saving(function (Ticket $ticket) {
            if ($ticket->status === TicketStatus::WAITING_ASSIGNMENT && (! $ticket->exists || $ticket->isDirty('status'))) {
                $ticket->queued_at = now();
            }
        });

        static::created(function (Ticket $ticket) {
            if (str_starts_with((string) $ticket->ticket_number, 'TMP-')) {
                $ticket->forceFill([
                    'ticket_number' => 'HD-'.now()->format('Ymd').'-'.str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'assigned_technician_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->whereIn('status', [AssignmentStatus::PENDING, AssignmentStatus::ACCEPTED]);
    }

    public function latestAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->latestOfMany();
    }

    /**
     * Teknisi yang benar-benar menangani tiket: penanggung jawab saat ini,
     * yang menyelesaikannya, serta yang pernah membalas chat atau mengubah status.
     */
    public function handlingTechnicians(): Collection
    {
        $userIds = $this->messages()->withTrashed()->pluck('sender_id')
            ->merge($this->statusHistories()->pluck('changed_by'))
            ->filter()->unique();

        return Technician::query()
            ->with(['user', 'categories'])
            ->where(fn ($q) => $q
                ->whereIn('user_id', $userIds)
                ->orWhereKey($this->assigned_technician_id ?? 0)
                ->orWhereHas('assignments', fn ($a) => $a->where('ticket_id', $this->id)->where('status', AssignmentStatus::COMPLETED)))
            ->get();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->latest();
    }

    public function rating(): HasOne
    {
        return $this->hasOne(TicketRating::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function statusLabel(): string
    {
        return TicketStatus::label($this->status);
    }

    public function statusBadge(): string
    {
        return TicketStatus::badge($this->status);
    }

    public function priorityLabel(): string
    {
        return Priority::label($this->priority);
    }

    public function priorityBadge(): string
    {
        return Priority::BADGES[$this->priority] ?? 'secondary';
    }

    public function detailUrl(?User $user = null): string
    {
        $user ??= auth()->user();
        $name = match (true) {
            $user?->isAdmin() => 'admin.tickets.show',
            $user?->isTechnician() => 'technician.tickets.show',
            default => 'user.tickets.show',
        };

        return route($name, $this);
    }

    public function isActive(): bool
    {
        return in_array($this->status, TicketStatus::ACTIVE, true);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true);
    }

    public function isAwaitingUserConfirmation(): bool
    {
        return $this->status === TicketStatus::WAITING_USER_CONFIRMATION;
    }

    public function canBeViewedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isUser()) {
            return (int) $this->user_id === (int) $user->id;
        }

        $technician = $user->technician;
        if (! $technician) {
            return false;
        }

        return (int) $this->assigned_technician_id === (int) $technician->id
            || $this->assignments()->where('technician_id', $technician->id)->where('status', AssignmentStatus::ACCEPTED)->exists();
    }

    /**
     * Prioritas efektif = prioritas asli + aging. Kolom priority / priority_weight
     * tidak pernah diubah oleh aging.
     */
    public function effectiveWeight(?CarbonInterface $at = null): int
    {
        $interval = (int) config('helpdesk.aging.interval_minutes') * 60;
        $base = (int) ($this->priority_weight ?: Priority::weight($this->priority));
        if ($interval <= 0 || $this->status !== TicketStatus::WAITING_ASSIGNMENT) {
            return $base;
        }

        $waited = max(0, ($at ?? now())->getTimestamp() - $this->queuedSince()->getTimestamp());
        $boost = min(intdiv($waited, $interval), (int) config('helpdesk.aging.max_boost'));

        return min($base + $boost, Priority::weight(Priority::URGENT));
    }

    public function effectivePriorityLabel(): string
    {
        return Priority::label(array_search($this->effectiveWeight(), Priority::WEIGHTS, true) ?: $this->priority);
    }

    public function queuedSince(): CarbonInterface
    {
        return $this->queued_at ?? $this->created_at ?? now();
    }

    /**
     * Antrean penugasan seperti priority scheduling CPU: prioritas efektif
     * tertinggi dulu, jika sama FIFO menurut waktu masuk antrean.
     *
     * @return Collection<int, Ticket>
     */
    public static function orderedQueue(): Collection
    {
        $now = now();

        return static::query()
            ->where('status', TicketStatus::WAITING_ASSIGNMENT)
            ->get()
            ->sortBy([
                fn (Ticket $a, Ticket $b) => $b->effectiveWeight($now) <=> $a->effectiveWeight($now),
                fn (Ticket $a, Ticket $b) => $a->queuedSince()->getTimestamp() <=> $b->queuedSince()->getTimestamp(),
                fn (Ticket $a, Ticket $b) => $a->id <=> $b->id,
            ])
            ->values();
    }

    public function queuePosition(): ?int
    {
        if ($this->status !== TicketStatus::WAITING_ASSIGNMENT) {
            return null;
        }

        return static::orderedQueue()->pluck('id')->search($this->id) + 1;
    }

    public function queueTotal(): int
    {
        return static::query()->where('status', TicketStatus::WAITING_ASSIGNMENT)->count();
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isUser()) {
            return $query->where('user_id', $user->id);
        }

        $technicianId = $user->technician?->id;

        return $query->where(function ($q) use ($technicianId) {
            $q->where('assigned_technician_id', $technicianId)
                ->orWhereHas('assignments', fn ($a) => $a->where('technician_id', $technicianId)->where('status', AssignmentStatus::ACCEPTED));
        });
    }

    public function unreadMessagesFor(User $user): int
    {
        return $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->count();
    }
}
