@php
    $info = config('ruangbaca');
    $beranda = route('beranda');
    // logo ITS resmi: taruh file di public/img/logo-its.svg atau logo-its.png
    $logoIts = collect(['img/logo-its.svg', 'img/logo-its.png'])->first(fn ($f) => is_file(public_path($f)));
    // "Profil" selalu ada; dua lainnya hanya bila datanya diisi
    $tentang = array_filter([
        'Profil' => '#tentang',
        'Pengumuman & Agenda' => ($info['pengumuman'] ?? []) || ($info['agenda'] ?? []) ? $beranda.'#informasi' : null,
        'Lokasi' => filled($info['alamat'] ?? null) ? $beranda.'#lokasi' : null,
    ]);
@endphp
<header class="vbar">
    <div class="vbar-in">
        <a class="vbar-brand" href="{{ $beranda }}" aria-label="Beranda Ruang Baca FTK">
            @if ($logoIts)
                <img class="logo-its" src="{{ asset($logoIts) }}" alt="Logo ITS">
                <span class="pemisah" aria-hidden="true"></span>
            @endif
            <img class="logo-rb" src="{{ asset('img/logo.svg') }}" alt="Logo Ruang Baca">
            <b>Ruang Baca FTK</b>
        </a>

        <nav class="vmenu" id="vmenu" aria-label="Menu utama">
            <a href="{{ $beranda }}" @class(['on' => request()->routeIs('beranda')])>Beranda</a>
            <a href="{{ route('katalog') }}" @class(['on' => request()->routeIs('katalog', 'buku.show')])>Katalog</a>
            <a href="{{ $beranda }}#faq-pinjam">Layanan</a>
            @if (count($tentang) === 1)
                <a href="#tentang">Tentang Kami</a>
            @else
                <div class="turun">
                    <button type="button" aria-expanded="false" aria-controls="turun-tentang">Tentang Kami <span class="panah" aria-hidden="true"></span></button>
                    <div class="turun-isi" id="turun-tentang">
                        @foreach ($tentang as $label => $url)<a href="{{ $url }}">{{ $label }}</a>@endforeach
                    </div>
                </div>
            @endif
            <a href="{{ $beranda }}#faq">FAQ</a>
            @if (session('peran') === 'visitor')
                <a href="{{ route('visitor.beranda') }}" @class(['on' => request()->routeIs('visitor.beranda')])>Peminjaman Saya</a>
            @endif
        </nav>

        <div class="vaksi">
            @if (session('peran') === 'visitor')
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Masuk sebagai {{ session('nama') }}">Keluar</button>
                </form>
            @elseif (session('peran'))
                <a class="vbar-link" href="{{ route(\App\Http\Middleware\PeranMiddleware::dashboard(session('peran'))) }}">Dashboard</a>
            @else
                <a class="vbar-link" href="{{ request()->fullUrlWithQuery(['masuk' => 1]) }}" data-buka-masuk>Masuk</a>
            @endif
            <button type="button" class="vhamburger" aria-label="Buka menu" aria-expanded="false" aria-controls="vmenu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
</header>
