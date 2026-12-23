<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\AssignmentStatus;
use App\Support\TicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private TicketService $ticketService,
    ) {}

    public function index(Request $request): View
    {
        $technician = $request->user()->technician;
        abort_unless($technician, 403);

        $search = $request->string('q')->toString();
        $technicianId = $technician->id;

        $query = Ticket::with(['user', 'category'])
            ->where(function ($q) use ($technicianId) {
                $q->where('assigned_technician_id', $technicianId)
                    ->orWhereHas('assignments', fn ($a) => $a->where('technician_id', $technicianId)->where('status', AssignmentStatus::ACCEPTED));
            })
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('ticket_number', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->query('tab') === 'active', fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE));

        $tickets = $query->latest()->paginate(12)->withQueryString();

        return view('technician.tickets.index', [
            'tickets' => $tickets,
            'search' => $search,
            'statuses' => TicketStatus::options(),
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'user', 'category', 'technician.user', 'rating',
            'assignments' => fn ($q) => $q->with(['technician.user', 'assigner'])->orderByDesc('sequence'),
            'statusHistories.changer', 'attachments', 'messages.sender', 'messages.attachments',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'canManage' => false,
            'statuses' => TicketStatus::options(),
        ]);
    }

    public function cancel(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        if (! in_array($ticket->status, TicketStatus::TECHNICIAN_WORKABLE, true)) {
            return back()->with('error', 'Tiket dengan status ini tidak dapat dibatalkan.');
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->ticketService->cancel($ticket, $request->user(), $data['reason']);

        return redirect()->route('technician.tickets.index')
            ->with('success', 'Tiket dibatalkan. Pelapor dapat mengirim ulang tiket yang sama.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::in([TicketStatus::IN_PROGRESS, TicketStatus::WAITING_USER, TicketStatus::RESOLVED])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! in_array($ticket->status, TicketStatus::TECHNICIAN_WORKABLE, true)) {
            return back()->with('error', 'Status tiket belum dapat diubah. Pastikan penugasan sudah diterima.');
        }

        if ($data['status'] === TicketStatus::RESOLVED) {
            $this->ticketService->submitForConfirmation($ticket, $request->user(), $data['note'] ?? 'Teknisi mengajukan penyelesaian.');

            return back()->with('success', 'Pengajuan selesai dikirim. Menunggu konfirmasi pengguna.');
        }

        $this->ticketService->changeStatus($ticket, $data['status'], $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Status tiket diperbarui.');
    }

    public function resolve(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        if (! in_array($ticket->status, TicketStatus::TECHNICIAN_WORKABLE, true)) {
            return back()->with('error', 'Status tiket belum dapat diubah. Pastikan penugasan sudah diterima.');
        }

        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);

        $this->ticketService->submitForConfirmation($ticket, $request->user(), $data['note']);

        return back()->with('success', 'Pengajuan selesai dikirim. Pengguna telah diminta mengonfirmasi.');
    }
}
