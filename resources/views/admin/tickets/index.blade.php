@extends('layouts.app')
@section('title', 'Semua Tiket')
@section('page_title', 'Manajemen Tiket')
@section('page_sub', 'Pantau, tugaskan, dan kelola seluruh tiket')

@section('content')
    <div class="page-head">
        <div><h1>Semua Tiket</h1><p>Total {{ $tickets->total() }} tiket sesuai filter.</p></div>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-light"><i class="bi bi-graph-up me-1"></i> Laporan</a>
    </div>

    <div class="row g-2 mb-3">
        @foreach(['waiting_assignment' => 'Menunggu Penugasan', 'assigned' => 'Ditugaskan', 'in_progress' => 'Diproses', 'waiting_user' => 'Menunggu User', 'resolved' => 'Selesai', 'closed' => 'Ditutup'] as $status => $label)
            <div class="col-6 col-md-3 col-xl">
                <a href="{{ route('admin.tickets.index', ['status' => $status]) }}" class="d-block p-2 rounded-3 border text-decoration-none {{ request('status') === $status ? 'border-primary bg-white' : 'bg-white' }}">
                    <div class="fw-bold" style="font-size:1.1rem;color:var(--ink);">{{ $statusCounts[$status] ?? 0 }}</div>
                    <div class="text-muted" style="font-size:.68rem;">{{ $label }}</div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-lg-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="No tiket, judul, pelapor..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="priority" class="form-select">
                        <option value="">Semua prioritas</option>
                        @foreach($priorities as $value => $label)<option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="technician" class="form-select">
                        <option value="">Semua teknisi</option>
                        @foreach($technicians as $tech)<option value="{{ $tech->id }}" @selected(request('technician') == $tech->id)>{{ $tech->user?->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-lg-1 d-grid"><button class="btn btn-primary"><i class="bi bi-funnel"></i></button></div>
                <div class="col-lg-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="Dari tanggal"></div>
                <div class="col-lg-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="Sampai tanggal"></div>
                <div class="col-lg-2"><a href="{{ route('admin.tickets.index') }}" class="btn btn-outline-secondary w-100">Reset filter</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Tiket</th><th>Pelapor</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Teknisi</th><th>Dibuat</th><th class="text-end"></th></tr></thead>
                <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td>
                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a>
                            <div class="muted text-truncate" style="max-width:260px;">{{ $ticket->subject }}</div>
                        </td>
                        <td>{{ $ticket->user?->name }}</td>
                        <td>{{ $ticket->category?->name }}</td>
                        <td><span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span></td>
                        <td>
                            <span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span>
                            @if($ticket->status === 'waiting_assignment')
                                <div class="muted"><i class="bi bi-hourglass-split"></i> Antrean #{{ $queuePositions[$ticket->id] ?? '-' }} · efektif {{ $ticket->effectivePriorityLabel() }}</div>
                            @endif
                        </td>
                        <td>{{ $ticket->technician?->user?->name ?? '-' }}</td>
                        <td class="muted">{{ $ticket->created_at?->format('d/m H:i') }}</td>
                        <td class="text-end"><a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-ticket-detailed"></i>Tidak ada tiket sesuai filter.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $tickets->links() }}</div>
    </div>
@endsection
