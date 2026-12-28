@extends('layouts.visitor')

@section('title', 'Katalog Buku')

@section('content')
<section class="hello ringkas">
    <h1>Ruang Baca FTK-ITS</h1>
    <p>Cari koleksi tanpa login. Masuk hanya saat ingin meminjam.</p>
    <form class="search cari-publik" method="GET" action="{{ route('beranda') }}" role="search" data-kerangka>
        <input class="input" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari judul atau pengarang" aria-label="Cari buku">
        <button class="btn" type="submit">@include('partials.icons', ['nama' => 'cari']) Cari</button>
    </form>
</section>

@if (session('sukses'))<div class="alert sukses">{{ session('sukses') }}</div>@endif
@if (session('galat'))<div class="alert galat">{{ session('galat') }}</div>@endif

<section id="katalog">
    <div class="card-head katalog-kepala">
        <h2>{{ $q ? 'Hasil pencarian "'.$q.'"' : 'Katalog Buku' }}</h2>
        <span>{{ number_format($buku->total(), 0, ',', '.') }} buku</span>
    </div>

    @if ($buku->isEmpty())
        <div class="kosong">
            <span class="ico">@include('partials.icons', ['nama' => 'cari'])</span>
            <strong>Buku tidak ditemukan</strong>
            <p>Periksa ejaan atau coba kata kunci yang lebih pendek.</p>
            <a class="btn ghost" href="{{ route('beranda') }}" data-kerangka>Lihat semua buku</a>
        </div>
    @else
        <div class="katalog-grid">
            @foreach ($buku as $b)
                <a class="kartu-buku" href="{{ route('buku.show', $b) }}">
                    <h3 title="{{ $b->judul }}">{{ $b->judul_tampil }}</h3>
                    <div class="pengarang">{{ $b->pengarang ?: 'Pengarang tidak tercatat' }}</div>
                    <span class="badge {{ $b->ditahan ? 'dipinjam' : 'dikembalikan' }}">{{ $b->ditahan ? 'Sedang tidak tersedia' : 'Tersedia' }}</span>
                </a>
            @endforeach
        </div>
        {{ $buku->links() }}
    @endif
</section>

{{-- kerangka yang tampil selama halaman hasil dimuat --}}
<template id="kerangka-katalog">
    <p class="sr-only" role="status">Memuat buku…</p>
    <div class="katalog-grid" aria-hidden="true">
        @for ($i = 0; $i < 6; $i++)<div class="kartu-buku kerangka"><i></i><i></i><i></i></div>@endfor
    </div>
</template>
@endsection
