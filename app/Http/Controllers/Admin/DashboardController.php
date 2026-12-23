<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::where('role', 'user')->count(),
            'technicians' => Technician::count(),
            'tickets' => Ticket::count(),
            'waiting' => Ticket::where('status', TicketStatus::WAITING_ASSIGNMENT)->count(),
            'in_progress' => Ticket::whereIn('status', [TicketStatus::ASSIGNED, TicketStatus::IN_PROGRESS, TicketStatus::WAITING_USER, TicketStatus::WAITING_USER_CONFIRMATION])->count(),
            'resolved' => Ticket::whereIn('status', [TicketStatus::RESOLVED, TicketStatus::CLOSED])->count(),
            'cancelled' => Ticket::where('status', TicketStatus::CANCELLED)->count(),
        ];

        $statuses = Technician::with(['user', 'schedules', 'exceptions'])
            ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)])
            ->get()
            ->countBy(fn (Technician $technician) => $technician->presenceStatus());
        $presence = [
            'ready' => $statuses->get('ready', 0),
            'busy' => $statuses->get('busy', 0),
            'offline' => $statuses->get('offline', 0) + $statuses->get('unscheduled', 0),
        ];

        $latestTickets = Ticket::with(['user', 'category', 'technician.user'])
            ->latest()->limit(8)->get();

        $start = now()->subDays(13)->startOfDay();
        $raw = Ticket::where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')->pluck('total', 'day');

        $chart = ['labels' => [], 'values' => []];
        for ($i = 0; $i < 14; $i++) {
            $day = $start->copy()->addDays($i);
            $chart['labels'][] = $day->format('d M');
            $chart['values'][] = (int) ($raw[$day->toDateString()] ?? 0);
        }

        $byCategory = Category::withCount('tickets')->orderByDesc('tickets_count')->get();
        $categoryChart = [
            'labels' => $byCategory->pluck('name'),
            'values' => $byCategory->pluck('tickets_count'),
        ];

        $technicianPerformance = Technician::with(['user', 'schedules', 'exceptions'])
            ->withCount([
                'tickets as resolved_count' => fn ($q) => $q->whereIn('status', [TicketStatus::RESOLVED, TicketStatus::CLOSED]),
                'tickets as active_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE),
            ])
            ->get();

        $ratings = DB::table('ticket_ratings')->selectRaw('technician_id, AVG(rating) as avg_rating, COUNT(*) as total')
            ->groupBy('technician_id')->get()->keyBy('technician_id');

        $recentActivity = AuditLog::with('user')->latest()->limit(8)->get();

        return view('admin.dashboard', compact(
            'stats', 'presence', 'latestTickets', 'chart',
            'categoryChart', 'technicianPerformance', 'ratings', 'recentActivity'
        ));
    }
}
