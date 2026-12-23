<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · Layanan Helpdesk IT</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body>
<div class="hero">
    <div class="container">
        <nav class="navbar navbar-expand-lg">
            <a class="navbar-brand text-white d-flex align-items-center gap-2" href="{{ route('home') }}">
                <span class="d-grid" style="width:40px;height:40px;border-radius:11px;background:linear-gradient(135deg,#4f46e5,#7c3aed);place-items:center;"><i class="bi bi-headset"></i></span>
                <span class="fw-bold">Helpdesk IT</span>
            </a>
            <div class="ms-auto d-flex gap-2">
                @auth
                    <a href="{{ auth()->user()->dashboardRoute() }}" class="btn btn-primary">Ke Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-light">Masuk</a>
                @endauth
            </div>
        </nav>

        <div class="row align-items-center py-5" style="min-height:calc(100vh - 180px);">
            <div class="col-lg-6 py-4">
                <span class="badge mb-3" style="background:rgba(99,102,241,.18);color:#c7d2fe;border:1px solid rgba(199,210,254,.22);">Sistem Layanan Helpdesk Berbasis Web</span>
                <h1 class="display-4 mb-3">Laporkan kendala IT.<br><span style="background:linear-gradient(90deg,#a5b4fc,#c4b5fd);-webkit-background-clip:text;background-clip:text;color:transparent;">Kami carikan teknisi terbaik.</span></h1>
                <p class="lead mb-4">Chatbot memberikan solusi awal, tiket dibagikan otomatis secara adil berdasarkan jam kerja, keahlian, dan beban teknisi. Pantau progres dan berkomunikasi langsung hingga selesai.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem</a>
                </div>
                <p class="mt-3 mb-0" style="color:#94a3b8;font-size:.8rem;">Akun dibuat oleh administrator. Hubungi admin jika belum memiliki akun.</p>
                <div class="d-flex flex-wrap gap-4 mt-4" style="color:#94a3b8;font-size:.8rem;">
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i>Auto assignment</span>
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i>Chat real-time</span>
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i>Laporan PDF/Excel</span>
                </div>
            </div>
            <div class="col-lg-6 py-4">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="feature-card"><i class="bi bi-robot"></i><h6>Chatbot FAQ</h6><p>Menjawab dari knowledge base, tidak mengarang saat informasi tidak tersedia.</p></div></div>
                    <div class="col-sm-6"><div class="feature-card"><i class="bi bi-diagram-3"></i><h6>Pembagian Adil</h6><p>Filter jadwal, spesialisasi, dan kapasitas; prioritaskan jumlah penugasan paling sedikit.</p></div></div>
                    <div class="col-sm-6"><div class="feature-card"><i class="bi bi-chat-square-dots"></i><h6>Live Chat</h6><p>Ruang percakapan per tiket dengan lampiran dan status dibaca.</p></div></div>
                    <div class="col-sm-6"><div class="feature-card"><i class="bi bi-bar-chart-line"></i><h6>Laporan Kinerja</h6><p>Respons, penyelesaian, transfer tiket, dan rating teknisi.</p></div></div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
