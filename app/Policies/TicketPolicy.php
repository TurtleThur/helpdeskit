<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->canBeViewedBy($user);
    }

    public function chat(User $user, Ticket $ticket): bool
    {
        if (! $ticket->canBeViewedBy($user)) {
            return false;
        }

        // Admin hanya memantau percakapan.
        if ($user->isAdmin()) {
            return false;
        }

        if (in_array($ticket->status, ['closed', 'cancelled'], true)) {
            return false;
        }

        if ($user->isUser()) {
            return (int) $ticket->user_id === (int) $user->id && (bool) $ticket->assigned_technician_id;
        }

        return $user->isTechnician()
            && (int) $ticket->assigned_technician_id === (int) $user->technician?->id;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTechnician()
            && (int) $ticket->assigned_technician_id === (int) $user->technician?->id;
    }
}
