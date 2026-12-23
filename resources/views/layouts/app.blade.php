<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
    @stack('head')
</head>
<body class="app-body">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="logo"><i class="bi bi-headset"></i></div>
            <div>
                <small>Service Desk</small>
                <strong>Helpdesk IT</strong>
            </div>
        </div>

        <div class="sidebar-section">Menu Utama</div>
        <nav class="sidebar-nav">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="{{ route('admin.tickets.index') }}" class="{{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">
                    <i class="bi bi-ticket-perforated"></i> Semua Tiket
                    @php
                        $waiting = \Illuminate\Support\Facades\Cache::remember(
                            'sidebar.waiting_tickets',
                            config('helpdesk.sidebar_cache_seconds'),
                            fn () => \App\Models\Ticket::where('status', 'waiting_assignment')->count()
                        );
                    @endphp
                    @if($waiting)<span class="nav-badge">{{ $waiting }}</span>@endif
                </a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="bi bi-people"></i> Pengguna</a>
                <a href="{{ route('admin.technicians.index') }}" class="{{ request()->routeIs('admin.technicians.*') ? 'active' : '' }}"><i class="bi bi-person-gear"></i> Teknisi</a>
                <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"><i class="bi bi-tags"></i> Kategori</a>
                <a href="{{ route('admin.schedules.index') }}" class="{{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}"><i class="bi bi-calendar-week"></i> Jadwal Kerja</a>
                <a href="{{ route('admin.articles.index') }}" class="{{ request()->routeIs('admin.articles.*') ? 'active' : '' }}"><i class="bi bi-journal-text"></i> FAQ & Knowledge</a>
                <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"><i class="bi bi-bar-chart-line"></i> Laporan</a>
                <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}"><i class="bi bi-clock-history"></i> Audit Log</a>
            @elseif(auth()->user()->isTechnician())
                <a href="{{ route('technician.dashboard') }}" class="{{ request()->routeIs('technician.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="{{ route('technician.tickets.index') }}" class="{{ request()->routeIs('technician.tickets.*') ? 'active' : '' }}">
                    <i class="bi bi-wrench-adjustable"></i> Tiket Saya
                    @php($activeCount = auth()->user()->technician?->activeTickets()->count())
                    @if($activeCount)<span class="nav-badge">{{ $activeCount }}</span>@endif
                </a>
            @else
                <a href="{{ route('user.dashboard') }}" class="{{ request()->routeIs('user.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="{{ route('user.tickets.index') }}" class="{{ request()->routeIs('user.tickets.*') && ! request()->routeIs('user.tickets.create') ? 'active' : '' }}"><i class="bi bi-ticket-perforated"></i> Tiket Saya</a>
                <a href="{{ route('user.tickets.create') }}" class="{{ request()->routeIs('user.tickets.create') ? 'active' : '' }}"><i class="bi bi-plus-circle"></i> Buat Tiket</a>
                <a href="{{ route('user.chatbot.index') }}" class="{{ request()->routeIs('user.chatbot.*') ? 'active' : '' }}"><i class="bi bi-robot"></i> Chatbot</a>
            @endif
        </nav>

        <div class="sidebar-section">Akun</div>
        <nav class="sidebar-nav">
            <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}"><i class="bi bi-bell"></i> Notifikasi</a>
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}"><i class="bi bi-person-circle"></i> Profil Saya</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="border-0 bg-transparent w-100 text-start sidebar-nav-link" style="display:flex;align-items:center;gap:.7rem;padding:.66rem .8rem;border-radius:10px;color:#b6c2d6;font-weight:500;font-size:.88rem;">
                    <i class="bi bi-box-arrow-left"></i> Keluar
                </button>
            </form>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-user">
                <div class="avatar">{{ auth()->user()->initials() }}</div>
                <div class="flex-grow-1 min-w-0">
                    <div class="text-truncate" style="font-size:.82rem;font-weight:600;">{{ auth()->user()->name }}</div>
                    <small>{{ auth()->user()->roleLabel() }}</small>
                </div>
            </div>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main-area">
        <header class="topbar">
            <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Buka menu"><i class="bi bi-list"></i></button>
            <div>
                <h2 class="page-title">@yield('page_title', 'Dashboard')</h2>
                <div class="page-sub">@yield('page_sub', now()->translatedFormat('l, d F Y'))</div>
            </div>

            <div class="topbar-actions">
                @php($unreadNotifications = auth()->user()->helpdeskNotifications()->where('is_read', false)->count())
                <div class="d-none d-md-flex align-items-center me-1">
                    <span class="badge badge-soft-primary"><i class="bi bi-clock me-1"></i>{{ now()->format('H:i') }} WIB</span>
                </div>
                <div class="dropdown">
                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifikasi">
                        <i class="bi bi-bell"></i>
                        <span class="dot {{ $unreadNotifications ? '' : 'd-none' }}" id="notificationBadge">{{ $unreadNotifications }}</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notif-menu">
                        <div class="notif-head">
                            <span>Notifikasi</span>
                            <form action="{{ route('notifications.read-all') }}" method="POST">
                                @csrf
                                <button class="btn btn-sm btn-link p-0 text-decoration-none" style="font-size:.72rem;">Tandai semua dibaca</button>
                            </form>
                        </div>
                        <div class="notif-list" id="notificationList"></div>
                        <div class="text-center text-muted p-3 d-none" id="notificationEmpty" style="font-size:.78rem;">Belum ada notifikasi.</div>
                        <div class="border-top text-center p-2">
                            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-link text-decoration-none" style="font-size:.76rem;">Lihat semua notifikasi</a>
                        </div>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="border-0 bg-transparent d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <span class="avatar" style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;display:grid;place-items:center;font-weight:700;font-size:.75rem;">{{ auth()->user()->initials() }}</span>
                        <span class="d-none d-md-block text-start">
                            <span class="d-block fw-semibold" style="font-size:.82rem;">{{ auth()->user()->name }}</span>
                            <small class="text-muted" style="font-size:.7rem;">{{ auth()->user()->roleLabel() }}</small>
                        </span>
                        <i class="bi bi-chevron-down text-muted" style="font-size:.7rem;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> Profil</a></li>
                        <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell"></i> Notifikasi</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="content-wrap">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                        <i class="bi bi-check-circle-fill mt-1"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong class="d-block mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa input berikut:</strong>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmTitle">Konfirmasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="confirmMessage">Apakah Anda yakin?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="confirmOk">Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer"></div>

<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/pusher.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-echo.js') }}"></script>
<script>
    window.HelpdeskConfig = {
        userId: {{ auth()->id() }},
        pollInterval: {{ (int) config('helpdesk.poll_interval', 5) }},
        autoRefresh: {{ request()->routeIs('admin.dashboard', 'admin.tickets.index', 'admin.tickets.show', 'admin.technicians.index', 'technician.dashboard', 'technician.tickets.index', 'technician.tickets.show', 'user.dashboard', 'user.tickets.index', 'user.tickets.show', 'notifications.index') ? 'true' : 'false' }},
        refreshOnAnyNotification: {{ request()->routeIs('notifications.index') ? 'true' : 'false' }},
        notificationFeedUrl: @json(route('notifications.feed')),
        notificationReadUrl: @json(route('notifications.read', ['notification' => '__ID__'])),
        reverbKey: @json(config('broadcasting.connections.reverb.key')),
        reverbHost: @json(request()->getHost()),
        reverbPort: @json(config('broadcasting.connections.reverb.options.port', 8080)),
        reverbScheme: @json(config('broadcasting.connections.reverb.options.scheme', 'http')),
    };
</script>
<script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
