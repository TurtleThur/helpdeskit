<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpdeskNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = ['user_id', 'ticket_id', 'type', 'title', 'message', 'url', 'data', 'is_read', 'read_at'];

    protected $casts = ['data' => 'array', 'is_read' => 'boolean', 'read_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function icon(): string
    {
        return match ($this->type) {
            'ticket_created' => 'bi-ticket-perforated',
            'ticket_assigned', 'ticket_accepted' => 'bi-person-check',
            'ticket_rejected', 'ticket_expired', 'ticket_waiting' => 'bi-exclamation-triangle',
            'chat_message' => 'bi-chat-dots',
            'ticket_status' => 'bi-arrow-repeat',
            'ticket_awaiting_confirmation' => 'bi-patch-question',
            'ticket_resolved' => 'bi-check-circle',
            'ticket_closed' => 'bi-archive',
            default => 'bi-bell',
        };
    }
}
