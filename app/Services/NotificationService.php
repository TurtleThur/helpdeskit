<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Models\HelpdeskNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Support\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function send(
        User $user,
        string $type,
        string $title,
        string $message,
        ?Ticket $ticket = null,
        ?string $url = null,
        array $data = [],
    ): HelpdeskNotification {
        $notification = HelpdeskNotification::create([
            'user_id' => $user->id,
            'ticket_id' => $ticket?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'url' => $url ?? ($ticket ? route('tickets.show', $ticket) : null),
            'data' => $data ?: null,
        ]);

        try {
            broadcast(new NotificationCreated($notification));
        } catch (\Throwable $e) {
            // WebSocket mungkin belum berjalan; notifikasi tetap tersimpan dan bisa diambil lewat polling.
            Log::debug('Broadcast notifikasi gagal: '.$e->getMessage());
        }

        return $notification;
    }

    public function toAdmins(string $type, string $title, string $message, ?Ticket $ticket = null, ?string $url = null, array $data = []): void
    {
        $this->sendMany(User::where('role', UserRole::ADMIN)->where('is_active', true)->get(), $type, $title, $message, $ticket, $url, $data);
    }

    public function sendMany(Collection $users, string $type, string $title, string $message, ?Ticket $ticket = null, ?string $url = null, array $data = []): void
    {
        foreach ($users as $user) {
            $this->send($user, $type, $title, $message, $ticket, $url, $data);
        }
    }
}
