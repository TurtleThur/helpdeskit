<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\TicketAssignmentService;
use App\Support\TicketStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PresenceController extends Controller
{
    public function __construct(private TicketAssignmentService $assignmentService) {}

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:ready,busy,offline'],
        ]);

        $technician = $request->user()->technician;
        abort_unless($technician, 403);

        $presence = $technician->presence()->firstOrCreate(
            ['technician_id' => $technician->id],
            ['status' => 'offline', 'is_online' => false]
        );

        $presence->update([
            'status' => $data['status'],
            'is_online' => $data['status'] !== 'offline',
            'last_seen_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        $technician->update(['availability' => $data['status']]);
        AuditLogger::log('presence.updated', 'Status ketersediaan teknisi: '.$data['status'].'.', $technician);

        $assigned = 0;
        if ($data['status'] === 'ready') {
            $assigned = $this->assignmentService->retryQueuedTickets();
        }

        $message = 'Status ketersediaan diperbarui menjadi '.ucfirst($data['status']).'.';
        if ($assigned > 0) {
            $message .= ' '.$assigned.' tiket dari antrean berhasil ditugaskan kepada teknisi yang siap.';
        }

        return back()->with('success', $message);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $technician = $request->user()->technician;
        abort_unless($technician, 403);

        $presence = $technician->presence()->firstOrCreate(
            ['technician_id' => $technician->id],
            ['status' => 'offline', 'is_online' => false]
        );

        $presence->update([
            'last_seen_at' => now(),
            'is_online' => $presence->status !== 'offline',
            'ip_address' => $request->ip(),
        ]);

        $assigned = 0;
        if ($presence->status === 'ready' && Cache::add('presence-retry-'.$technician->id, true, 30)) {
            $assigned = $this->assignmentService->retryQueuedTickets();
        }

        return response()->json([
            'ok' => true,
            'status' => $presence->status,
            'online' => $presence->is_online,
            'assigned_now' => $assigned,
            'pending_assignments' => $technician->assignments()->where('status', 'pending')->count(),
            'active_tickets' => $technician->tickets()->whereIn('status', TicketStatus::ACTIVE)->count(),
            'unread_notifications' => $request->user()->helpdeskNotifications()->where('is_read', false)->count(),
        ]);
    }
}
