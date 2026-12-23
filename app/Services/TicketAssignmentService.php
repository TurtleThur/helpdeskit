<?php

namespace App\Services;

use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Support\AssignmentStatus;
use App\Support\TicketStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TicketAssignmentService
{
    public function __construct(
        private TechnicianEligibilityService $eligibility,
        private NotificationService $notifications,
        private AuditLogger $audit,
    ) {}

    /**
     * Kandidat: online (akun aktif, dalam jam kerja, belum penuh) dan spesialisasinya
     * sesuai kategori tiket. Diurutkan dari penugasan kumulatif paling sedikit,
     * yang jumlahnya sama diacak.
     *
     * @return Collection<int, Technician>
     */
    public function candidates(Ticket $ticket, array $excludeTechnicianIds = []): Collection
    {
        $technicians = Technician::query()
            ->with(['user', 'categories', 'schedules', 'exceptions'])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $ticket->category_id))
            ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)])
            // Membuka ulang tiket lama bukan penugasan baru.
            ->withCount(['assignments as total_assignments_count' => fn ($q) => $q->where('method', '!=', 'reopen')])
            ->get()
            ->reject(fn (Technician $tech) => in_array($tech->id, $excludeTechnicianIds, true))
            ->filter(fn (Technician $tech) => $this->eligibility->status($tech) === 'ready')
            ->shuffle()
            ->sortBy(fn (Technician $tech) => (int) $tech->total_assignments_count)
            ->values();

        return new Collection($technicians->all());
    }

    /**
     * Mengunci baris teknisi sampai transaksi selesai, sehingga dua tiket yang
     * diproses bersamaan tidak bisa mengisi slot kapasitas yang sama.
     * Sengaja tanpa subquery: di MySQL, subquery membuka snapshot baca sebelum
     * lock didapat sehingga beban teknisi terbaca usang.
     */
    public function lockTechnicians(): void
    {
        Technician::query()->orderBy('id')->lockForUpdate()->get(['id']);
    }

    /**
     * Apakah teknisi boleh memegang tiket ini. $ignoreSchedule hanya melewati
     * pemeriksaan jam kerja; spesialisasi, akun aktif, dan kapasitas tetap wajib.
     */
    public function canTake(Technician $technician, Ticket $ticket, bool $ignoreSchedule = false): bool
    {
        $technician->loadMissing(['user', 'categories', 'schedules', 'exceptions']);

        if (! $technician->user?->is_active || ! $technician->categories->contains('id', $ticket->category_id)) {
            return false;
        }

        if ($technician->activeTickets()->whereKeyNot($ticket->getKey())->count() >= $this->eligibility->capacity($technician)) {
            return false;
        }

        return $ignoreSchedule || $this->eligibility->onDuty($technician);
    }

    /**
     * Memberikan tiket kepada tepat satu teknisi menggunakan transaksi + row lock.
     * Return null jika tidak ada kandidat / tiket sudah memiliki penugasan aktif.
     */
    public function assign(
        Ticket $ticket,
        ?int $assignedByUserId = null,
        string $method = 'auto',
        array $excludeTechnicianIds = [],
        ?Technician $manualTechnician = null,
        bool $force = false,
    ): ?TicketAssignment {
        $assignment = DB::transaction(function () use ($ticket, $assignedByUserId, $method, $excludeTechnicianIds, $manualTechnician, $force) {
            /** @var Ticket|null $lockedTicket */
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->first();
            if (! $lockedTicket || $lockedTicket->status !== TicketStatus::WAITING_ASSIGNMENT) {
                return null;
            }

            $this->lockTechnicians();

            if ($lockedTicket->activeAssignment()->exists()) {
                return null;
            }

            if ($manualTechnician) {
                $selected = Technician::find($manualTechnician->id);
                if (! $selected || ! $this->canTake($selected, $lockedTicket, $force)) {
                    return null;
                }
            } else {
                $selected = $this->candidates($lockedTicket, $excludeTechnicianIds)->first();
            }

            if (! $selected) {
                return null;
            }

            $sequence = ((int) $lockedTicket->assignments()->max('sequence')) + 1;

            $assignment = TicketAssignment::create([
                'ticket_id' => $lockedTicket->id,
                'technician_id' => $selected->id,
                'assigned_by' => $assignedByUserId,
                'method' => $method,
                'status' => AssignmentStatus::ACCEPTED,
                'sequence' => $sequence,
                'assigned_at' => now(),
                'responded_at' => now(),
                'active_ticket_id' => $lockedTicket->id,
            ]);

            $lockedTicket->update([
                'status' => TicketStatus::ASSIGNED,
                'assigned_technician_id' => $selected->id,
                'assignment_expires_at' => null,
                'last_status_change_at' => now(),
            ]);

            $selected->update(['last_assigned_at' => now()]);

            $lockedTicket->statusHistories()->create([
                'from_status' => TicketStatus::WAITING_ASSIGNMENT,
                'to_status' => TicketStatus::ASSIGNED,
                'changed_by' => $assignedByUserId,
                'note' => 'Penugasan #'.$sequence.' kepada '.$selected->user->name.' ('.$method.').',
            ]);

            return $assignment;
        }, 5);

        if (! $assignment) {
            return null;
        }

        $assignment->load(['ticket.user', 'ticket.category', 'technician.user']);
        $ticket->refresh();
        $technicianUser = $assignment->technician->user;

        $this->notifications->send(
            $technicianUser,
            'ticket_assigned',
            'Tiket baru untuk Anda',
            'Tiket '.$ticket->ticket_number.' ('.$ticket->category->name.') ditugaskan kepada Anda.',
            $ticket,
            route('technician.tickets.show', $ticket),
            ['assignment_id' => $assignment->id],
        );

        if ($ticket->user_id !== $technicianUser->id) {
            $this->notifications->send(
                $ticket->user,
                'ticket_status',
                'Teknisi ditemukan',
                'Tiket '.$ticket->ticket_number.' akan ditangani oleh '.$technicianUser->name.'.',
                $ticket,
            );
        }

        AuditLogger::log('ticket.assigned', 'Tiket '.$ticket->ticket_number.' ditugaskan kepada '.$technicianUser->name.'.', $ticket, [
            'technician_id' => $assignment->technician_id,
            'method' => $assignment->method,
            'assignment_id' => $assignment->id,
        ]);

        return $assignment;
    }

    /**
     * Penugasan manual oleh admin. Pembatalan penugasan lama dan penunjukan baru
     * berada dalam satu transaksi: jika teknisi pilihan tidak memenuhi syarat,
     * penugasan lama tetap utuh.
     */
    public function manualReassign(Ticket $ticket, Technician $technician, User $admin, bool $force = false): ?TicketAssignment
    {
        try {
            return DB::transaction(function () use ($ticket, $technician, $admin, $force) {
                $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->first();
                if (! $locked || ! $locked->isActive()) {
                    return null;
                }

                $this->lockTechnicians();

                TicketAssignment::query()
                    ->where('ticket_id', $locked->id)
                    ->whereIn('status', [AssignmentStatus::PENDING, AssignmentStatus::ACCEPTED])
                    ->update([
                        'status' => AssignmentStatus::CANCELLED,
                        'active_ticket_id' => null,
                        'responded_at' => now(),
                        'reason' => 'Dialihkan oleh admin ke teknisi lain.',
                    ]);

                $locked->statusHistories()->create([
                    'from_status' => $locked->status,
                    'to_status' => TicketStatus::WAITING_ASSIGNMENT,
                    'changed_by' => $admin->id,
                    'note' => 'Penugasan sebelumnya dibatalkan untuk penugasan manual.',
                ]);

                $locked->update(['status' => TicketStatus::WAITING_ASSIGNMENT, 'assigned_technician_id' => null]);

                return $this->assign($locked, $admin->id, 'manual', [], $technician, $force)
                    ?? throw new \DomainException('Teknisi tidak memenuhi syarat.');
            });
        } catch (\DomainException) {
            return null;
        } finally {
            $ticket->refresh();
        }
    }

    /**
     * Antrekan tiket dan beri tahu admin bila tidak ada teknisi yang memenuhi syarat.
     */
    public function queue(Ticket $ticket, ?string $reason = null): void
    {
        if (! $ticket->activeAssignment()->exists()) {
            $ticket->update([
                'status' => TicketStatus::WAITING_ASSIGNMENT,
                'assigned_technician_id' => null,
                'assignment_expires_at' => null,
            ]);
        }

        $this->notifications->toAdmins(
            'ticket_waiting',
            'Tiket belum mendapat teknisi',
            'Tiket '.$ticket->ticket_number.' menunggu penugasan. '.($reason ?? 'Tidak ada teknisi online yang sesuai jadwal, spesialisasi, dan kapasitas.'),
            $ticket,
            route('admin.tickets.show', $ticket),
        );
    }

    /**
     * Mencoba menugaskan seluruh tiket antrean menurut prioritas efektif. Tiket
     * tanpa teknisi yang sesuai dilewati dan tetap menunggu.
     * Dipanggil saat kapasitas terbuka, oleh scheduler, dan oleh polling halaman.
     */
    public function retryQueuedTickets(): int
    {
        return Ticket::orderedQueue()->filter(fn (Ticket $ticket) => $this->assign($ticket) !== null)->count();
    }
}
