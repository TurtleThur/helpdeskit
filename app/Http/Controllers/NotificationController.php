<?php

namespace App\Http\Controllers;

use App\Models\HelpdeskNotification;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketAssignmentService;
use App\Services\TicketService;
use App\Support\TicketStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private TicketAssignmentService $assignmentService,
        private TicketService $ticketService,
    ) {}

    public function index(Request $request): View
    {
        $notifications = $request->user()->helpdeskNotifications()
            ->with('ticket')
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function feed(Request $request): JsonResponse
    {
        // Fallback penugasan ulang tiket antrean saat scheduler belum berjalan.
        if (Cache::add('queued-ticket-retry-tick', true, 10)) {
            $this->assignmentService->retryQueuedTickets();
        }

        // Fallback penutupan otomatis tiket resolved tanpa menunggu cron.
        if (Cache::add('resolved-auto-close-tick', true, 300)) {
            $this->ticketService->autoCloseResolved((int) config('helpdesk.auto_close_hours', 24), 20);
        }

        $user = $request->user();
        $query = $user->helpdeskNotifications()->latest();
        $unread = (clone $query)->where('is_read', false)->count();

        $items = $query->limit(8)->get()->map(fn (HelpdeskNotification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'message' => str($n->message)->limit(110)->toString(),
            'url' => $n->url,
            'icon' => $n->icon(),
            'is_read' => $n->is_read,
            'time' => $n->created_at?->diffForHumans(),
        ]);

        return response()->json([
            'unread' => $unread,
            'items' => $items,
            'latest_id' => (int) ($user->helpdeskNotifications()->max('id') ?? 0),
            'poll_after' => now()->timestamp,
            'state' => $this->stateSignature($user),
        ]);
    }

    /**
     * Sidik data yang tampil di dashboard/daftar/detail; halaman dimuat ulang saat berubah.
     * Isi chat tidak termasuk karena diperbarui sendiri tanpa memuat ulang.
     */
    private function stateSignature(User $user): string
    {
        $tickets = Ticket::query()->visibleTo($user)->orderBy('id')
            ->get(['id', 'status', 'assigned_technician_id', 'updated_at'])
            ->toJson();

        $technicians = $user->isUser() ? '' : Technician::with(['user', 'schedules', 'exceptions'])
            ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)])
            ->when($user->isTechnician(), fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('id')
            ->get()
            ->map(fn (Technician $technician) => $technician->id.':'.$technician->presenceStatus())
            ->implode(',');

        return md5($tickets.$technicians.$user->helpdeskNotifications()->where('type', '!=', 'chat_message')->max('id'));
    }

    public function markRead(Request $request, HelpdeskNotification $notification): JsonResponse|RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);

        $notification->update(['is_read' => true, 'read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return $notification->url ? redirect($notification->url) : back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->helpdeskNotifications()->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
