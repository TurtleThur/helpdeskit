@extends('layouts.app')
@section('title', 'Jadwal Kerja Teknisi')
@section('page_title', 'Jadwal Kerja Teknisi')
@section('page_sub', 'Shift, libur, cuti, dan istirahat · Asia/Jakarta')

@section('content')
    <div class="page-head">
        <div><h1>Jadwal Kerja</h1><p>Penugasan otomatis hanya diberikan saat teknisi berada dalam shift dan tidak cuti/istirahat.</p></div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#exceptionModal"><i class="bi bi-calendar-x me-1"></i> Catat Libur/Cuti</button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal"><i class="bi bi-plus-circle me-1"></i> Atur Teknisi Shift</button>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="fw-semibold">{{ $days[$date->dayOfWeek] }}, {{ $date->format('d/m/Y') }}@if($date->isToday()) <span class="badge badge-soft-primary">Hari ini</span>@endif</div>
        <form method="GET" class="d-flex gap-2">
            @if($selectedTechnician)<input type="hidden" name="technician" value="{{ $selectedTechnician->id }}">@endif
            <input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control form-control-sm" aria-label="Tanggal jadwal">
            <button class="btn btn-sm btn-light text-nowrap">Lihat tanggal</button>
        </form>
    </div>

    @if($selectedTechnician)
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <span><i class="bi bi-funnel me-1"></i>Menampilkan jadwal: <strong>{{ $selectedTechnician->user?->name }}</strong></span>
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-sm btn-light">Tampilkan semua</a>
        </div>
    @endif

    @if($unscheduled->isNotEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-calendar-plus me-1"></i><strong>Belum terjadwal</strong> (tidak menerima tiket otomatis):
            {{ $unscheduled->map(fn ($t) => $t->user?->name)->implode(', ') }}
        </div>
    @endif
    @if($multiShift->isNotEmpty())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-1"></i>Data lama: <strong>{{ $multiShift->map(fn ($t) => $t->user?->name)->implode(', ') }}</strong>
            terdaftar pada lebih dari satu shift. Data tidak diubah otomatis; keluarkan dari salah satu shift.
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach($shifts as $key => $shift)
            <div class="col-xl-4 col-md-6">
                <div class="card h-100" data-shift="{{ $key }}">
                    <div class="card-header">
                        <span><i class="bi bi-clock me-1 text-primary"></i> {{ $shift['label'] }} · {{ $shift['start'] }}–{{ $shift['end'] }}</span>
                        <span class="badge badge-soft-primary">{{ $shift['members']->count() }} teknisi</span>
                    </div>
                    @if($shift['break_start'])<div class="px-3 pt-2 text-muted" style="font-size:.72rem;">Istirahat {{ $shift['break_start'] }}–{{ $shift['break_end'] }}</div>@endif
                    <div class="list-group list-group-flush shift-list">
                        @forelse($shift['members'] as $member)
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <strong style="font-size:.84rem;">{{ $member['technician']->user?->name }}</strong>
                                    <span class="badge badge-soft-{{ $member['badge'] }}">{{ $member['state'] }}</span>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1">
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($days as $value => $label)
                                            @if(in_array($value, $member['days'], true))
                                                <span class="badge badge-soft-{{ $value === $date->dayOfWeek ? 'primary' : 'secondary' }}">{{ $label }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="d-flex gap-1 ms-auto">
                                        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#editShift{{ $key }}{{ $member['technician']->id }}" aria-label="Ubah hari"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="{{ route('admin.schedules.destroy', [$member['technician'], $key]) }}" data-confirm="Keluarkan {{ $member['technician']->user?->name }} dari {{ $shift['label'] }}?" data-confirm-title="Hapus dari shift">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light text-danger" aria-label="Keluarkan dari shift"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state py-4"><i class="bi bi-person-x"></i>Belum ada teknisi pada {{ $shift['label'] }}.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-calendar-x me-1 text-primary"></i> Hari Libur, Cuti & Istirahat Khusus</span></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Teknisi</th><th>Jenis</th><th>Periode</th><th>Keterangan</th><th></th></tr></thead>
                        <tbody>
                        @forelse($exceptions as $exception)
                            <tr>
                                <td class="fw-semibold">@if($exception->all_technicians)<span class="badge badge-soft-primary">Semua Teknisi</span>@else{{ $exception->targetName() }}@endif</td>
                                <td><span class="badge badge-soft-{{ $exception->type === 'leave' ? 'warning' : ($exception->type === 'sick' ? 'danger' : 'secondary') }}">{{ $exception->typeLabel() }}</span></td>
                                <td style="font-size:.78rem;">
                                    {{ $exception->start_date?->format('d/m/Y') }} – {{ $exception->end_date?->format('d/m/Y') }}
                                    @if($exception->start_time)<div class="muted">{{ substr($exception->start_time, 0, 5) }}–{{ substr($exception->end_time, 0, 5) }}</div>@endif
                                </td>
                                <td class="muted" style="max-width:180px;">{{ $exception->reason ?: '-' }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#editException{{ $exception->id }}" aria-label="Edit catatan"><i class="bi bi-pencil"></i></button>
                                    <form class="d-inline" action="{{ route('admin.schedules.exceptions.destroy', $exception) }}" method="POST" data-confirm="Hapus catatan {{ $exception->typeLabel() }} untuk {{ $exception->targetName() }}?" data-confirm-title="Hapus pengecualian">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state py-4"><i class="bi bi-calendar-check"></i>Belum ada libur/cuti tercatat.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-info-circle me-1 text-primary"></i> Cara Kerja Pemeriksaan Jadwal</span></div>
                <div class="card-body" style="font-size:.82rem;">
                    <ul class="mb-0 ps-3">
                        <li class="mb-2">Jam kerja dan istirahat mengikuti <strong>konfigurasi shift</strong>, sama untuk semua teknisi.</li>
                        <li class="mb-2">Shift malam yang melewati tengah malam (mis. 23.00–07.00) didukung.</li>
                        <li class="mb-2">Cuti, sakit, hari libur, dan istirahat memblokir penugasan otomatis.</li>
                        <li class="mb-2">Teknisi aktif yang berada dalam shift otomatis <strong>Online</strong>; menjadi <strong>Busy</strong> saat memegang 3 tiket aktif.</li>
                        <li>Tiket langsung ditugaskan tanpa konfirmasi teknisi.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal atur teknisi shift --}}
    <div class="modal fade" id="scheduleModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.schedules.store') }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Atur Teknisi Shift</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">Shift</label>
                    <select name="shift" class="form-select mb-3" required>
                        @foreach($shifts as $key => $shift)<option value="{{ $key }}">{{ $shift['label'] }} ({{ $shift['start'] }}–{{ $shift['end'] }})</option>@endforeach
                    </select>
                    <p class="text-muted" style="font-size:.76rem;">Satu teknisi hanya boleh berada pada satu shift. Untuk pindah shift, keluarkan dulu dari shift lama.</p>
                    <label class="form-label">Teknisi</label>
                    <div class="border rounded-3 p-2 mb-3" style="max-height:180px;overflow-y:auto;">
                        @foreach($technicians as $tech)
                            <label class="form-check d-block"><input type="checkbox" class="form-check-input" name="technician_ids[]" value="{{ $tech->id }}" @checked($selectedTechnician?->id === $tech->id)> {{ $tech->user?->name }}
                                <span class="text-muted">— {{ $registered[$tech->id]->implode(', ') ?: 'belum terjadwal' }}</span></label>
                        @endforeach
                    </div>
                    <label class="form-label">Hari kerja</label>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($days as $value => $label)
                            <label class="form-check"><input type="checkbox" class="form-check-input" name="days[]" value="{{ $value }}" @checked($value >= 1 && $value <= 5)> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>

    {{-- Modal ubah hari per teknisi --}}
    @foreach($shifts as $key => $shift)
        @foreach($shift['members'] as $member)
            <div class="modal fade" id="editShift{{ $key }}{{ $member['technician']->id }}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="POST" action="{{ route('admin.schedules.update', [$member['technician'], $key]) }}">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">{{ $shift['label'] }} · {{ $member['technician']->user?->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <label class="form-label">Hari kerja</label>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach($days as $value => $label)
                                    <label class="form-check"><input type="checkbox" class="form-check-input" name="days[]" value="{{ $value }}" @checked(in_array($value, $member['days'], true))> {{ $label }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Perubahan</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endforeach

    {{-- Modal tambah libur/cuti --}}
    <div class="modal fade" id="exceptionModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.schedules.exceptions.store') }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Catat Libur / Cuti / Istirahat</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">@include('admin.schedules._exception_fields', ['item' => null])</div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>

    {{-- Modal edit libur/cuti --}}
    @foreach($exceptions as $exception)
        <div class="modal fade" id="editException{{ $exception->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('admin.schedules.exceptions.update', $exception) }}" data-confirm="Simpan perubahan catatan ini? Ketersediaan teknisi akan langsung dihitung ulang." data-confirm-title="Simpan perubahan">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Catatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">@include('admin.schedules._exception_fields', ['item' => $exception])</div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Perubahan</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
