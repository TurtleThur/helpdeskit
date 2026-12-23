@extends('layouts.app')
@section('title', $technician->exists ? 'Edit Teknisi' : 'Tambah Teknisi')

@section('content')
    <div class="page-head">
        <div><h1>{{ $technician->exists ? 'Edit Teknisi' : 'Tambah Teknisi' }}</h1><p>Spesialisasi dipakai oleh algoritma penugasan otomatis.</p></div>
        <a href="{{ route('admin.technicians.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    <form method="POST" action="{{ $technician->exists ? route('admin.technicians.update', $technician) : route('admin.technicians.store') }}">
        @csrf
        @if($technician->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header">Akun Teknisi</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Nama lengkap</label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                            @if($technician->exists)
                                <div class="col-md-4"><label class="form-label">Kode teknisi (otomatis)</label><input type="text" class="form-control" value="{{ $technician->employee_code }}" readonly disabled></div>
                            @endif
                            <div class="col-md-4"><label class="form-label">No. telepon</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                            <div class="col-md-6"><label class="form-label">Password {{ $technician->exists ? '(kosongkan jika tetap)' : '' }}</label><input type="password" name="password" class="form-control" {{ $technician->exists ? '' : 'required' }}></div>
                            <div class="col-md-6"><label class="form-label">Konfirmasi password</label><input type="password" name="password_confirmation" class="form-control"></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Spesialisasi (boleh lebih dari satu)</div>
                    <div class="card-body">
                        <p class="text-muted" style="font-size:.78rem;">Teknisi hanya menerima tiket dari kategori yang dicentang. Pilih minimal satu.</p>
                        <div class="row g-2">
                            @foreach($categories as $category)
                                <div class="col-md-6">
                                    <label class="d-flex align-items-center gap-2 p-2 border rounded-3" style="cursor:pointer;">
                                        <input type="checkbox" name="categories[]" value="{{ $category->id }}" class="form-check-input mt-0" @checked(in_array($category->id, old('categories', $selected)))>
                                        <span class="stat-icon soft-{{ $category->color }}" style="width:28px;height:28px;margin:0;font-size:.75rem;"><i class="bi {{ $category->icon }}"></i></span>
                                        <span style="font-size:.82rem;">{{ $category->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header">Kapasitas & Status</div>
                    <div class="card-body">
                        <label class="form-label">Maksimal tiket aktif</label>
                        <input type="number" name="max_active_tickets" min="1" max="{{ config('helpdesk.max_active_tickets') }}" class="form-control mb-2" value="{{ old('max_active_tickets', $technician->max_active_tickets ?? config('helpdesk.max_active_tickets')) }}" required>
                        <p class="text-muted" style="font-size:.76rem;">Teknisi tidak menerima tiket baru jika beban aktif mencapai batas ini.</p>
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" @checked(old('is_active', $user->is_active ?? true))>
                            <label class="form-check-label" for="isActive">Akun aktif</label>
                        </div>
                    </div>
                </div>
                <div class="alert alert-info" style="font-size:.76rem;">
                    <i class="bi bi-info-circle me-1"></i>
                    @if($technician->exists)
                        Jadwal kerja dapat diatur di menu <a href="{{ route('admin.schedules.index', ['technician' => $technician->id]) }}" class="fw-semibold">Jadwal Kerja</a>.
                    @else
                        Kode teknisi dibuat otomatis. Teknisi baru berstatus <strong>Belum Terjadwal</strong> dan tidak menerima tiket sampai shift diatur di menu Jadwal Kerja.
                    @endif
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary">Simpan Teknisi</button>
                    <a href="{{ route('admin.technicians.index') }}" class="btn btn-light">Batal</a>
                </div>
            </div>
        </div>
    </form>
@endsection
