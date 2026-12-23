<?php

namespace App\Models;

use App\Support\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketStatusHistory extends Model
{
    protected $fillable = ['ticket_id', 'from_status', 'to_status', 'changed_by', 'note'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function fromLabel(): string
    {
        return $this->from_status ? TicketStatus::label($this->from_status) : '-';
    }

    public function toLabel(): string
    {
        return TicketStatus::label($this->to_status);
    }
}
