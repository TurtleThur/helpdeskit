@extends('layouts.app')
@section('title', 'Audit Log')
@section('page_title', 'Audit Log')
@section('page_sub', 'Jejak aktivitas dan perubahan data sistem')

@section('content')
    <div class="page-head">
        <div><h1>Audit Log</h1><p>Seluruh aktivitas penting tercatat untuk keperluan audit dan keamanan.</p></div>
        <span class="badge badge-soft-primary align-self-start">{{ number_format($logs->total()) }} entri</span>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari aksi, deskripsi, atau pengguna..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="user" class="form-select">
                        <option value="">Semua pengguna</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected(request('user') == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="Dari tanggal"></div>
                <div class="col-6 col-lg-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="Sampai tanggal"></div>
                <div class="col-6 col-lg-1 d-grid"><button class="btn btn-primary"><i class="bi bi-funnel"></i></button></div>
                <div class="col-lg-1 d-grid"><a href="{{ route('admin.audit.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a></div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Deskripsi</th><th>IP</th><th class="text-end">Detail</th></tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    @php
                        $tone = match (true) {
                            str_starts_with($log->action, 'ticket.') => 'primary',
                            str_starts_with($log->action, 'auth.') => 'info',
                            str_starts_with($log->action, 'user.'), str_starts_with($log->action, 'technician.') => 'warning',
                            str_contains($log->action, 'deleted'), str_contains($log->action, 'cancelled') => 'danger',
                            default => 'secondary',
                        };
                    @endphp
                    <tr>
                        <td class="muted" style="white-space:nowrap;">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>
                            <div class="fw-semibold" style="font-size:.84rem;">{{ $log->user?->name ?? 'Sistem' }}</div>
                        </td>
                        <td><span class="badge badge-soft-{{ $tone }}">{{ $log->action }}</span></td>
                        <td style="max-width:420px;">{{ $log->description }}</td>
                        <td class="muted">{{ $log->ip_address ?: '-' }}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#log-{{ $log->id }}" aria-expanded="false">
                                <i class="bi bi-code-square"></i>
                            </button>
                        </td>
                    </tr>
                    <tr class="collapse" id="log-{{ $log->id }}">
                        <td colspan="6" class="bg-light">
                            <div class="row g-3" style="font-size:.76rem;">
                                <div class="col-md-6">
                                    <div class="fw-semibold mb-1">Metadata</div>
                                    <div class="muted">Model: {{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '-' }}</div>
                                    <div class="muted">User agent: {{ \Illuminate\Support\Str::limit($log->user_agent, 120) ?: '-' }}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="fw-semibold mb-1">Properti</div>
                                    <pre class="mb-0 p-2 bg-white border rounded" style="font-size:.72rem;max-height:160px;overflow:auto;">{{ $log->properties ? json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-' }}</pre>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-clock-history"></i>Tidak ada catatan audit sesuai filter.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $logs->links() }}</div>
    </div>
@endsection
