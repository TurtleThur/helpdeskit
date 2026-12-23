<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\KnowledgeArticleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\TechnicianController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Technician\DashboardController as TechnicianDashboard;
use App\Http\Controllers\Technician\TicketController as TechnicianTicketController;
use App\Http\Controllers\TicketChatController;
use App\Http\Controllers\TicketRedirectController;
use App\Http\Controllers\User\DashboardController as UserDashboard;
use App\Http\Controllers\User\TicketController as UserTicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect(auth()->user()->dashboardRoute()) : view('landing');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/tickets/{ticket}', TicketRedirectController::class)->name('tickets.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/tickets/{ticket}/messages', [TicketChatController::class, 'index'])->name('tickets.messages');
    Route::post('/tickets/{ticket}/messages', [TicketChatController::class, 'store'])
        ->middleware('throttle:60,1')->name('tickets.messages.store');
    Route::post('/tickets/{ticket}/messages/read', [TicketChatController::class, 'markRead'])->name('tickets.messages.read');
    Route::delete('/tickets/{ticket}/messages/{message}', [TicketChatController::class, 'destroy'])->name('tickets.messages.destroy');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

    Route::resource('users', UserController::class)->except(['show']);
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    Route::resource('technicians', TechnicianController::class)->except(['show']);
    Route::post('/technicians/{technician}/toggle', [TechnicianController::class, 'toggle'])->name('technicians.toggle');

    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('articles', KnowledgeArticleController::class)->except(['show']);

    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::put('/schedules/{technician}/{shift}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{technician}/{shift}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
    Route::post('/schedule-exceptions', [ScheduleController::class, 'storeException'])->name('schedules.exceptions.store');
    Route::put('/schedule-exceptions/{exception}', [ScheduleController::class, 'updateException'])->name('schedules.exceptions.update');
    Route::delete('/schedule-exceptions/{exception}', [ScheduleController::class, 'destroyException'])->name('schedules.exceptions.destroy');

    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/assign', [AdminTicketController::class, 'assign'])->name('tickets.assign');
    Route::post('/tickets/{ticket}/status', [AdminTicketController::class, 'updateStatus'])->name('tickets.status');
    Route::post('/tickets/{ticket}/cancel', [AdminTicketController::class, 'cancel'])->name('tickets.cancel');
    Route::post('/tickets/{ticket}/reopen', [AdminTicketController::class, 'reopen'])->name('tickets.reopen');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
});

Route::prefix('teknisi')->name('technician.')->middleware(['auth', 'role:technician'])->group(function () {
    Route::get('/dashboard', [TechnicianDashboard::class, 'index'])->name('dashboard');

    Route::get('/tickets', [TechnicianTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [TechnicianTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/cancel', [TechnicianTicketController::class, 'cancel'])->name('tickets.cancel');
    Route::post('/tickets/{ticket}/status', [TechnicianTicketController::class, 'updateStatus'])->name('tickets.status');
    Route::post('/tickets/{ticket}/resolve', [TechnicianTicketController::class, 'resolve'])->name('tickets.resolve');
});

Route::prefix('pengguna')->name('user.')->middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', [UserDashboard::class, 'index'])->name('dashboard');

    Route::get('/tickets', [UserTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [UserTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [UserTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [UserTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/confirm', [UserTicketController::class, 'confirmResolved'])->name('tickets.confirm');
    Route::post('/tickets/{ticket}/dispute', [UserTicketController::class, 'disputeResolved'])->name('tickets.dispute');
    Route::post('/tickets/{ticket}/cancel', [UserTicketController::class, 'cancel'])->name('tickets.cancel');
    Route::post('/tickets/{ticket}/reopen', [UserTicketController::class, 'reopen'])->name('tickets.reopen');
    Route::post('/tickets/{ticket}/resubmit', [UserTicketController::class, 'resubmit'])->name('tickets.resubmit');
    Route::post('/tickets/{ticket}/rate', [UserTicketController::class, 'rate'])->name('tickets.rate');

    Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
    Route::post('/chatbot/start', [ChatbotController::class, 'start'])->name('chatbot.start');
    Route::get('/chatbot/{session}', [ChatbotController::class, 'show'])->name('chatbot.show');
    Route::post('/chatbot/{session}/message', [ChatbotController::class, 'message'])->middleware('throttle:30,1')->name('chatbot.message');
    Route::get('/chatbot/{session}/ticket/create', [ChatbotController::class, 'createTicketForm'])->name('chatbot.ticket.form');
    Route::post('/chatbot/{session}/ticket', [ChatbotController::class, 'createTicket'])->name('chatbot.ticket.store');
});
