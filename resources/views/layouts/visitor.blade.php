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
@include('partials.navbar')

@hasSection('penuh')
    <main class="penuh">@yield('penuh')</main>
@else
    <main class="vwrap">@yield('content')</main>
@endif

@if (session('peran') === 'visitor')
    <div data-status="{{ route('visitor.status') }}" data-tanda="{{ \App\Http\Controllers\Visitor\BerandaController::tanda((int) session('uid')) }}" hidden></div>
@endif
@include('partials.footer-publik')
@unless (session('peran'))
    @include('partials.modal-masuk')
@endunless
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
@include('partials.muat-ulang')
</body>
</html>
