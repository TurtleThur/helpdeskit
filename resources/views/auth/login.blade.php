@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
    <h1 class="h3 fw-bold mb-1" style="letter-spacing:-.03em;">Selamat datang kembali</h1>
    <p class="text-muted mb-4" style="font-size:.86rem;">Masuk untuk mengelola atau memantau laporan Anda.</p>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required autofocus>
            </div>
            @error('email')<div class="text-danger mt-1" style="font-size:.76rem;">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="••••••••" required>
                <button class="btn btn-outline-secondary" type="button" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')<div class="text-danger mt-1" style="font-size:.76rem;">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember" style="font-size:.8rem;">Ingat saya</label>
            </div>
            <span class="text-muted" style="font-size:.74rem;">Lupa password? Hubungi admin</span>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
    </form>

    <div class="text-center text-muted my-3" style="font-size:.74rem;">Akun hanya dibuat oleh administrator. Hubungi admin helpdesk untuk mendapatkan akun.</div>

    <div class="border-top pt-3">
        <div class="text-muted mb-2" style="font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;">Akun demo (klik untuk mengisi)</div>
        <div class="row g-2">
            <div class="col-12"><div class="demo-account" data-demo-email="admin@helpdesk.test" data-demo-password="password123"><strong>Admin</strong> · admin@helpdesk.test</div></div>
            <div class="col-12"><div class="demo-account" data-demo-email="andi@helpdesk.test" data-demo-password="password123"><strong>Teknisi</strong> · andi@helpdesk.test</div></div>
            <div class="col-12"><div class="demo-account" data-demo-email="budi@helpdesk.test" data-demo-password="password123"><strong>User</strong> · budi@helpdesk.test</div></div>
        </div>
        <div class="text-muted mt-2" style="font-size:.7rem;">Semua akun demo menggunakan password <code>password123</code>.</div>
    </div>
@endsection
