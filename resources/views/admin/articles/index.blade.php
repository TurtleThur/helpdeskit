@extends('layouts.app')
@section('title', 'FAQ & Knowledge Base')
@section('page_title', 'FAQ & Knowledge Base')
@section('page_sub', 'Sumber jawaban chatbot')

@section('content')
    <div class="page-head">
        <div><h1>FAQ & Knowledge Base</h1><p>Chatbot hanya menjawab berdasarkan artikel aktif di sini.</p></div>
        <a href="{{ route('admin.articles.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Tambah FAQ</a>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form class="row g-2" method="GET">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari judul, pertanyaan, keyword..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2"><button class="btn btn-light flex-grow-1">Filter</button><a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Judul / Pertanyaan</th><th>Kategori</th><th>Keyword</th><th>Dilihat</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($articles as $article)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $article->title }}</div>
                            <div class="muted text-truncate" style="max-width:380px;">{{ $article->question }}</div>
                        </td>
                        <td>{{ $article->category?->name ?? '-' }}</td>
                        <td class="muted" style="max-width:220px;">{{ str($article->keywords)->limit(50) }}</td>
                        <td>{{ $article->views }}</td>
                        <td><span class="badge badge-soft-{{ $article->is_active ? 'success' : 'secondary' }}">{{ $article->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.articles.edit', $article) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.articles.destroy', $article) }}" method="POST" class="m-0" data-confirm="Hapus FAQ {{ $article->title }}?" data-confirm-title="Hapus FAQ">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-journal-x"></i>Belum ada FAQ.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $articles->links() }}</div>
    </div>
@endsection
