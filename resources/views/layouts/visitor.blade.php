<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') — Ruang Baca FTK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="kolom">
<header class="vbar">
    <div class="vbar-in">
        <a class="vbar-brand" href="{{ route('beranda') }}" aria-label="Beranda Ruang Baca FTK">
            <img src="{{ asset('img/logo.svg') }}" alt="">
            <b>Ruang Baca FTK</b>
        </a>
        <span class="sp"></span>
        @if (session('peran') === 'visitor')
            <a class="vbar-link" href="{{ route('visitor.beranda') }}">Peminjaman Saya</a>
            <span class="nama">{{ session('nama') }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        @elseif (session('peran'))
            <a class="vbar-link" href="{{ route(\App\Http\Middleware\PeranMiddleware::dashboard(session('peran'))) }}">Dashboard</a>
        @else
            <a class="vbar-link" href="{{ request()->fullUrlWithQuery(['masuk' => 1]) }}" data-buka-masuk>Masuk</a>
        @endif
    </div>
</header>

<div class="vwrap">
    @yield('content')
</div>

@include('partials.footer')
@unless (session('peran'))
    @include('partials.modal-masuk')
@endunless
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
