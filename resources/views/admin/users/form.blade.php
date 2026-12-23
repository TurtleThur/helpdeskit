@extends('layouts.app')
@section('title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('page_title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('page_sub', 'Data akun dan hak akses')

@section('content')
    <div class="page-head">
        <div><h1>{{ $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1><p>Password minimal 8 karakter, kombinasi huruf dan angka.</p></div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if($user->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">Informasi Akun</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama lengkap</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. telepon</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <select name="role" class="form-select" required>
                                    <option value="user" @selected(old('role', $user->role) === 'user')>Pengguna</option>
                                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrator</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password {{ $user->exists ? '(kosongkan jika tetap)' : '' }}</label>
                                <input type="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }}>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Konfirmasi password</label>
                                <input type="password" name="password_confirmation" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">Status</div>
                    <div class="card-body">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" @checked(old('is_active', $user->is_active ?? true))>
                            <label class="form-check-label" for="isActive">Akun aktif</label>
                        </div>
                        <p class="text-muted mt-2 mb-0" style="font-size:.76rem;">Akun nonaktif tidak dapat login dan tidak menerima penugasan.</p>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light">Batal</a>
                </div>
            </div>
        </div>
    </form>
@endsection
