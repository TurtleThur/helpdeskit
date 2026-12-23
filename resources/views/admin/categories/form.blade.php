@extends('layouts.app')
@section('title', $category->exists ? 'Edit Kategori' : 'Tambah Kategori')

@section('content')
    <div class="page-head">
        <div><h1>{{ $category->exists ? 'Edit Kategori' : 'Tambah Kategori' }}</h1><p>Atur nama, ikon, warna, dan SLA kategori.</p></div>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Nama kategori</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $category->name) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">SLA (jam)</label>
                                <input type="number" name="sla_hours" min="1" max="720" class="form-control" value="{{ old('sla_hours', $category->sla_hours ?? 24) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ikon Bootstrap</label>
                                <input type="text" name="icon" class="form-control" value="{{ old('icon', $category->icon ?? 'bi-tag') }}" placeholder="bi-wifi">
                                <div class="form-text">Contoh: bi-wifi, bi-printer, bi-pc-display.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warna</label>
                                <select name="color" class="form-select">
                                    @foreach(['primary' => 'Biru', 'success' => 'Hijau', 'warning' => 'Kuning', 'danger' => 'Merah', 'info' => 'Cyan', 'secondary' => 'Abu', 'dark' => 'Gelap'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('color', $category->color) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="description" rows="4" class="form-control">{{ old('description', $category->description) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" @checked(old('is_active', $category->is_active ?? true))>
                            <label class="form-check-label" for="isActive">Kategori aktif</label>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-primary">Simpan Kategori</button>
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-light">Batal</a>
                </div>
            </div>
        </div>
    </form>
@endsection
