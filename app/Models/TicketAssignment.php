<?php

namespace App\Models;

use App\Support\AssignmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAssignment extends Model
{
    protected $fillable = [
        'ticket_id', 'technician_id', 'assigned_by', 'method', 'status',
        'reason', 'sequence', 'assigned_at', 'responded_at', 'expires_at', 'active_ticket_id',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'responded_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function statusLabel(): string
    {
        return AssignmentStatus::label($this->status);
    }

    public function isPending(): bool
    {
        return $this->status === AssignmentStatus::PENDING;
    }
}
