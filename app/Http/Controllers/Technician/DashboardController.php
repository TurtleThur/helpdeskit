<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Services\TechnicianEligibilityService;
use App\Support\TicketStatus;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TechnicianEligibilityService $eligibility): View
    {
        $technician = auth()->user()->technician;
        abort_unless($technician, 403, 'Profil teknisi tidak ditemukan. Hubungi administrator.');

        $technician->load(['user', 'categories', 'schedules', 'exceptions']);

        $base = $technician->tickets();
        $stats = [
            'assigned' => (clone $base)->count(),
            'in_progress' => (clone $base)->whereIn('status', [TicketStatus::ASSIGNED, TicketStatus::IN_PROGRESS, TicketStatus::WAITING_USER, TicketStatus::WAITING_USER_CONFIRMATION])->count(),
            'resolved' => (clone $base)->whereIn('status', [TicketStatus::RESOLVED, TicketStatus::CLOSED])->count(),
            'active' => (clone $base)->whereIn('status', TicketStatus::ACTIVE)->count(),
        ];

        $recentTickets = $technician->tickets()
            ->with(['user', 'category'])
            ->latest('last_status_change_at')
            ->limit(6)
            ->get();

        $todaySchedule = $eligibility->matchingSchedule($technician);
        $onDuty = $eligibility->onDuty($technician);
        $activeCount = $stats['active'];
        $capacity = $eligibility->capacity($technician);

        return view('technician.dashboard', compact(
            'technician', 'stats', 'recentTickets', 'todaySchedule', 'onDuty', 'activeCount', 'capacity'
        ));
    }
}
