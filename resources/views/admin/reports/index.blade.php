@extends('layouts.app')
@section('title', 'Laporan')
@section('page_title', 'Laporan Helpdesk')
@section('page_sub', 'Analisis kinerja layanan berdasarkan periode')

@section('content')
    @php
        $query = request()->only(['from', 'to', 'technician', 'category']);
        $statusLabels = [
            'waiting_assignment' => 'Menunggu Penugasan',
            'waiting_confirmation' => 'Menunggu Konfirmasi',
            'assigned' => 'Ditugaskan',
            'in_progress' => 'Diproses',
            'waiting_user' => 'Menunggu User',
            'resolved' => 'Selesai',
            'closed' => 'Ditutup',
            'cancelled' => 'Dibatalkan',
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>Laporan &amp; Analitik</h1>
            <p>Periode {{ \Carbon\Carbon::parse($filters['from'])->translatedFormat('d F Y') }} – {{ \Carbon\Carbon::parse($filters['to'])->translatedFormat('d F Y') }}.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.reports.pdf', $query) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1 text-danger"></i> PDF</a>
            <a href="{{ route('admin.reports.excel', $query) }}" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="GET">
                <div class="col-6 col-lg-2">
                    <label class="form-label">Dari tanggal</label>
                    <input type="date" name="from" class="form-control" value="{{ $filters['from'] }}" max="{{ $filters['to'] }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label">Sampai tanggal</label>
                    <input type="date" name="to" class="form-control" value="{{ $filters['to'] }}">
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label">Teknisi</label>
                    <select name="technician" class="form-select">
                        <option value="">Semua teknisi</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" @selected($filters['technician'] == $tech->id)>{{ $tech->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label">Kategori</label>
                    <select name="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-primary"><i class="bi bi-ticket-perforated"></i></div>
                <div class="stat-value">{{ number_format($summary['total']) }}</div>
                <div class="stat-label">Total Tiket</div>
                <div class="stat-foot">Pada periode terpilih</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-success"><i class="bi bi-check2-circle"></i></div>
                <div class="stat-value">{{ number_format($summary['resolved']) }}</div>
                <div class="stat-label">Tiket Selesai</div>
                <div class="stat-foot">
                    @if($summary['total'] > 0)
                        {{ round($summary['resolved'] / $summary['total'] * 100) }}% penyelesaian
                    @else
                        Belum ada tiket
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-info"><i class="bi bi-stopwatch"></i></div>
                <div class="stat-value">{{ number_format($summary['avg_response'], 1) }}<small style="font-size:.85rem;font-weight:600;"> mnt</small></div>
                <div class="stat-label">Rata-rata Respons</div>
                <div class="stat-foot">Penyelesaian: {{ number_format($summary['avg_resolution'], 1) }} menit</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon soft-warning"><i class="bi bi-star"></i></div>
                <div class="stat-value">{{ $summary['avg_rating'] === '-' ? '-' : number_format((float) $summary['avg_rating'], 2) }}</div>
                <div class="stat-label">Rata-rata Rating</div>
                <div class="stat-foot">{{ $ratingCount }} penilaian · {{ $summary['transfers'] }} transfer</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-graph-up-arrow me-1 text-primary"></i> Tren Tiket Masuk</span><span class="badge badge-soft-primary">{{ array_sum($daily->all()) }} tiket</span></div>
                <div class="card-body">
                    @if($daily->sum() > 0)
                        <canvas id="dailyChart" height="110"></canvas>
                    @else
                        <div class="empty-state"><i class="bi bi-bar-chart"></i>Belum ada tiket pada periode ini.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-pie-chart me-1 text-primary"></i> Distribusi Status</span></div>
                <div class="card-body">
                    @if($byStatus->isNotEmpty())
                        <canvas id="statusChart" height="200"></canvas>
                    @else
                        <div class="empty-state"><i class="bi bi-inbox"></i>Tidak ada data.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-tags me-1 text-primary"></i> Tiket per Kategori</span></div>
                <div class="card-body">
                    @forelse($byCategory->sortDesc() as $name => $total)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-semibold" style="font-size:.82rem;">{{ $name }}</span>
                                <span class="muted">{{ $total }} tiket</span>
                            </div>
                            <div class="progress" style="height:7px;">
                                <div class="progress-bar" style="width: {{ $summary['total'] ? round($total / $summary['total'] * 100) : 0 }}%;background:#4f46e5;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state"><i class="bi bi-tags"></i>Belum ada data kategori.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-person-workspace me-1 text-primary"></i> Kinerja Teknisi</span></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Teknisi</th><th class="text-center">Ditangani</th><th class="text-center">Selesai</th><th class="text-center">Respons</th><th class="text-center">Rating</th></tr></thead>
                        <tbody>
                        @forelse($byTechnician as $row)
                            <tr>
                                <td><div class="fw-semibold" style="font-size:.84rem;">{{ $row['name'] }}</div><div class="muted">{{ $row['active'] }} aktif · {{ $row['transfers'] }} transfer</div></td>
                                <td class="text-center fw-semibold">{{ $row['total'] }}</td>
                                <td class="text-center text-success fw-semibold">{{ $row['resolved'] }}</td>
                                <td class="text-center">{{ number_format($row['avg_response'], 1) }} mnt</td>
                                <td class="text-center">
                                    @if($row['rating'] === '-')
                                        <span class="muted">-</span>
                                    @else
                                        <span class="badge badge-soft-warning"><i class="bi bi-star-fill me-1"></i>{{ number_format((float) $row['rating'], 1) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state"><i class="bi bi-people"></i>Belum ada data teknisi.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span><i class="bi bi-list-ul me-1 text-primary"></i> Daftar Tiket</span>
            <span class="badge badge-soft-secondary">{{ $tickets->count() }} tiket</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>No. Tiket</th><th>Judul</th><th>Pelapor</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Teknisi</th><th>Dibuat</th></tr></thead>
                <tbody>
                @forelse($tickets->take(200) as $ticket)
                    <tr>
                        <td><a href="{{ route('admin.tickets.show', $ticket) }}" class="ticket-link">{{ $ticket->ticket_number }}</a></td>
                        <td class="text-truncate" style="max-width:280px;">{{ $ticket->subject }}</td>
                        <td>{{ $ticket->user?->name }}</td>
                        <td>{{ $ticket->category?->name }}</td>
                        <td><span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span></td>
                        <td><span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span></td>
                        <td>{{ $ticket->technician?->user?->name ?? '-' }}</td>
                        <td class="muted">{{ $ticket->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-ticket-detailed"></i>Tidak ada tiket pada periode ini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->count() > 200)
            <div class="card-body muted text-center">Menampilkan 200 dari {{ $tickets->count() }} tiket. Gunakan ekspor Excel untuk data lengkap.</div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
    const statusLabels = @json($statusLabels);
    const statusData = @json($byStatus);
    const palette = ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b', '#94a3b8'];

    @if($daily->sum() > 0)
    new Chart(document.getElementById('dailyChart'), {
        type: 'line',
        data: {
            labels: @json($daily->keys()->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'))),
            datasets: [{
                label: 'Tiket masuk',
                data: @json($daily->values()),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,.08)',
                fill: true, tension: .35, borderWidth: 2.5,
                pointRadius: 2.5, pointBackgroundColor: '#4f46e5'
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } },
                x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } }
            }
        }
    });
    @endif

    @if($byStatus->isNotEmpty())
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(statusData).map(s => statusLabels[s] || s),
            datasets: [{ data: Object.values(statusData), backgroundColor: palette, borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 9, font: { size: 10 } } } }
        }
    });
    @endif
</script>
@endpush
