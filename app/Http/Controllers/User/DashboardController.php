<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Support\TicketStatus;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $stats = [
            'total' => $user->tickets()->count(),
            'active' => $user->tickets()->whereIn('status', TicketStatus::ACTIVE)->count(),
            'waiting' => $user->tickets()->where('status', TicketStatus::WAITING_ASSIGNMENT)->count(),
            'resolved' => $user->tickets()->whereIn('status', [TicketStatus::RESOLVED, TicketStatus::CLOSED])->count(),
        ];

        $recentTickets = $user->tickets()->with(['category', 'technician.user'])->latest()->limit(6)->get();
        $notifications = $user->helpdeskNotifications()->latest()->limit(5)->get();
        $chatbotSessions = $user->chatbotSessions()->with('ticket')->latest()->limit(3)->get();

        return view('user.dashboard', compact('stats', 'recentTickets', 'notifications', 'chatbotSessions'));
    }
}
