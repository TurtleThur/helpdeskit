@extends('layouts.app')
@section('title', $article->exists ? 'Edit FAQ' : 'Tambah FAQ')

@section('content')
    <div class="page-head">
        <div><h1>{{ $article->exists ? 'Edit FAQ' : 'Tambah FAQ' }}</h1><p>Semakin spesifik keyword, semakin akurat pencocokan chatbot.</p></div>
        <a href="{{ route('admin.articles.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
        @csrf
        @if($article->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label">Judul artikel</label><input type="text" name="title" class="form-control" value="{{ old('title', $article->title) }}" required></div>
                            <div class="col-md-4">
                                <label class="form-label">Kategori</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Tanpa kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $article->category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label">Pertanyaan pengguna</label><textarea name="question" rows="2" class="form-control" required>{{ old('question', $article->question) }}</textarea></div>
                            <div class="col-12"><label class="form-label">Jawaban / langkah penyelesaian</label><textarea name="answer" rows="8" class="form-control" required placeholder="1. Langkah pertama...&#10;2. Langkah kedua...">{{ old('answer', $article->answer) }}</textarea></div>
                            <div class="col-12">
                                <label class="form-label">Keyword pencarian</label>
                                <input type="text" name="keywords" class="form-control" value="{{ old('keywords', $article->keywords) }}" placeholder="wifi, internet, putus, lambat">
                                <div class="form-text">Pisahkan dengan koma. Kata kunci yang sama dengan keluhan pengguna menaikkan skor pencocokan.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" @checked(old('is_active', $article->is_active ?? true))>
                            <label class="form-check-label" for="isActive">Aktif untuk chatbot</label>
                        </div>
                        <p class="text-muted mt-2 mb-0" style="font-size:.76rem;">Artikel nonaktif tidak akan dipakai chatbot.</p>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-primary">Simpan FAQ</button>
                    <a href="{{ route('admin.articles.index') }}" class="btn btn-light">Batal</a>
                </div>
            </div>
        </div>
    </form>
@endsection
