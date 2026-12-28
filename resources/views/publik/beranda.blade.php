@extends('layouts.visitor')

@section('title', 'Katalog Buku')

@section('content')
<section class="hello">
    <h1>Ruang Baca FTK-ITS</h1>
    <p>Cari dan lihat koleksi tanpa login. Masuk hanya saat ingin meminjam.</p>
    <form class="search cari-publik" method="GET" action="{{ route('beranda') }}" role="search">
        <input class="input" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari judul atau pengarang..." aria-label="Cari buku">
        <button class="btn" type="submit">Cari</button>
    </form>
</section>

@if (session('galat'))<div class="alert galat">{{ session('galat') }}</div>@endif

<div class="card-head">
    <h2>{{ $q ? 'Hasil pencarian "'.$q.'"' : 'Katalog Buku' }}</h2>
    <span>{{ $buku->total() }} buku</span>
</div>

@if ($buku->isEmpty())
    <div class="kosong"><strong>Buku tidak ditemukan</strong>Coba kata kunci lain.</div>
@else
    <div class="pinjam-grid">
        @foreach ($buku as $b)
            <a class="kartu-buku" href="{{ route('buku.show', $b) }}">
                <h3>{{ $b->judul }}</h3>
                <div class="redup">{{ $b->pengarang ?: 'Pengarang tidak tercatat' }}</div>
                <span class="badge {{ $b->ditahan ? 'dipinjam' : 'dikembalikan' }}">{{ $b->ditahan ? 'Sedang tidak tersedia' : 'Tersedia' }}</span>
            </a>
        @endforeach
    </div>
    {{ $buku->links() }}
@endif
@endsection
