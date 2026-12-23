@extends('layouts.app')
@section('title', 'Kelola Teknisi')
@section('page_title', 'Kelola Teknisi')
@section('page_sub', 'Akun, keahlian, kapasitas, dan ketersediaan')

@section('content')
    <div class="page-head">
        <div><h1>Teknisi</h1><p>Atur keahlian dan batas tiket aktif. Jadwal kerja dikelola di menu Jadwal Kerja.</p></div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-light"><i class="bi bi-calendar-week me-1"></i> Jadwal</a>
            <a href="{{ route('admin.technicians.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Tambah Teknisi</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari nama, email, atau kode teknisi..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-2"><button class="btn btn-light w-100">Cari</button></div>
                <div class="col-md-2"><a href="{{ route('admin.technicians.index') }}" class="btn btn-outline-secondary w-100">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Teknisi</th><th>Spesialisasi</th><th>Status</th><th>Beban / Kapasitas</th><th>Selesai</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($technicians as $technician)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span style="width:36px;height:36px;border-radius:50%;background:#eef2ff;color:#4338ca;display:grid;place-items:center;font-size:.7rem;font-weight:700;">{{ $technician->user?->initials() }}</span>
                                <div>
                                    <div class="fw-semibold">{{ $technician->user?->name }} @unless($technician->user?->is_active)<span class="badge badge-soft-secondary ms-1">Nonaktif</span>@endunless</div>
                                    <div class="muted">{{ $technician->employee_code }} · {{ $technician->user?->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td><div class="muted" style="max-width:230px;">{{ $technician->skillNames() }}</div></td>
                        <td>
                            <span class="presence-dot presence-{{ $technician->presenceStatus() }}"></span>
                            {{ $technician->availabilityLabel() }}
                        </td>
                        <td style="min-width:130px;">
                            <div class="d-flex justify-content-between" style="font-size:.75rem;"><span>{{ $technician->active_tickets_count }} aktif</span><span class="text-muted">maks {{ $technician->max_active_tickets }}</span></div>
                            <div class="progress mt-1" style="height:6px;"><div class="progress-bar" style="width:{{ min(100, $technician->active_tickets_count / max(1, $technician->max_active_tickets) * 100) }}%"></div></div>
                        </td>
                        <td class="fw-semibold text-success">{{ $technician->total_completed }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.technicians.edit', $technician) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.technicians.toggle', $technician) }}" method="POST" class="m-0">
                                    @csrf
                                    <button class="btn btn-sm btn-light"><i class="bi bi-power"></i></button>
                                </form>
                                <form action="{{ route('admin.technicians.destroy', $technician) }}" method="POST" class="m-0" data-confirm="Hapus teknisi {{ $technician->user?->name }}? Akun user dan riwayat terkait akan terhapus." data-confirm-title="Hapus teknisi">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-person-gear"></i>Belum ada teknisi.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $technicians->links() }}</div>
    </div>
@endsection
