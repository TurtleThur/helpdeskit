@extends('layouts.app')
@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi')
@section('page_sub', 'Pemberitahuan aktivitas tiket dan sistem')

@section('content')
    <div class="page-head">
        <div><h1>Notifikasi</h1><p>Semua pemberitahuan untuk akun Anda.</p></div>
        @if(auth()->user()->helpdeskNotifications()->where('is_read', false)->exists())
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button class="btn btn-light"><i class="bi bi-check2-all me-1"></i> Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <span><i class="bi bi-bell me-1 text-primary"></i> Kotak Masuk</span>
            <span class="badge badge-soft-primary">{{ $notifications->total() }} notifikasi</span>
        </div>
        <div class="list-group list-group-flush">
            @forelse($notifications as $notification)
                <div class="list-group-item d-flex gap-3 align-items-start {{ $notification->is_read ? '' : 'bg-light' }}">
                    <div class="stat-icon {{ $notification->is_read ? 'soft-secondary' : 'soft-primary' }}" style="width:42px;height:42px;font-size:1rem;flex-shrink:0;">
                        <i class="bi {{ $notification->icon() }}"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-semibold">{{ $notification->title }}</span>
                            @unless($notification->is_read)
                                <span class="badge badge-soft-primary">Baru</span>
                            @endunless
                            @if($notification->ticket)
                                <span class="badge badge-soft-secondary">{{ $notification->ticket->ticket_number }}</span>
                            @endif
                        </div>
                        <div class="text-muted mt-1" style="font-size:.84rem;">{{ $notification->message }}</div>
                        <div class="muted mt-1">
                            <i class="bi bi-clock me-1"></i>{{ $notification->created_at?->translatedFormat('d M Y H:i') }}
                            · {{ $notification->created_at?->diffForHumans() }}
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-1 align-items-end" style="flex-shrink:0;">
                        @if($notification->url)
                            <form action="{{ route('notifications.read', $notification) }}" method="POST" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-primary"><i class="bi bi-box-arrow-up-right me-1"></i> Buka</button>
                            </form>
                        @endif
                        @unless($notification->is_read)
                            <form action="{{ route('notifications.read', $notification) }}" method="POST" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-light"><i class="bi bi-check2 me-1"></i> Tandai dibaca</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @empty
                <div class="empty-state"><i class="bi bi-bell-slash"></i>Belum ada notifikasi.</div>
            @endforelse
        </div>
        @if($notifications->hasPages())
            <div class="card-body">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
