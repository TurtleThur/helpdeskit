<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body>
<div class="auth-wrap">
    <section class="auth-side">
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
            <span class="logo d-grid" style="width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#4f46e5,#7c3aed);place-items:center;font-size:1.3rem;"><i class="bi bi-headset"></i></span>
            <span>
                <small class="d-block text-uppercase" style="color:#94a3b8;letter-spacing:.16em;font-size:.64rem;">Service Desk</small>
                <strong style="font-size:1.05rem;">Helpdesk IT</strong>
            </span>
        </a>

        <div>
            <span class="badge mb-3" style="background:rgba(99,102,241,.2);color:#c7d2fe;border:1px solid rgba(199,210,254,.2);">Sistem Layanan Terpadu</span>
            <h2>Kelola laporan IT lebih cepat, adil, dan terukur.</h2>
            <p class="mt-3 mb-4">Chatbot membantu menemukan solusi awal, tiket dibagikan otomatis ke teknisi yang tepat berdasarkan jadwal, keahlian, dan beban kerja.</p>
            <div class="auth-feature">
                <i class="bi bi-robot"></i>
                <div><strong>Chatbot knowledge base</strong><span>Solusi instan dari FAQ, eskalasi ke tiket bila belum selesai.</span></div>
            </div>
            <div class="auth-feature">
                <i class="bi bi-diagram-3"></i>
                <div><strong>Auto ticket assignment</strong><span>Transaksi dan row lock mencegah satu tiket diterima dua teknisi.</span></div>
            </div>
            <div class="auth-feature">
                <i class="bi bi-chat-square-dots"></i>
                <div><strong>Live chat & notifikasi</strong><span>Komunikasi real-time dengan fallback polling yang tetap andal.</span></div>
            </div>
        </div>

        <div style="color:#64748b;font-size:.72rem;">
            &copy; {{ date('Y') }} Helpdesk IT · Zona waktu Asia/Jakarta
        </div>
    </section>

    <section class="auth-main">
        <div class="auth-card">
            <div class="brand-mobile">
                <span class="d-grid" style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;place-items:center;"><i class="bi bi-headset"></i></span>
                Helpdesk IT
            </div>
            @yield('content')
        </div>
    </section>
</div>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/app.js') }}"></script>
</body>
</html>
