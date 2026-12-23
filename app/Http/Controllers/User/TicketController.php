<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketRating;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\TicketService;
use App\Support\Priority;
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
        private NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();

        $tickets = $request->user()->tickets()
            ->with(['category', 'technician.user', 'rating'])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('ticket_number', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('user.tickets.index', [
            'tickets' => $tickets,
            'search' => $search,
            'statuses' => TicketStatus::options(),
        ]);
    }

    public function create(): View
    {
        return view('user.tickets.create', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'priorities' => Priority::LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxKb = (int) config('helpdesk.attachment.max_kb', 5120);
        $mimes = (string) config('helpdesk.attachment.mimes');

        $data = $request->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
            'priority' => ['required', Rule::in(array_keys(Priority::LABELS))],
            'files' => ['nullable', 'array', 'max:3'],
            'files.*' => ['file', 'max:'.$maxKb, 'mimes:'.$mimes],
        ]);

        $ticket = $this->ticketService->create($request->user(), $data, 'web', $request->file('files', []));

        return redirect()->route('user.tickets.show', $ticket)
            ->with('success', 'Tiket '.$ticket->ticket_number.' berhasil dibuat. Sistem sedang mencari teknisi yang sesuai.');
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'user', 'category', 'technician.user', 'rating',
            'assignments' => fn ($q) => $q->with(['technician.user'])->orderByDesc('sequence'),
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
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if (in_array($ticket->status, TicketStatus::ACTIVE, true) || $ticket->status === TicketStatus::WAITING_ASSIGNMENT) {
            $request->validate(['reason' => ['required', 'string', 'max:1000']]);
            $this->ticketService->cancel($ticket, $request->user(), $request->input('reason'));

            return back()->with('success', 'Tiket dibatalkan.');
        }

        return back()->with('error', 'Tiket dengan status ini tidak dapat dibatalkan.');
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if (! in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true)) {
            return back()->with('error', 'Hanya tiket selesai/ditutup yang dapat dibuka ulang.');
        }

        $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->ticketService->reopen($ticket, $request->user(), $request->input('note'));

        return back()->with('success', 'Tiket berhasil dibuka ulang.');
    }

    public function resubmit(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if ($ticket->status !== TicketStatus::CANCELLED) {
            return back()->with('error', 'Hanya tiket yang dibatalkan yang dapat dikirim ulang.');
        }

        $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $this->ticketService->resubmit($ticket, $request->user(), $request->input('note'));

        return back()->with('success', 'Tiket '.$ticket->ticket_number.' dikirim ulang dan kembali masuk antrean penugasan.');
    }

    public function confirmResolved(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if ($ticket->status !== TicketStatus::WAITING_USER_CONFIRMATION) {
            return back()->with('error', 'Tiket ini tidak sedang menunggu konfirmasi penyelesaian.');
        }

        $this->ticketService->confirmResolution($ticket, $request->user());

        return back()->with('success', 'Terima kasih. Tiket ditandai selesai dan akan ditutup otomatis dalam 24 jam.');
    }

    public function disputeResolved(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if ($ticket->status !== TicketStatus::WAITING_USER_CONFIRMATION) {
            return back()->with('error', 'Tiket ini tidak sedang menunggu konfirmasi penyelesaian.');
        }

        $data = $request->validate([
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->ticketService->disputeResolution($ticket, $request->user(), $data['note']);

        return back()->with('success', 'Tiket dikembalikan ke teknisi. Mohon jelaskan kendala melalui chat.');
    }

    public function rate(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        if (! in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true)) {
            return back()->with('error', 'Rating hanya dapat diberikan setelah tiket selesai.');
        }

        if ($ticket->rating) {
            return back()->with('error', 'Tiket ini sudah memiliki rating.');
        }

        if (! $ticket->assigned_technician_id) {
            return back()->with('error', 'Tiket tidak memiliki teknisi yang dapat dinilai.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ]);

        TicketRating::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'technician_id' => $ticket->assigned_technician_id,
            'rating' => $data['rating'],
            'review' => $data['review'] ?? null,
        ]);

        $ticket->technician?->user && $this->notifications->send(
            $ticket->technician->user,
            'ticket_status',
            'Penilaian baru diterima',
            'Pengguna memberi rating '.$data['rating'].'/5 untuk tiket '.$ticket->ticket_number.'.',
            $ticket,
        );

        $this->notifications->toAdmins(
            'ticket_status',
            'Rating tiket diterima',
            'Tiket '.$ticket->ticket_number.' mendapat rating '.$data['rating'].'/5.',
            $ticket,
            route('admin.tickets.show', $ticket),
        );

        AuditLogger::log('ticket.rated', 'Tiket '.$ticket->ticket_number.' diberi rating '.$data['rating'].'.', $ticket);

        return back()->with('success', 'Terima kasih atas penilaian Anda.');
    }
}
