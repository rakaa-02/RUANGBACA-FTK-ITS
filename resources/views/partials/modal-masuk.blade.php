{{-- Modal masuk anggota. $bukuDipilih diisi dari halaman detail buku. --}}
@php
    $bukuDipilih = $buku ?? null;
    $bukuDipilih = $bukuDipilih instanceof \App\Models\Buku ? $bukuDipilih : null;
    $bukaModal = request()->boolean('masuk') || old('_form') === 'masuk';
@endphp
<dialog id="modal-masuk" class="masuk" aria-labelledby="masuk-judul" @if ($bukaModal) data-buka @endif>
    <div class="masuk-isi">
        <button type="button" class="masuk-tutup" data-tutup-masuk aria-label="Tutup">&times;</button>
        <img class="logo" src="{{ asset('img/logo.svg') }}" alt="Logo Ruang Baca FTK">
        <h2 id="masuk-judul">Masuk ke Ruang Baca</h2>
        @if ($bukuDipilih)
            <p class="sub">Untuk meminjam <b>{{ \Illuminate\Support\Str::limit($bukuDipilih->judul, 80) }}</b></p>
        @endif

        @if (session('sukses'))<div class="alert sukses">{{ session('sukses') }}</div>@endif

        <form method="POST" action="{{ route('login.proses') }}" class="stack">
            @csrf
            <input type="hidden" name="_form" value="masuk">
            @if ($bukuDipilih)<input type="hidden" name="buku_id" value="{{ $bukuDipilih->id_buku }}">@endif

            <div class="field">
                <label for="masuk-username">NIM / Username</label>
                <input class="input" id="masuk-username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
                @error('username')<span class="err" role="alert">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="masuk-password">Password</label>
                <input class="input" id="masuk-password" type="password" name="password" required autocomplete="current-password">
                @error('password')<span class="err" role="alert">{{ $message }}</span>@enderror
            </div>

            <div class="login-row">
                <label><input type="checkbox" data-lihat="masuk-password"> Tampilkan Password</label>
                <a href="{{ route('lupa') }}">Lupa Password?</a>
            </div>

            <button class="btn sky" type="submit">Masuk</button>
        </form>

        <p class="login-foot">Belum punya akun?
            <a href="{{ route('daftar', $bukuDipilih ? ['buku' => $bukuDipilih->id_buku] : []) }}">Daftar Sekarang</a></p>
    </div>
</dialog>
<noscript><style>#modal-masuk[data-buka]{display:block}</style></noscript>
