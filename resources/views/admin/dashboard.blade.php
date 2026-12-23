@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Admin')
@section('page_sub', 'Ringkasan operasional helpdesk · ' . now()->translatedFormat('l, d F Y'))

@section('content')
    <div class="page-head">
        <div>
            <h1>Selamat datang, {{ auth()->user()->name }} 👋</h1>
            <p>Pantau seluruh aktivitas layanan helpdesk hari ini.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.reports.index') }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Laporan</a>
            <a href="{{ route('admin.tickets.index') }}" class="btn btn-primary"><i class="bi bi-ticket-perforated me-1"></i> Kelola Tiket</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-primary"><i class="bi bi-ticket-perforated"></i></div>
                <div class="stat-value">{{ number_format($stats['tickets']) }}</div>
                <div class="stat-label">Total Tiket</div>
                <div class="stat-foot"><span class="text-success fw-semibold">{{ $stats['resolved'] }}</span> selesai · <span class="text-warning fw-semibold">{{ $stats['waiting'] }}</span> menunggu</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-info"><i class="bi bi-arrow-repeat"></i></div>
                <div class="stat-value">{{ number_format($stats['in_progress']) }}</div>
                <div class="stat-label">Sedang Diproses</div>
                <div class="stat-foot">Ditugaskan, diproses, menunggu user</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-warning"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-value">{{ number_format($stats['waiting']) }}</div>
                <div class="stat-label">Menunggu Penugasan</div>
                <div class="stat-foot">Belum ada teknisi yang memenuhi syarat</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-success"><i class="bi bi-check2-circle"></i></div>
                <div class="stat-value">{{ number_format($stats['resolved']) }}</div>
                <div class="stat-label">Tiket Selesai</div>
                <div class="stat-foot">{{ $stats['cancelled'] }} tiket dibatalkan</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <span><i class="bi bi-graph-up-arrow me-1 text-primary"></i> Tiket Masuk · 14 Hari Terakhir</span>
                    <span class="badge badge-soft-primary">{{ array_sum($chart['values']) }} tiket</span>
                </div>
                <div class="card-body"><canvas id="ticketChart" height="110"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-broadcast me-1 text-primary"></i> Ketersediaan Teknisi</span></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span><span class="presence-dot presence-ready"></span> Online</span>
                        <strong>{{ $presence['ready'] }} teknisi</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span><span class="presence-dot presence-busy"></span> Busy</span>
                        <strong>{{ $presence['busy'] }} teknisi</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span><span class="presence-dot presence-offline"></span> Offline</span>
                        <strong>{{ $presence['offline'] }} teknisi</strong>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-6"><div class="p-2 rounded-3" style="background:#f8fafc;"><div class="fw-bold">{{ $stats['users'] }}</div><small class="text-muted">Pengguna</small></div></div>
                        <div class="col-6"><div class="p-2 rounded-3" style="background:#f8fafc;"><div class="fw-bold">{{ $stats['technicians'] }}</div><small class="text-muted">Teknisi</small></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-pie-chart me-1 text-primary"></i> Tiket per Kategori</span></div>
                <div class="card-body"><canvas id="categoryChart" height="190"></canvas></div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <span><i class="bi bi-person-workspace me-1 text-primary"></i> Kinerja Teknisi</span>
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-light">Detail</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>Teknisi</th><th>Status</th><th class="text-center">Aktif</th><th class="text-center">Selesai</th><th class="text-center">Rating</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @forelse($technicianPerformance as $tech)
                            @php($rating = $ratings[$tech->id] ?? null)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar" style="width:32px;height:32px;border-radius:50%;background:#eef2ff;color:#4338ca;display:grid;place-items:center;font-size:.7rem;font-weight:700;">{{ $tech->user?->initials() }}</span>
                                        <div><div class="fw-semibold">{{ $tech->user?->name }}</div><div class="muted">{{ $tech->employee_code }} · {{ $tech->skillNames() }}</div></div>
                                    </div>
                                </td>
                                <td><span class="presence-dot presence-{{ $tech->presenceStatus() }}"></span><span style="font-size:.78rem;">{{ $tech->availabilityLabel() }}</span></td>
                                <td class="text-center fw-semibold">{{ $tech->active_count }}</td>
                                <td class="text-center fw-semibold text-success">{{ $tech->resolved_count }}</td>
                                <td class="text-center"><span class="badge badge-soft-warning"><i class="bi bi-star-fill me-1"></i>{{ $rating ? number_format($rating->avg_rating, 1) : '-' }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.technicians.edit', $tech) }}" class="btn btn-sm btn-light"><i class="bi bi-sliders"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="empty-state"><i class="bi bi-person-x"></i>Belum ada teknisi.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-clock-history me-1 text-primary"></i> Tiket Terbaru</span><a href="{{ route('admin.tickets.index') }}" class="btn btn-sm btn-light">Semua</a></div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Tiket</th><th>Kategori</th><th>Status</th><th>Teknisi</th><th>Dibuat</th></tr></thead>
                        <tbody>
                        @forelse($latestTickets as $ticket)
                            <tr>
                                <td><a href="{{ route('admin.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a><div class="muted text-truncate" style="max-width:230px;">{{ $ticket->subject }}</div></td>
                                <td>{{ $ticket->category?->name }}</td>
                                <td><span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span></td>
                                <td>{{ $ticket->technician?->user?->name ?? '-' }}</td>
                                <td class="muted">{{ $ticket->created_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada tiket.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-activity me-1 text-primary"></i> Aktivitas Sistem</span><a href="{{ route('admin.audit.index') }}" class="btn btn-sm btn-light">Audit</a></div>
                <div class="card-body">
                    <div class="timeline">
                        @forelse($recentActivity as $log)
                            <div class="timeline-item">
                                <p class="fw-semibold">{{ $log->description }}</p>
                                <small>{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at?->diffForHumans() }}</small>
                            </div>
                        @empty
                            <div class="empty-state py-4"><i class="bi bi-activity"></i>Belum ada aktivitas.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
    new Chart(document.getElementById('ticketChart'), {
        type: 'line',
        data: {
            labels: @json($chart['labels']),
            datasets: [{
                label: 'Tiket masuk', data: @json($chart['values']),
                borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.08)',
                fill: true, tension: .4, borderWidth: 2.5, pointRadius: 3, pointBackgroundColor: '#4f46e5'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } }, x: { grid: { display: false } } } }
    });
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: { labels: @json($categoryChart['labels']), datasets: [{ data: @json($categoryChart['values']), backgroundColor: ['#4f46e5','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6'], borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 9, font: { size: 10 } } } } }
    });
</script>
@endpush
