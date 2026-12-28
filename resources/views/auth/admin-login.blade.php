<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f1b3d">
    <title>Masuk Admin &amp; Petugas — Ruang Baca FTK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="login-bg">
    <form class="login-card" method="POST" action="{{ route('admin.login.proses') }}">
        @csrf
        <img class="logo" src="{{ asset('img/logo.svg') }}" alt="Logo Ruang Baca FTK">

        <h1>Masuk Admin &amp; Petugas</h1>
        <p class="sub">Halaman khusus pengelola Ruang Baca FTK</p>

        <div class="stack">
            <div class="field">
                <label for="username">Username</label>
                <input class="input" id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
                @error('username')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
                @error('password')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="login-row">
                <label><input type="checkbox" id="tampil"> Tampilkan Password</label>
            </div>

            <button class="btn" type="submit">Masuk</button>
        </div>

        <p class="login-foot">Anggota perpustakaan? <a href="{{ route('beranda') }}">Kembali ke beranda</a></p>
    </form>

    @include('partials.footer', ['kelas' => 'terang'])
</div>

<script>
    document.getElementById('tampil').addEventListener('change', function () {
        document.getElementById('password').type = this.checked ? 'text' : 'password';
    });
</script>
</body>
</html>
