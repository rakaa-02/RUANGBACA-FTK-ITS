<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f1b3d">
    <title>Daftar — Ruang Baca FTK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="login-bg">
    <form class="login-card" method="POST" action="{{ route('daftar.proses') }}" autocomplete="off">
        @csrf
        <img class="logo" src="{{ asset('img/logo.svg') }}" alt="Logo Ruang Baca FTK">

        <h1>Buat Akun</h1>
        <p class="sub">Daftar sebagai anggota Ruang Baca FTK</p>
        @if ($buku)<p class="sub">Setelah masuk, Anda lanjut meminjam <b>{{ \Illuminate\Support\Str::limit($buku->judul, 70) }}</b>.</p>@endif

        {{-- jebakan bot: manusia tidak melihat kolom ini --}}
        <div class="hp" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="stack">
            <div class="field">
                <label for="Nickname">Nickname</label>
                <input class="input" id="Nickname" name="Nickname" value="{{ old('Nickname') }}" placeholder="Contoh: budi.santoso" required autofocus maxlength="50">
                <span class="hint">Huruf, angka, titik, garis bawah, atau strip. Dipakai untuk masuk.</span>
                @error('Nickname')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="NIM">NIM</label>
                <input class="input" id="NIM" name="NIM" value="{{ old('NIM') }}" inputmode="numeric" placeholder="Contoh: 5001221001" required maxlength="20">
                @error('NIM')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="Fakultas">Departemen / Fakultas</label>
                <input class="input" id="Fakultas" name="Fakultas" value="{{ old('Fakultas') }}" list="daftar-fakultas" placeholder="Ketik atau pilih saran" required maxlength="100">
                <datalist id="daftar-fakultas">
                    @foreach ($fakultas as $f)<option value="{{ $f }}">@endforeach
                </datalist>
                <span class="hint">Contoh: Departemen Teknik Kelautan.</span>
                @error('Fakultas')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="no_telepon">Nomor Telepon / WhatsApp</label>
                <input class="input" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" inputmode="tel" placeholder="Contoh: 081234567890" required maxlength="20">
                <span class="hint">Dipakai petugas untuk menghubungi Anda soal pengambilan dan pengembalian buku.</span>
                @error('no_telepon')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="Password">Password</label>
                <input class="input" id="Password" type="password" name="Password" required minlength="8" autocomplete="new-password">
                <span class="hint">Minimal 8 karakter.</span>
                @error('Password')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="Password_confirmation">Ulangi Password</label>
                <input class="input" id="Password_confirmation" type="password" name="Password_confirmation" required minlength="8" autocomplete="new-password">
            </div>

            <div class="login-row">
                <label><input type="checkbox" id="tampil"> Tampilkan Password</label>
            </div>

            <button class="btn" type="submit">Daftar</button>
        </div>

        <p class="login-foot">Sudah punya akun? <a href="{{ route('login', $buku ? ['buku' => $buku->id_buku] : []) }}">Masuk</a></p>
    </form>

    @include('partials.footer', ['kelas' => 'terang'])
</div>

<script>
    document.getElementById('tampil').addEventListener('change', function () {
        const tipe = this.checked ? 'text' : 'password';
        document.getElementById('Password').type = tipe;
        document.getElementById('Password_confirmation').type = tipe;
    });
</script>
</body>
</html>
