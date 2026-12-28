{{-- Modal masuk & daftar anggota. $bukuDipilih diisi dari halaman detail buku. --}}
@php
    $bukuDipilih = ($buku ?? null) instanceof \App\Models\Buku ? $buku : null;
    $tab = old('_form', request('tab'));
    $tab = in_array($tab, ['daftar', 'lupa'], true) ? $tab : 'masuk';
    $bukaModal = request()->boolean('masuk') || in_array(old('_form'), ['masuk', 'daftar'], true);
@endphp
<dialog id="modal-masuk" class="masuk" aria-labelledby="masuk-judul" data-tab="{{ $tab }}" @if ($bukaModal) data-buka @endif>
    <div class="masuk-isi">
        <button type="button" class="masuk-tutup" data-tutup-masuk aria-label="Tutup">@include('partials.icons', ['nama' => 'tutup'])</button>
        <img class="logo" src="{{ asset('img/logo.svg') }}" alt="Logo Ruang Baca FTK">
        <h2 id="masuk-judul">Masuk ke Ruang Baca</h2>
        @if ($bukuDipilih)
            <p class="sub">Untuk meminjam <b>{{ \Illuminate\Support\Str::limit($bukuDipilih->judul_tampil, 80) }}</b></p>
        @endif

        <div class="masuk-tab" role="tablist" @if ($tab === 'lupa') hidden @endif>
            @foreach (['masuk' => 'Masuk', 'daftar' => 'Daftar'] as $kode => $label)
                <button type="button" role="tab" id="tab-{{ $kode }}" data-tab-ke="{{ $kode }}" aria-controls="panel-{{ $kode }}"
                        aria-selected="{{ $tab === $kode ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>

        <form id="panel-masuk" role="tabpanel" aria-labelledby="tab-masuk" class="stack" method="POST"
              action="{{ route('login.proses') }}" data-ajax novalidate @if ($tab !== 'masuk') hidden @endif>
            @csrf
            <input type="hidden" name="_form" value="masuk">
            @if ($bukuDipilih)<input type="hidden" name="buku_id" value="{{ $bukuDipilih->id_buku }}">@endif
            <div class="alert galat" data-galat role="alert" hidden></div>

            @include('partials.isian', ['form' => 'masuk', 'nama' => 'username', 'label' => 'NIM / Username', 'auto' => 'username'])
            @include('partials.isian', ['form' => 'masuk', 'nama' => 'password', 'label' => 'Kata sandi', 'tipe' => 'password', 'auto' => 'current-password'])

            <div class="login-row"><span></span><a href="{{ route('lupa') }}" data-ke="lupa">Lupa kata sandi?</a></div>
            <button class="btn sky" type="submit" data-label-proses="Memproses…">Masuk</button>
        </form>

        <div id="panel-lupa" class="stack" @if ($tab !== 'lupa') hidden @endif>
            <h3 tabindex="-1" data-fokus>Lupa Kata Sandi</h3>
            <p>Kata sandi diatur ulang oleh petugas ruang baca. Temui petugas dengan membawa kartu mahasiswa, lalu masuk dengan kata sandi yang baru.</p>
            <a class="kembali" href="{{ request()->fullUrlWithQuery(['masuk' => 1, 'tab' => 'masuk']) }}" data-ke="masuk">Kembali ke Masuk</a>
        </div>

        <form id="panel-daftar" role="tabpanel" aria-labelledby="tab-daftar" class="stack" method="POST"
              action="{{ route('daftar.proses') }}" data-ajax novalidate @if ($tab !== 'daftar') hidden @endif>
            @csrf
            <input type="hidden" name="_form" value="daftar">
            @if ($bukuDipilih)<input type="hidden" name="buku_id" value="{{ $bukuDipilih->id_buku }}">@endif
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="alert galat" data-galat role="alert" hidden></div>

            @include('partials.isian', ['form' => 'daftar', 'nama' => 'Nickname', 'label' => 'Nickname', 'petunjuk' => 'Tanpa spasi. Bisa dipakai untuk masuk.', 'auto' => 'username'])
            @include('partials.isian', ['form' => 'daftar', 'nama' => 'NIM', 'label' => 'NIM / NRP', 'mode' => 'numeric'])
            @include('partials.isian', ['form' => 'daftar', 'nama' => 'Fakultas', 'label' => 'Departemen / Fakultas', 'saran' => 'daftar-fakultas'])
            <datalist id="daftar-fakultas">@foreach ($daftarFakultas as $f)<option value="{{ $f }}">@endforeach</datalist>
            @include('partials.isian', ['form' => 'daftar', 'nama' => 'no_telepon', 'label' => 'Nomor telepon / WhatsApp', 'mode' => 'tel', 'auto' => 'tel'])
            @include('partials.isian', ['form' => 'daftar', 'nama' => 'Password', 'label' => 'Kata sandi', 'tipe' => 'password', 'petunjuk' => 'Minimal 8 karakter.', 'auto' => 'new-password'])
            @include('partials.isian', ['form' => 'daftar', 'nama' => 'Password_confirmation', 'label' => 'Ulangi kata sandi', 'tipe' => 'password', 'auto' => 'new-password'])

            <button class="btn sky" type="submit" data-label-proses="Mendaftarkan…">Daftar</button>
        </form>
    </div>
</dialog>
<noscript><style>#modal-masuk[data-buka]{display:block}</style></noscript>
