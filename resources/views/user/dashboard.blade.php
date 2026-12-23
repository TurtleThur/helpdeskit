@extends('layouts.app')
@section('title', 'Dashboard Pengguna')
@section('page_title', 'Dashboard Pengguna')
@section('page_sub', 'Pantau laporan dan komunikasi Anda')

@section('content')
    <div class="page-head">
        <div>
            <h1>Halo, {{ auth()->user()->name }} 👋</h1>
            <p>Butuh bantuan? Coba chatbot untuk solusi cepat, atau buat tiket langsung.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('user.chatbot.index') }}" class="btn btn-light"><i class="bi bi-robot me-1"></i> Tanya Chatbot</a>
            <a href="{{ route('user.tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Buat Tiket</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon soft-primary"><i class="bi bi-ticket-perforated"></i></div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-label">Total Tiket</div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon soft-info"><i class="bi bi-arrow-repeat"></i></div><div class="stat-value">{{ $stats['active'] }}</div><div class="stat-label">Sedang Diproses</div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon soft-warning"><i class="bi bi-hourglass"></i></div><div class="stat-value">{{ $stats['waiting'] }}</div><div class="stat-label">Menunggu Teknisi</div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon soft-success"><i class="bi bi-check2-circle"></i></div><div class="stat-value">{{ $stats['resolved'] }}</div><div class="stat-label">Selesai</div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-clock-history me-1 text-primary"></i> Tiket Terbaru</span><a href="{{ route('user.tickets.index') }}" class="btn btn-sm btn-light">Lihat semua</a></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Tiket</th><th>Kategori</th><th>Status</th><th>Teknisi</th><th></th></tr></thead>
                        <tbody>
                        @forelse($recentTickets as $ticket)
                            <tr>
                                <td><a href="{{ route('user.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a><div class="muted text-truncate" style="max-width:300px;">{{ $ticket->subject }}</div></td>
                                <td>{{ $ticket->category?->name }}</td>
                                <td><span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span></td>
                                <td>{{ $ticket->technician?->user?->name ?? 'Belum ditugaskan' }}</td>
                                <td class="text-end"><a href="{{ route('user.tickets.show', $ticket) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada tiket. <a href="{{ route('user.tickets.create') }}">Buat tiket pertama</a>.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="stat-icon soft-primary mb-3"><i class="bi bi-robot"></i></div>
                            <h6 class="fw-bold">Coba Chatbot Dulu</h6>
                            <p class="text-muted mb-3" style="font-size:.8rem;">Dapatkan solusi awal dari knowledge base. Jika belum beres, chatbot membuatkan tiket untuk Anda.</p>
                            <a href="{{ route('user.chatbot.index') }}" class="btn btn-sm btn-primary">Mulai Chatbot</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="stat-icon soft-info mb-3"><i class="bi bi-plus-square"></i></div>
                            <h6 class="fw-bold">Laporkan Kendala</h6>
                            <p class="text-muted mb-3" style="font-size:.8rem;">Isi detail masalah, kategori, prioritas, dan lampiran. Sistem memilih teknisi yang tepat.</p>
                            <a href="{{ route('user.tickets.create') }}" class="btn btn-sm btn-outline-secondary">Buat Tiket</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-bell me-1 text-primary"></i> Notifikasi Terbaru</span><a href="{{ route('notifications.index') }}" class="btn btn-sm btn-light">Semua</a></div>
                <div class="card-body p-0">
                    @forelse($notifications as $notification)
                        <a href="{{ $notification->url ?? '#' }}" class="notif-item {{ $notification->is_read ? '' : 'unread' }}" style="text-decoration:none;">
                            <span class="notif-icon"><i class="bi {{ $notification->icon() }}"></i></span>
                            <span class="flex-grow-1">
                                <strong>{{ $notification->title }}</strong>
                                <p>{{ str($notification->message)->limit(85) }}</p>
                                <small class="text-muted">{{ $notification->created_at?->diffForHumans() }}</small>
                            </span>
                        </a>
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-bell-slash"></i>Belum ada notifikasi.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><span><i class="bi bi-chat-dots me-1 text-primary"></i> Sesi Chatbot</span></div>
                <div class="card-body">
                    @forelse($chatbotSessions as $session)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div style="font-size:.8rem;font-weight:600;">Sesi #{{ $session->id }} · {{ ucfirst($session->status) }}</div>
                                <small class="text-muted">{{ $session->created_at?->diffForHumans() }}</small>
                            </div>
                            <a href="{{ route('user.chatbot.show', $session) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-right"></i></a>
                        </div>
                    @empty
                        <div class="text-muted" style="font-size:.8rem;">Belum ada sesi chatbot.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
