@extends('layouts.app')
@section('title', 'Buat Tiket dari Chatbot')
@section('page_title', 'Buat Tiket dari Percakapan')
@section('page_sub', 'Tinjau ringkasan percakapan sebelum mengirim')

@section('content')
    <div class="page-head">
        <div><h1>Buat Tiket dari Percakapan</h1><p>Ringkasan percakapan chatbot akan disertakan sebagai deskripsi tiket.</p></div>
        <a href="{{ route('user.chatbot.show', $session) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Kembali ke Chat</a>
    </div>

    <form method="POST" action="{{ route('user.chatbot.ticket.store', $session) }}">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><span><i class="bi bi-ticket-perforated me-1 text-primary"></i> Detail Tiket</span></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Judul masalah <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control" value="{{ old('subject', $suggestedSubject) }}" maxlength="180" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Pilih kategori</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $session->category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Kategori membantu sistem memilih teknisi dengan keahlian yang sesuai.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi masalah <span class="text-danger">*</span></label>
                            <textarea name="description" rows="10" class="form-control" required>{{ old('description', $suggestedDescription) }}</textarea>
                            <div class="form-text">Anda dapat menyunting ringkasan agar teknisi lebih mudah memahami kendala.</div>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-success"><i class="bi bi-send me-1"></i> Kirim &amp; Buat Tiket</button>
                            <a href="{{ route('user.chatbot.show', $session) }}" class="btn btn-light">Batal</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header"><span><i class="bi bi-chat-left-text me-1 text-primary"></i> Ringkasan Percakapan</span></div>
                    <div class="card-body" style="max-height:340px;overflow-y:auto;font-size:.78rem;">
                        @foreach($session->messages as $message)
                            <div class="mb-2">
                                <span class="badge badge-soft-{{ $message->role === 'user' ? 'primary' : 'secondary' }}">{{ $message->role === 'user' ? 'Anda' : 'Bot' }}</span>
                                <div class="text-muted mt-1" style="white-space:pre-line;">{{ \Illuminate\Support\Str::limit($message->content, 240) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="stat-icon soft-success mb-2"><i class="bi bi-lightning-charge"></i></div>
                        <h6 class="fw-bold">Penugasan Otomatis</h6>
                        <p class="text-muted mb-0" style="font-size:.78rem;">
                            Setelah tiket dibuat, sistem langsung mencari teknisi yang sedang bertugas, memiliki keahlian kategori ini,
                            berstatus siap, online, dan belum melampaui kapasitas serta memiliki beban kerja paling seimbang.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
