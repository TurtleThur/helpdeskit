@extends('layouts.app')
@section('title', 'Buat Tiket')
@section('page_title', 'Buat Tiket Baru')
@section('page_sub', 'Jelaskan kendala sedetail mungkin')

@section('content')
    <div class="page-head">
        <div><h1>Buat Tiket Baru</h1><p>Tiket akan otomatis ditugaskan ke teknisi yang sesuai jadwal, keahlian, dan kapasitas.</p></div>
        <a href="{{ route('user.tickets.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    <form method="POST" action="{{ route('user.tickets.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">Detail Kendala</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Judul masalah <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" maxlength="180" placeholder="Contoh: WiFi lantai 2 sering terputus" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Pilih kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Prioritas <span class="text-danger">*</span></label>
                                <select name="priority" class="form-select" required>
                                    @foreach($priorities as $value => $label)
                                        <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Pilih "Mendesak" hanya jika pekerjaan Anda benar-benar terhenti.</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi masalah <span class="text-danger">*</span></label>
                            <textarea name="description" rows="7" class="form-control" placeholder="Jelaskan kronologi, pesan error, perangkat yang terdampak, dan langkah yang sudah dicoba..." required>{{ old('description') }}</textarea>
                        </div>
                        <div>
                            <label class="form-label" for="ticketFiles">Lampiran <span class="text-muted fw-normal">(opsional, maks. 3 berkas)</span></label>
                            <input type="file" id="ticketFiles" name="files[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" data-file-preview="#ticketFilePreview" data-max-files="3" data-max-size="5242880">
                            <div class="form-text">Gambar/dokumen maksimal 5 MB per berkas. Anda dapat melihat pratinjau dan menghapus berkas sebelum mengirim.</div>
                            <div class="file-preview-list" id="ticketFilePreview"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="stat-icon soft-primary mb-3"><i class="bi bi-stars"></i></div>
                        <h6 class="fw-bold">Tips agar cepat ditangani</h6>
                        <ul class="text-muted ps-3 mb-0" style="font-size:.8rem;">
                            <li class="mb-1">Tulis judul singkat dan spesifik.</li>
                            <li class="mb-1">Sertakan pesan error atau foto layar.</li>
                            <li class="mb-1">Sebutkan lokasi/perangkat.</li>
                            <li>Pilih kategori yang paling sesuai.</li>
                        </ul>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body d-grid gap-2">
                        <button class="btn btn-primary"><i class="bi bi-send me-1"></i> Kirim Tiket</button>
                        <a href="{{ route('user.chatbot.index') }}" class="btn btn-light"><i class="bi bi-robot me-1"></i> Coba Chatbot Dulu</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
