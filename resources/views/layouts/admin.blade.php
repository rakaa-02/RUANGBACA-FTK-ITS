<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Ruang Baca FTK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="app">
    <aside class="side">
        @php($rumah = \App\Http\Middleware\PeranMiddleware::dashboard(session('peran')))
        <a href="{{ route($rumah) }}" class="side-brand">
            <img src="{{ asset('img/logo.svg') }}" alt="Logo">
            <b>Ruang Baca<br>FTK</b>
        </a>

        <nav class="side-nav">
            <a href="{{ route($rumah) }}" class="{{ request()->routeIs($rumah) ? 'on' : '' }}">@include('partials.icons', ['nama' => 'dashboard']) Dashboard</a>
            <a href="{{ route('admin.buku.index') }}" class="{{ request()->routeIs('admin.buku.*') ? 'on' : '' }}">@include('partials.icons', ['nama' => 'buku']) {{ session('peran') === 'admin' ? 'Pendataan Buku' : 'Daftar Buku' }}</a>
            <a href="{{ route('admin.permintaan.index') }}" class="{{ request()->routeIs('admin.permintaan.*') ? 'on' : '' }}">@include('partials.icons', ['nama' => 'cek']) Permintaan Pinjam</a>
            <a href="{{ route('admin.peminjaman.index') }}" class="{{ request()->routeIs('admin.peminjaman.*') ? 'on' : '' }}">@include('partials.icons', ['nama' => 'pinjam']) Peminjaman</a>
            <a href="{{ route('admin.dipinjam') }}" class="{{ request()->routeIs('admin.dipinjam*', 'admin.peminjam.*') ? 'on' : '' }}">@include('partials.icons', ['nama' => 'jam']) Buku Dipinjam</a>
            <a href="{{ route('admin.anggota.index') }}" class="{{ request()->routeIs('admin.anggota.*') ? 'on' : '' }}">@include('partials.icons', ['nama' => 'tumpuk']) Akun Mahasiswa</a>
            @if (session('peran') === 'admin')
                <a href="{{ route('admin.pengelola.index') }}" class="{{ request()->routeIs('admin.pengelola.*') ? 'on' : '' }}">@include('partials.icons', ['nama' => 'orang']) Admin &amp; Petugas</a>
            @endif
        </nav>

        <div class="side-foot">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">@include('partials.icons', ['nama' => 'pintu']) Logout</button>
            </form>
        </div>
    </aside>

    <div class="scrim" data-tutup-menu></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="menu-btn" aria-label="Buka menu" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="judul">
                <h1>@yield('heading')</h1>
                @hasSection('lead')<p class="sub">@yield('lead')</p>@endif
            </div>
            <div class="who">Halo, {{ session('nama') }}</div>
            <div class="notif" data-tarik="{{ route('admin.notifikasi.tarik') }}" data-baca="{{ route('admin.notifikasi.baca') }}" data-token="{{ csrf_token() }}" data-tanda="{{ \App\Http\Controllers\Admin\NotifikasiController::tanda() }}">
                <button type="button" class="notif-tombol" aria-label="Notifikasi" aria-expanded="false" aria-controls="notif-panel">
                    @include('partials.icons', ['nama' => 'lonceng'])<span class="notif-badge" hidden></span>
                </button>
                <div class="notif-panel" id="notif-panel" hidden>
                    <div class="notif-kepala"><b>Notifikasi</b><button type="button" data-baca-semua>Tandai semua dibaca</button></div>
                    <ul class="notif-daftar"><li class="notif-kosong">Memuat…</li></ul>
                </div>
            </div>
            <div class="toasts" aria-live="polite" data-semua="{{ route('admin.permintaan.index') }}"></div>
        </header>

        <div class="content">
            @if (session('sukses'))<div class="alert sukses">{{ session('sukses') }}</div>@endif
            @if (session('galat'))<div class="alert galat">{{ session('galat') }}</div>@endif

            @yield('content')
        </div>

        @include('partials.footer')
    </div>
</div>
<script src="{{ asset('js/notifikasi.js') }}?v={{ filemtime(public_path('js/notifikasi.js')) }}" defer></script>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
@stack('scripts')
@include('partials.muat-ulang')
</body>
</html>
