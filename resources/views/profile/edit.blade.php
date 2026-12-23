@extends('layouts.app')
@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')
@section('page_sub', 'Kelola informasi akun dan keamanan')

@section('content')
    <div class="page-head">
        <div><h1>Profil Saya</h1><p>Perbarui data kontak dan password akun Anda.</p></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <div style="width:82px;height:82px;border-radius:50%;margin:0 auto 12px;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;display:grid;place-items:center;font-size:1.5rem;font-weight:700;">
                        {{ $user->initials() }}
                    </div>
                    <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
                    <div class="muted mb-2">{{ $user->email }}</div>
                    <span class="badge badge-soft-primary">{{ $user->roleLabel() }}</span>
                    <span class="badge badge-soft-{{ $user->is_active ? 'success' : 'secondary' }}">{{ $user->is_active ? 'Akun Aktif' : 'Nonaktif' }}</span>
                    <hr>
                    <div class="row g-2 text-start" style="font-size:.8rem;">
                        <div class="col-6"><div class="muted">Telepon</div><div class="fw-semibold">{{ $user->phone ?: '-' }}</div></div>
                        <div class="col-6"><div class="muted">Terdaftar</div><div class="fw-semibold">{{ $user->created_at?->format('d/m/Y') }}</div></div>
                        <div class="col-6"><div class="muted">Login terakhir</div><div class="fw-semibold">{{ $user->last_login_at?->diffForHumans() ?? '-' }}</div></div>
                        <div class="col-6"><div class="muted">ID</div><div class="fw-semibold">#{{ $user->id }}</div></div>
                    </div>
                    @if($user->technician)
                        <hr>
                        <div class="text-start" style="font-size:.8rem;">
                            <div class="muted">Kode teknisi</div>
                            <div class="fw-semibold">{{ $user->technician->employee_code }}</div>
                            <div class="muted mt-2">Keahlian</div>
                            <div class="fw-semibold">{{ $user->technician->skillNames() ?: '-' }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-person me-1 text-primary"></i> Informasi Akun</span></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" maxlength="100" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" maxlength="150" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nomor telepon</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" maxlength="30" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" value="{{ $user->roleLabel() }}" disabled>
                                <div class="form-text">Role hanya dapat diubah oleh administrator.</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><span><i class="bi bi-shield-lock me-1 text-primary"></i> Ubah Password</span></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Password saat ini <span class="text-danger">*</span></label>
                                <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password baru <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" autocomplete="new-password" required>
                                <div class="form-text">Minimal 8 karakter, mengandung huruf dan angka.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Konfirmasi password baru <span class="text-danger">*</span></label>
                                <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-warning"><i class="bi bi-key me-1"></i> Ubah Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
