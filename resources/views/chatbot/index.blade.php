@extends('layouts.app')
@section('title', 'Chatbot Helpdesk')
@section('page_title', 'Asisten Chatbot')
@section('page_sub', 'Dapatkan solusi mandiri dari knowledge base')

@section('content')
    @php
        $badge = ['active' => 'success', 'resolved' => 'primary', 'escalated' => 'warning', 'closed' => 'secondary'];
        $label = ['active' => 'Aktif', 'resolved' => 'Selesai', 'escalated' => 'Dieskalasi', 'closed' => 'Ditutup'];
    @endphp

    <div class="page-head">
        <div><h1>Chatbot Helpdesk</h1><p>Tanyakan kendala Anda. Chatbot hanya menjawab berdasarkan FAQ yang tersedia.</p></div>
        <form action="{{ route('user.chatbot.start') }}" method="POST">
            @csrf
            <button class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Mulai Percakapan Baru</button>
        </form>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-chat-square-text me-1 text-primary"></i> Riwayat Percakapan</span></div>
                <div class="list-group list-group-flush">
                    @forelse($sessions as $session)
                        <a href="{{ route('user.chatbot.show', $session) }}" class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold" style="font-size:.85rem;">
                                        Sesi #{{ $session->id }}
                                        @if($session->category)
                                            <span class="muted fw-normal">· {{ $session->category->name }}</span>
                                        @endif
                                    </div>
                                    <div class="muted mt-1">{{ $session->created_at?->translatedFormat('d M Y H:i') }}</div>
                                    @if($session->ticket)
                                        <div class="mt-1"><span class="badge badge-soft-info">{{ $session->ticket->ticket_number }}</span></div>
                                    @endif
                                </div>
                                <span class="badge badge-soft-{{ $badge[$session->status] ?? 'secondary' }}">{{ $label[$session->status] ?? $session->status }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="empty-state"><i class="bi bi-robot"></i>Belum ada percakapan.<br>Mulai sesi baru untuk berkonsultasi.</div>
                    @endforelse
                </div>
                @if($sessions->hasPages())
                    <div class="card-body py-2">{{ $sessions->links() }}</div>
                @endif
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center py-5">
                    <div class="stat-icon soft-primary mb-3" style="width:72px;height:72px;font-size:1.9rem;"><i class="bi bi-robot"></i></div>
                    <h4 class="fw-bold">Halo! Saya Asisten Helpdesk 🤖</h4>
                    <p class="text-muted mb-4" style="max-width:460px;">
                        Saya dapat membantu mencari solusi dari FAQ internal, seperti masalah login, jaringan, printer, email, dan perangkat.
                        Jika belum terselesaikan, saya bantu buatkan tiket untuk teknisi.
                    </p>
                    <div class="row g-2 w-100" style="max-width:520px;">
                        <div class="col-6"><div class="p-3 rounded-3 border bg-white text-start" style="font-size:.8rem;"><i class="bi bi-key text-primary me-1"></i> Tidak bisa login</div></div>
                        <div class="col-6"><div class="p-3 rounded-3 border bg-white text-start" style="font-size:.8rem;"><i class="bi bi-wifi text-primary me-1"></i> WiFi terputus</div></div>
                        <div class="col-6"><div class="p-3 rounded-3 border bg-white text-start" style="font-size:.8rem;"><i class="bi bi-printer text-primary me-1"></i> Printer error</div></div>
                        <div class="col-6"><div class="p-3 rounded-3 border bg-white text-start" style="font-size:.8rem;"><i class="bi bi-envelope text-primary me-1"></i> Email tidak masuk</div></div>
                    </div>
                    <form action="{{ route('user.chatbot.start') }}" method="POST" class="mt-4">
                        @csrf
                        <button class="btn btn-primary btn-lg"><i class="bi bi-chat-dots me-1"></i> Mulai Sekarang</button>
                    </form>
                    <div class="muted mt-3" style="font-size:.74rem;"><i class="bi bi-shield-check me-1"></i>Chatbot tidak mengarang jawaban di luar knowledge base.</div>
                </div>
            </div>
        </div>
    </div>
@endsection
