@extends('layouts.app')
@section('title', 'Tiket Saya')
@section('page_title', 'Tiket Saya')
@section('page_sub', 'Tugas yang ditugaskan kepada Anda')

@section('content')
    <div class="page-head">
        <div><h1>Tiket Saya</h1><p>Hanya tiket yang ditugaskan kepada Anda yang dapat diakses.</p></div>
    </div>

    <div class="card">
        <div class="card-header pb-0 border-0">
            <ul class="nav nav-tabs w-100">
                <li class="nav-item"><a class="nav-link {{ !request('tab') ? 'active' : '' }}" href="{{ route('technician.tickets.index') }}">Semua</a></li>
                <li class="nav-item"><a class="nav-link {{ request('tab') === 'active' ? 'active' : '' }}" href="{{ route('technician.tickets.index', ['tab' => 'active']) }}">Aktif</a></li>
            </ul>
        </div>
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                @if(request('tab'))<input type="hidden" name="tab" value="{{ request('tab') }}">@endif
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari nomor tiket, judul, pelapor..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-light w-100">Filter</button></div>
                <div class="col-md-2"><a href="{{ route('technician.tickets.index') }}" class="btn btn-outline-secondary w-100">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Tiket</th><th>Pelapor</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Update</th><th class="text-end"></th></tr></thead>
                <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td>
                            <a href="{{ route('technician.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a>
                            <div class="muted text-truncate" style="max-width:300px;">{{ $ticket->subject }}</div>
                        </td>
                        <td>{{ $ticket->user?->name }}</td>
                        <td>{{ $ticket->category?->name }}</td>
                        <td><span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span></td>
                        <td>
                            <span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span>
                        </td>
                        <td class="muted">{{ $ticket->last_status_change_at?->diffForHumans() ?? $ticket->created_at?->diffForHumans() }}</td>
                        <td class="text-end"><a href="{{ route('technician.tickets.show', $ticket) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i>Tidak ada tiket pada filter ini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $tickets->links() }}</div>
    </div>
@endsection
