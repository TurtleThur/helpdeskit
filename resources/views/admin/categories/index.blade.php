@extends('layouts.app')
@section('title', 'Kategori')
@section('page_title', 'Kategori Permasalahan')
@section('page_sub', 'Klasifikasi tiket dan keahlian teknisi')

@section('content')
    <div class="page-head">
        <div><h1>Kategori</h1><p>Kategori digunakan untuk mencocokkan tiket dengan keahlian teknisi.</p></div>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Tambah Kategori</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Kategori</th><th>SLA</th><th>Tiket</th><th>Teknisi</th><th>FAQ</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="stat-icon soft-{{ $category->color }}" style="width:36px;height:36px;font-size:.95rem;margin:0;"><i class="bi {{ $category->icon }}"></i></span>
                                <div><div class="fw-semibold">{{ $category->name }}</div><div class="muted text-truncate" style="max-width:320px;">{{ $category->description }}</div></div>
                            </div>
                        </td>
                        <td>{{ $category->sla_hours }} jam</td>
                        <td class="fw-semibold">{{ $category->tickets_count }}</td>
                        <td>{{ $category->technicians_count }}</td>
                        <td>{{ $category->articles_count }}</td>
                        <td><span class="badge badge-soft-{{ $category->is_active ? 'success' : 'secondary' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="m-0" data-confirm="Hapus kategori {{ $category->name }}?" data-confirm-title="Hapus kategori">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-tags"></i>Belum ada kategori.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $categories->links() }}</div>
    </div>
@endsection
