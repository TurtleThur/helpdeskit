<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Technician;
use App\Models\Ticket;
use App\Services\TechnicianEligibilityService;
use App\Services\TicketAssignmentService;
use App\Services\TicketService;
use App\Support\Priority;
use App\Support\TicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private TicketAssignmentService $assignmentService,
        private TechnicianEligibilityService $eligibility,
        private TicketService $ticketService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $query = Ticket::with(['user', 'category', 'technician.user'])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('ticket_number', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->query('priority')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->query('category')))
            ->when($request->filled('technician'), fn ($q) => $q->where('assigned_technician_id', $request->query('technician')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')));

        $tickets = $query->latest()->paginate(15)->withQueryString();

        $statusCounts = Ticket::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $queuePositions = Ticket::orderedQueue()->pluck('id')->flip()->map(fn (int $index) => $index + 1);

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'statusCounts' => $statusCounts,
            'queuePositions' => $queuePositions,
            'categories' => Category::orderBy('name')->get(),
            'technicians' => Technician::with('user')->get()->sortBy(fn ($t) => $t->user->name),
            'search' => $search,
            'statuses' => TicketStatus::options(),
            'priorities' => Priority::LABELS,
        ]);
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load([
            'user', 'category', 'technician.user', 'rating',
            'assignments' => fn ($q) => $q->with(['technician.user', 'assigner'])->orderByDesc('sequence'),
            'statusHistories.changer', 'attachments', 'messages.sender', 'messages.attachments',
        ]);

        $technicians = Technician::with(['user', 'categories', 'schedules', 'exceptions'])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)])
            ->get()
            ->map(function (Technician $tech) use ($ticket) {
                $tech->on_duty = $this->eligibility->onDuty($tech);
                $tech->has_skill = $ticket->category_id ? $tech->categories->contains('id', $ticket->category_id) : false;

                return $tech;
            })
            ->sortBy(fn ($t) => $t->user->name);

        $candidates = $this->assignmentService->candidates($ticket);

        return view('tickets.show', [
            'ticket' => $ticket,
            'technicians' => $technicians,
            'candidates' => $candidates,
            'statuses' => TicketStatus::options(),
            'canManage' => true,
        ]);
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'technician_id' => ['required', 'exists:technicians,id'],
            'force' => ['nullable', 'boolean'],
        ]);

        $technician = Technician::with('user')->findOrFail($data['technician_id']);
        $assignment = $ticket->isActive()
            ? $this->assignmentService->manualReassign($ticket, $technician, $request->user(), $request->boolean('force'))
            : $this->assignmentService->assign($ticket, auth()->id(), 'manual', [], $technician, $request->boolean('force'));

        if (! $assignment) {
            return back()->with('error', 'Penugasan gagal: teknisi tidak memenuhi syarat (spesialisasi, akun aktif, kapasitas, atau jadwal). Opsi paksa hanya melewati jadwal.');
        }

        return back()->with('success', 'Tiket berhasil ditugaskan kepada '.$technician->user->name.'.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(TicketStatus::LABELS))],
            'note' => ['nullable', 'string', 'max:1000'],
            'cancel_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        // Status aktif memakai kapasitas teknisi, jadi hanya boleh berpindah dari tiket yang memang aktif.
        if (in_array($data['status'], TicketStatus::ACTIVE, true) && (! $ticket->isActive() || $data['status'] === TicketStatus::WAITING_CONFIRMATION)) {
            return back()->with('error', 'Status tersebut hanya untuk tiket yang sedang ditangani. Gunakan penugasan atau Buka Ulang.');
        }

        $this->ticketService->changeStatus($ticket, $data['status'], $request->user(), $data['note'] ?? null, $data['cancel_reason'] ?? null);

        return back()->with('success', 'Status tiket diperbarui menjadi '.TicketStatus::label($data['status']).'.');
    }

    public function cancel(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->ticketService->cancel($ticket, $request->user(), $data['reason']);

        return back()->with('success', 'Tiket dibatalkan.');
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->ticketService->reopen($ticket, $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Tiket dibuka ulang.');
    }
}
