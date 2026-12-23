@extends('layouts.app')
@section('title', 'Tiket Saya')
@section('page_title', 'Tiket Saya')
@section('page_sub', 'Riwayat dan status laporan Anda')

@section('content')
    <div class="page-head">
        <div><h1>Laporan Saya</h1><p>Pantau status, chat dengan teknisi, dan beri rating.</p></div>
        <a href="{{ route('user.tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Buat Tiket</a>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari nomor tiket atau judul..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-light w-100">Filter</button></div>
                <div class="col-md-2"><a href="{{ route('user.tickets.index') }}" class="btn btn-outline-secondary w-100">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Tiket</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Teknisi</th><th>Rating</th><th>Dibuat</th><th></th></tr></thead>
                <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td><a href="{{ route('user.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a><div class="muted text-truncate" style="max-width:280px;">{{ $ticket->subject }}</div></td>
                        <td>{{ $ticket->category?->name }}</td>
                        <td><span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span></td>
                        <td><span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span></td>
                        <td>{{ $ticket->technician?->user?->name ?? '-' }}</td>
                        <td>@if($ticket->rating)<span class="badge badge-soft-warning"><i class="bi bi-star-fill me-1"></i>{{ $ticket->rating->rating }}</span>@else<span class="text-muted">-</span>@endif</td>
                        <td class="muted">{{ $ticket->created_at?->format('d/m/Y') }}</td>
                        <td class="text-end"><a href="{{ route('user.tickets.show', $ticket) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada tiket. <a href="{{ route('user.tickets.create') }}">Buat tiket pertama Anda</a>.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $tickets->links() }}</div>
    </div>
@endsection
