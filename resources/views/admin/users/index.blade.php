@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('page_title', 'Kelola Pengguna')
@section('page_sub', 'Akun admin dan pengguna layanan')

@section('content')
    <div class="page-head">
        <div><h1>Pengguna</h1><p>Kelola akun pengguna dan administrator helpdesk.</p></div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Tambah Pengguna</a>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari nama atau email..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">Semua role</option>
                        <option value="user" @selected(request('role') === 'user')>Pengguna</option>
                        <option value="admin" @selected(request('role') === 'admin')>Administrator</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-light w-100">Filter</button></div>
                <div class="col-md-2"><a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary w-100">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Tiket</th><th>Status</th><th>Terdaftar</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span style="width:34px;height:34px;border-radius:50%;background:#eef2ff;color:#4338ca;display:grid;place-items:center;font-size:.7rem;font-weight:700;">{{ $user->initials() }}</span>
                                <div><div class="fw-semibold">{{ $user->name }}</div><div class="muted">{{ $user->phone ?: '-' }}</div></div>
                            </div>
                        </td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge badge-soft-{{ $user->role === 'admin' ? 'danger' : 'info' }}">{{ $user->roleLabel() }}</span></td>
                        <td class="fw-semibold">{{ $user->tickets_count }}</td>
                        <td><span class="badge badge-soft-{{ $user->is_active ? 'success' : 'secondary' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="muted">{{ $user->created_at?->format('d/m/Y') }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-light" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.users.toggle', $user) }}" method="POST" class="m-0">
                                    @csrf
                                    <button class="btn btn-sm btn-light" data-bs-toggle="tooltip" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="bi bi-power"></i></button>
                                </form>
                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="m-0" data-confirm="Akun {{ $user->name }} akan dihapus permanen." data-confirm-title="Hapus pengguna">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-people"></i>Tidak ada pengguna.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $users->links() }}</div>
    </div>
@endsection
