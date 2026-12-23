<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\HelpdeskNotification;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketMessage;
use App\Models\User;
use App\Support\AssignmentStatus;
use App\Support\Priority;
use App\Support\TicketStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TicketService
{
    public function __construct(
        private TicketAssignmentService $assignmentService,
        private NotificationService $notifications,
    ) {}

    public function create(User $user, array $data, string $source = 'web', array $files = []): Ticket
    {
        $ticket = DB::transaction(function () use ($user, $data, $source, $files) {
            $ticket = Ticket::create([
                'user_id' => $user->id,
                'category_id' => $data['category_id'],
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? Priority::MEDIUM,
                'priority_weight' => Priority::weight($data['priority'] ?? Priority::MEDIUM),
                'status' => TicketStatus::WAITING_ASSIGNMENT,
                'source' => $source,
                'last_status_change_at' => now(),
            ]);

            $ticket->statusHistories()->create([
                'from_status' => null,
                'to_status' => TicketStatus::WAITING_ASSIGNMENT,
                'changed_by' => $user->id,
                'note' => 'Tiket dibuat melalui '.($source === 'chatbot' ? 'chatbot' : 'form web').'.',
            ]);

            foreach ($files as $file) {
                $this->storeAttachment($ticket, $file, $user);
            }

            return $ticket;
        });

        $this->notifications->toAdmins(
            'ticket_created',
            'Tiket baru masuk',
            $user->name.' membuat tiket '.$ticket->ticket_number.': '.$ticket->subject,
            $ticket,
            route('admin.tickets.show', $ticket),
        );

        $this->notifications->send(
            $user,
            'ticket_created',
            'Tiket berhasil dibuat',
            'Tiket '.$ticket->ticket_number.' sedang dicarikan teknisi yang sesuai.',
            $ticket,
        );

        AuditLogger::log('ticket.created', 'Tiket '.$ticket->ticket_number.' dibuat.', $ticket, ['source' => $source]);

        // Penugasan diproses menurut urutan antrean agar tiket baru tidak menyalip
        // tiket lama yang masih menunggu.
        $this->assignmentService->retryQueuedTickets();
        if ($ticket->refresh()->status === TicketStatus::WAITING_ASSIGNMENT) {
            $this->assignmentService->queue($ticket);
        }

        Cache::forget('sidebar.waiting_tickets');

        return $ticket->refresh();
    }

    public function storeAttachment(Ticket|TicketMessage $model, UploadedFile $file, User $uploader): Attachment
    {
        // Disimpan di disk privat; diakses lewat route yang memeriksa hak akses tiket.
        $path = $file->store('uploads/tickets/'.($model instanceof Ticket ? $model->id : $model->ticket_id), 'local');

        return $model->attachments()->create([
            'uploaded_by' => $uploader->id,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ]);
    }

    public function changeStatus(Ticket $ticket, string $to, User $actor, ?string $note = null, ?string $cancelReason = null): Ticket
    {
        $from = $ticket->status;

        $previousTechnician = $ticket->technician?->user;

        DB::transaction(function () use ($ticket, $to, $actor, $note, $cancelReason, $from) {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->first();

            $attributes = [
                'status' => $to,
                'last_status_change_at' => now(),
            ];

            if ($to === TicketStatus::WAITING_USER_CONFIRMATION) {
                $attributes['user_confirmed_at'] = null;
            }
            if ($to === TicketStatus::RESOLVED) {
                $attributes['resolved_at'] = now();
                $attributes['user_confirmed_at'] = $locked->user_confirmed_at ?? now();
            }
            if ($to === TicketStatus::CLOSED) {
                $attributes['closed_at'] = now();
            }
            if ($to === TicketStatus::CANCELLED) {
                $attributes['cancelled_at'] = now();
                $attributes['cancel_reason'] = $cancelReason;
                $attributes['assigned_technician_id'] = null;
                $attributes['assignment_expires_at'] = null;
            }

            $locked->update($attributes);

            // Bebaskan penugasan aktif saat tiket selesai/ditutup/dibatalkan/dikembalikan ke antrean.
            if (in_array($to, [TicketStatus::RESOLVED, TicketStatus::CLOSED, TicketStatus::CANCELLED, TicketStatus::WAITING_ASSIGNMENT], true)) {
                $assignmentStatus = match ($to) {
                    TicketStatus::RESOLVED, TicketStatus::CLOSED => AssignmentStatus::COMPLETED,
                    TicketStatus::CANCELLED => AssignmentStatus::CANCELLED,
                    default => AssignmentStatus::CANCELLED,
                };

                TicketAssignment::query()
                    ->where('ticket_id', $locked->id)
                    ->whereIn('status', [AssignmentStatus::PENDING, AssignmentStatus::ACCEPTED])
                    ->update([
                        'status' => $assignmentStatus,
                        'active_ticket_id' => null,
                        'responded_at' => now(),
                        'reason' => $note ?? ($to === TicketStatus::CANCELLED ? $cancelReason : null),
                    ]);

                if ($to === TicketStatus::CANCELLED || $to === TicketStatus::WAITING_ASSIGNMENT) {
                    $locked->update(['assigned_technician_id' => null]);
                }

                if ($to === TicketStatus::RESOLVED) {
                    $locked->technician?->increment('total_completed');
                }
            }

            if ($actor->isTechnician() && ! $locked->first_response_at) {
                $locked->update(['first_response_at' => now()]);
            }

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor->id,
                'note' => $note ?? ('Status diubah menjadi '.TicketStatus::label($to).'.'),
            ]);
        });

        $ticket->refresh()->load(['user', 'technician.user', 'category']);

        $this->sendStatusNotifications($ticket, $from, $to, $actor, $previousTechnician);
        AuditLogger::log('ticket.status', 'Status tiket '.$ticket->ticket_number.' menjadi '.TicketStatus::label($to).'.', $ticket, [
            'from' => $from,
            'to' => $to,
        ]);

        // Kapasitas teknisi kembali terbuka: tarik tiket antrean berprioritas.
        if (in_array($to, [TicketStatus::RESOLVED, TicketStatus::CLOSED, TicketStatus::CANCELLED, TicketStatus::WAITING_ASSIGNMENT], true)) {
            $this->assignmentService->retryQueuedTickets();
        }

        return $ticket;
    }

    /**
     * Teknisi mengajukan tiket selesai. Status belum menjadi resolved karena
     * user harus mengonfirmasi sendiri bahwa masalahnya benar-benar teratasi.
     */
    public function submitForConfirmation(Ticket $ticket, User $actor, ?string $note = null): Ticket
    {
        return $this->changeStatus(
            $ticket,
            TicketStatus::WAITING_USER_CONFIRMATION,
            $actor,
            $note ?? 'Teknisi mengajukan penyelesaian. Menunggu konfirmasi pengguna.',
        );
    }

    /**
     * User mengonfirmasi masalah selesai. Setelah ini tiket berstatus resolved
     * dan akan ditutup otomatis 24 jam kemudian jika tidak dibuka ulang.
     */
    public function confirmResolution(Ticket $ticket, User $actor): Ticket
    {
        return $this->changeStatus(
            $ticket,
            TicketStatus::RESOLVED,
            $actor,
            'Pengguna mengonfirmasi bahwa masalah sudah selesai.',
        );
    }

    /**
     * User menyatakan masalah belum selesai. Tiket kembali ditangani teknisi
     * yang sama tanpa perlu membuat penugasan baru.
     */
    public function disputeResolution(Ticket $ticket, User $actor, string $note): Ticket
    {
        return $this->changeStatus(
            $ticket,
            TicketStatus::IN_PROGRESS,
            $actor,
            'Pengguna menyatakan masalah belum selesai: '.$note,
        );
    }

    /**
     * Menutup tiket resolved yang sudah melewati masa tenggang 24 jam.
     */
    public function autoCloseResolved(int $hours = 24, int $limit = 50): int
    {
        $closed = 0;

        Ticket::query()
            ->where('status', TicketStatus::RESOLVED)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', now()->subHours($hours))
            ->whereNull('closed_at')
            ->orderBy('resolved_at')
            ->limit($limit)
            ->get()
            ->each(function (Ticket $ticket) use (&$closed) {
                DB::transaction(function () use ($ticket) {
                    $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->first();
                    if (! $locked || $locked->status !== TicketStatus::RESOLVED) {
                        return;
                    }

                    $locked->update([
                        'status' => TicketStatus::CLOSED,
                        'closed_at' => now(),
                        'last_status_change_at' => now(),
                    ]);

                    $locked->statusHistories()->create([
                        'from_status' => TicketStatus::RESOLVED,
                        'to_status' => TicketStatus::CLOSED,
                        'changed_by' => null,
                        'note' => 'Tiket ditutup otomatis setelah 24 jam sejak konfirmasi pengguna.',
                    ]);
                });

                $ticket->refresh()->load(['user', 'technician.user']);

                $this->notifications->send(
                    $ticket->user,
                    'ticket_closed',
                    'Tiket ditutup otomatis',
                    'Tiket '.$ticket->ticket_number.' telah ditutup otomatis setelah 24 jam. Buka ulang jika masalah muncul kembali.',
                    $ticket,
                    route('user.tickets.show', $ticket),
                );

                if ($ticket->technician?->user) {
                    $this->notifications->send(
                        $ticket->technician->user,
                        'ticket_closed',
                        'Tiket ditutup otomatis',
                        'Tiket '.$ticket->ticket_number.' ditutup otomatis setelah 24 jam.',
                        $ticket,
                        route('technician.tickets.show', $ticket),
                    );
                }

                $this->notifications->toAdmins(
                    'ticket_closed',
                    'Tiket ditutup otomatis',
                    'Tiket '.$ticket->ticket_number.' ditutup otomatis setelah 24 jam.',
                    $ticket,
                    route('admin.tickets.show', $ticket),
                );

                AuditLogger::log('ticket.auto_closed', 'Tiket '.$ticket->ticket_number.' ditutup otomatis setelah 24 jam.', $ticket);

                $closed++;
            });

        return $closed;
    }

    private function sendStatusNotifications(Ticket $ticket, string $from, string $to, User $actor, ?User $previousTechnician = null): void
    {
        // Saat dibatalkan, teknisi sudah dilepas dari tiket; tetap beri tahu teknisi sebelumnya.
        $technicianUser = $ticket->technician?->user ?? $previousTechnician;
        $title = 'Perubahan status tiket';
        $message = 'Tiket '.$ticket->ticket_number.' berubah dari '.TicketStatus::label($from).' menjadi '.TicketStatus::label($to).'.';
        $type = match ($to) {
            TicketStatus::WAITING_USER_CONFIRMATION => 'ticket_awaiting_confirmation',
            TicketStatus::RESOLVED => 'ticket_resolved',
            TicketStatus::CLOSED => 'ticket_closed',
            default => 'ticket_status',
        };

        if ($to === TicketStatus::WAITING_USER_CONFIRMATION) {
            $title = 'Konfirmasi penyelesaian tiket';
            $message = 'Teknisi menyatakan tiket '.$ticket->ticket_number.' sudah selesai. Silakan konfirmasi apakah masalah Anda benar-benar sudah teratasi.';
        }

        if ($to === TicketStatus::RESOLVED) {
            $title = 'Tiket selesai';
            $message = 'Tiket '.$ticket->ticket_number.' telah dikonfirmasi selesai. Tiket akan ditutup otomatis dalam 24 jam jika tidak dibuka ulang.';
        }

        if ((int) $ticket->user_id !== (int) $actor->id) {
            $this->notifications->send($ticket->user, $type, $title, $message, $ticket, route('user.tickets.show', $ticket));
        }

        if ($technicianUser && (int) $technicianUser->id !== (int) $actor->id) {
            $this->notifications->send($technicianUser, $type, $title, $message, $ticket, route('technician.tickets.show', $ticket));
        }

        $this->notifications->toAdmins($type, $title, $message, $ticket, route('admin.tickets.show', $ticket));
    }

    public function cancel(Ticket $ticket, User $actor, string $reason): Ticket
    {
        return $this->changeStatus($ticket, TicketStatus::CANCELLED, $actor, 'Tiket dibatalkan: '.$reason, $reason);
    }

    public function reopen(Ticket $ticket, User $actor, ?string $note = null): Ticket
    {
        if (! in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true)) {
            return $ticket;
        }

        // Tiket yang sudah antre didahulukan sebelum slot diberikan ke tiket yang dibuka ulang.
        $this->assignmentService->retryQueuedTickets();

        $ticket = DB::transaction(function () use ($ticket, $actor, $note) {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->first();
            $from = $locked->status;
            $this->assignmentService->lockTechnicians();
            $previous = $locked->technician;
            // Teknisi lama dipakai hanya jika masih online, sesuai, dan belum penuh.
            $technicianId = $previous && $this->assignmentService->canTake($previous, $locked)
                ? $previous->id
                : null;

            $locked->update([
                'status' => $technicianId ? TicketStatus::IN_PROGRESS : TicketStatus::WAITING_ASSIGNMENT,
                'assigned_technician_id' => $technicianId,
                'resolved_at' => null,
                'user_confirmed_at' => null,
                'closed_at' => null,
                'reopened_count' => $locked->reopened_count + 1,
                'last_status_change_at' => now(),
            ]);

            if ($technicianId) {
                TicketAssignment::create([
                    'ticket_id' => $locked->id,
                    'technician_id' => $technicianId,
                    'assigned_by' => $actor->isAdmin() ? $actor->id : null,
                    'method' => 'reopen',
                    'status' => AssignmentStatus::ACCEPTED,
                    'sequence' => ((int) $locked->assignments()->max('sequence')) + 1,
                    'assigned_at' => now(),
                    'responded_at' => now(),
                    'active_ticket_id' => $locked->id,
                    'reason' => 'Tiket dibuka ulang.',
                ]);
            }

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $locked->status,
                'changed_by' => $actor->id,
                'note' => $note ?? 'Tiket dibuka ulang.',
            ]);

            return $locked;
        });

        $this->notifications->toAdmins(
            'ticket_status',
            'Tiket dibuka ulang',
            'Tiket '.$ticket->ticket_number.' dibuka ulang oleh '.$actor->name.'.',
            $ticket,
            route('admin.tickets.show', $ticket),
        );

        if ($ticket->technician) {
            $this->notifications->send(
                $ticket->technician->user,
                'ticket_status',
                'Tiket dibuka ulang',
                'Tiket '.$ticket->ticket_number.' dibuka ulang dan kembali menjadi tugas Anda.',
                $ticket,
                route('technician.tickets.show', $ticket),
            );
        }

        if (! $ticket->assigned_technician_id) {
            $this->assignmentService->retryQueuedTickets();
            if ($ticket->refresh()->status === TicketStatus::WAITING_ASSIGNMENT) {
                $this->assignmentService->queue($ticket);
            }
        }

        return $ticket->refresh();
    }

    /**
     * Pengguna mengirim ulang tiket yang sudah dibatalkan tanpa membuat nomor
     * tiket baru. Tiket kembali ke antrean penugasan.
     */
    public function resubmit(Ticket $ticket, User $actor, ?string $note = null): Ticket
    {
        if ($ticket->status !== TicketStatus::CANCELLED) {
            return $ticket;
        }

        $ticket = DB::transaction(function () use ($ticket, $actor, $note) {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->first();
            if (! $locked || $locked->status !== TicketStatus::CANCELLED) {
                return $locked ?? $ticket;
            }

            $from = $locked->status;

            $locked->update([
                'status' => TicketStatus::WAITING_ASSIGNMENT,
                'assigned_technician_id' => null,
                'assignment_expires_at' => null,
                'cancelled_at' => null,
                'cancel_reason' => null,
                'resolved_at' => null,
                'user_confirmed_at' => null,
                'closed_at' => null,
                'last_status_change_at' => now(),
            ]);

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => TicketStatus::WAITING_ASSIGNMENT,
                'changed_by' => $actor->id,
                'note' => $note ?? 'Pengguna mengirim ulang tiket yang dibatalkan.',
            ]);

            return $locked;
        });

        $this->notifications->toAdmins(
            'ticket_status',
            'Tiket dikirim ulang',
            'Tiket '.$ticket->ticket_number.' dikirim ulang oleh '.$actor->name.' dan kembali masuk antrean penugasan.',
            $ticket,
            route('admin.tickets.show', $ticket),
        );

        AuditLogger::log('ticket.resubmitted', 'Tiket '.$ticket->ticket_number.' dikirim ulang oleh pengguna.', $ticket);

        $this->assignmentService->retryQueuedTickets();
        if ($ticket->refresh()->status === TicketStatus::WAITING_ASSIGNMENT) {
            $this->assignmentService->queue($ticket, 'Tiket dikirim ulang dan menunggu teknisi yang sesuai.');
        }

        Cache::forget('sidebar.waiting_tickets');

        return $ticket->refresh();
    }

    public function cleanupAttachments(Ticket|TicketMessage $model): void
    {
        foreach ($model->attachments as $attachment) {
            $path = $attachment->path;
            $attachment->delete();

            // Berkas baru dihapus setelah transaksi sukses, dan hanya jika tidak dipakai lampiran lain.
            DB::afterCommit(function () use ($path) {
                if (Attachment::where('path', $path)->exists()) {
                    return;
                }
                foreach (['local', 'uploads', 'public'] as $disk) { // termasuk lokasi lama
                    Storage::disk($disk)->delete($path);
                }
            });
        }
    }

    /** Pelapor atau teknisi menghapus pesan miliknya beserta berkasnya. */
    public function deleteMessage(Ticket $ticket, TicketMessage $message): void
    {
        DB::transaction(function () use ($message) {
            $this->cleanupAttachments($message);
            $message->update(['body' => null]);
            $message->delete();

            // Cuplikan isi pesan di notifikasi ikut dihapus.
            HelpdeskNotification::where('type', 'chat_message')
                ->where('ticket_id', $message->ticket_id)
                ->get()
                ->where('data.message_id', $message->id)
                ->each->update(['message' => 'Pesan telah dihapus.']);
        });

        AuditLogger::log('chat.message_deleted', 'Menghapus pesan chat pada tiket '.$ticket->ticket_number.'.', $ticket, ['message_id' => $message->id]);
    }
}
