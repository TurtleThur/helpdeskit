@extends('layouts.app')
@section('title', 'Dashboard Teknisi')
@section('page_title', 'Dashboard Teknisi')
@section('page_sub', 'Ringkasan pekerjaan dan ketersediaan Anda')

@section('content')
    <div class="page-head">
        <div>
            <h1>Halo, {{ auth()->user()->name }} 👋</h1>
            <p>Status Anda ditentukan otomatis dari jam kerja, pengaturan admin, dan jumlah tiket aktif.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('technician.tickets.index', ['tab' => 'active']) }}" class="btn btn-light"><i class="bi bi-list-task me-1"></i> Tiket Aktif</a>
            <a href="{{ route('technician.tickets.index') }}" class="btn btn-primary"><i class="bi bi-wrench-adjustable me-1"></i> Semua Tiket Saya</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar" style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;display:grid;place-items:center;font-weight:700;">{{ auth()->user()->initials() }}</span>
                            <div>
                                <div class="fw-bold" style="font-size:1.05rem;">{{ $technician->user->name }}</div>
                                <div class="text-muted" style="font-size:.78rem;">{{ $technician->employee_code }} · {{ $technician->skillNames() }}</div>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="mb-1"><span class="presence-dot presence-{{ $technician->presenceStatus() }}"></span><strong>{{ $technician->availabilityLabel() }}</strong></div>
                            <div class="text-muted" style="font-size:.74rem;">{{ $technician->presenceStatus() === 'unscheduled' ? 'Admin belum mengatur shift Anda' : ($onDuty ? 'Di dalam jam kerja' : 'Di luar jam kerja / istirahat') }}</div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="ms-auto text-muted" style="font-size:.74rem;">
                            <i class="bi bi-calendar-check me-1"></i>
                            @if($todaySchedule)
                                {{ $todaySchedule->shiftLabel() }} · {{ substr($todaySchedule->start_time, 0, 5) }}–{{ substr($todaySchedule->end_time, 0, 5) }}
                                @if($todaySchedule->break_start) · istirahat {{ substr($todaySchedule->break_start, 0, 5) }}–{{ substr($todaySchedule->break_end, 0, 5) }}@endif
                            @else
                                Tidak ada jadwal hari ini
                            @endif
                        </span>
                    </div>

                    <div class="progress mt-3" style="height:8px;">
                        <div class="progress-bar bg-primary" style="width: {{ min(100, $activeCount / max(1, $capacity) * 100) }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1 text-muted" style="font-size:.72rem;">
                        <span>Beban aktif: {{ $activeCount }} tiket</span>
                        <span>Kapasitas maksimal: {{ $capacity }} tiket</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="row g-3 h-100">
                <div class="col-6"><div class="stat-card"><div class="stat-icon soft-warning"><i class="bi bi-list-task"></i></div><div class="stat-value">{{ $stats['active'] }}/{{ $capacity }}</div><div class="stat-label">Tiket Aktif</div></div></div>
                <div class="col-6"><div class="stat-card"><div class="stat-icon soft-info"><i class="bi bi-arrow-repeat"></i></div><div class="stat-value">{{ $stats['in_progress'] }}</div><div class="stat-label">Sedang Ditangani</div></div></div>
                <div class="col-6"><div class="stat-card"><div class="stat-icon soft-primary"><i class="bi bi-ticket-perforated"></i></div><div class="stat-value">{{ $stats['assigned'] }}</div><div class="stat-label">Total Ditugaskan</div></div></div>
                <div class="col-6"><div class="stat-card"><div class="stat-icon soft-success"><i class="bi bi-check2-circle"></i></div><div class="stat-value">{{ $stats['resolved'] }}</div><div class="stat-label">Selesai</div></div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span><i class="bi bi-clock-history me-1 text-primary"></i> Tiket Terbaru</span><a href="{{ route('technician.tickets.index') }}" class="btn btn-sm btn-light">Lihat semua</a></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Tiket</th><th>Pelapor</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Update</th><th></th></tr></thead>
                <tbody>
                @forelse($recentTickets as $ticket)
                    <tr>
                        <td><a href="{{ route('technician.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a><div class="muted text-truncate" style="max-width:250px;">{{ $ticket->subject }}</div></td>
                        <td>{{ $ticket->user?->name }}</td>
                        <td>{{ $ticket->category?->name }}</td>
                        <td><span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span></td>
                        <td><span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span></td>
                        <td class="muted">{{ $ticket->last_status_change_at?->diffForHumans() ?? $ticket->created_at?->diffForHumans() }}</td>
                        <td class="text-end"><a href="{{ route('technician.tickets.show', $ticket) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada tiket yang ditugaskan.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
