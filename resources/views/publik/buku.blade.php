@extends('layouts.visitor')

@section('title', $buku->judul_tampil)

@section('content')
<p><a class="tautan" href="{{ route('beranda') }}">← Kembali ke katalog</a></p>

@if (session('sukses') && session('peran'))<div class="alert sukses">{{ session('sukses') }}</div>@endif
@if (session('galat'))<div class="alert galat">{{ session('galat') }}</div>@endif

<div data-segar>
<article class="card">
    <h1 class="judul-buku" title="{{ $buku->judul }}">{{ $buku->judul_tampil }}</h1>
    <p class="sub">{{ $buku->pengarang ?: 'Pengarang tidak tercatat' }}</p>

    <dl class="rinci">
        <dt>Penerbit</dt><dd>{{ $buku->penerbit ?: '-' }}</dd>
        <dt>Kota terbit</dt><dd>{{ $buku->kota_terbit ?: '-' }}</dd>
        <dt>Tahun terbit</dt><dd>{{ (int) $buku->tahun_terbit ?: '-' }}</dd>
        <dt>ISBN</dt><dd>{{ $buku->isbn ?: '-' }}</dd>
        <dt>No. klasifikasi</dt><dd>{{ $buku->no_class ?: '-' }}</dd>
        <dt>No. induk</dt><dd>{{ $buku->no_induk ?: '-' }}</dd>
        <dt>Deskripsi fisik</dt><dd>{{ $buku->deskripsi_fisik ?: '-' }}</dd>
        <dt>Lokasi rak</dt><dd>{{ $buku->lokasi ?: '-' }}</dd>
        <dt>Ketersediaan</dt>
        <dd><span class="badge {{ $tersedia ? 'dikembalikan' : 'dipinjam' }}">{{ $tersedia ? 'Tersedia' : 'Sedang tidak tersedia' }}</span></dd>
    </dl>

    {{-- Tombol di sini hanya tampilan; stok, kelayakan, dan peran tetap diperiksa di server --}}
    @if ($milikSaya)
        <div class="info-tetap">
            {{ ['menunggu' => 'Pengajuan Anda menunggu diproses petugas.', 'disetujui' => 'Pengajuan disetujui. Silakan ambil bukunya di ruang baca.'][$milikSaya->label] ?? 'Buku ini sedang Anda pinjam.' }}
        </div>
    @elseif (! $tersedia)
        <button class="btn" type="button" disabled>Pinjam Buku</button>
        <p class="hint">Buku sedang dipinjam atau diajukan anggota lain.</p>
    @elseif (! session('peran'))
        <a class="btn sky" href="{{ route('buku.show', ['buku' => $buku, 'masuk' => 1]) }}" data-buka-masuk>Pinjam Buku</a>
    @elseif (session('peran') !== 'visitor')
        <p class="hint">Anda masuk sebagai {{ session('peran') }}. Peminjaman di loket dicatat lewat menu Peminjaman.</p>
    @elseif ($alasan)
        <button class="btn" type="button" disabled>Pinjam Buku</button>
        <p class="err">{{ $alasan }}</p>
    @else
        @if (session('lanjut_pinjam'))
            <div class="alert sukses">Berhasil masuk. Konfirmasi peminjaman buku ini.</div>
        @endif
        <form method="POST" action="{{ route('buku.pinjam', $buku) }}" @if (session('lanjut_pinjam')) data-lanjut @endif
              data-konfirmasi="Ajukan peminjaman &quot;{{ \Illuminate\Support\Str::limit($buku->judul_tampil, 60) }}&quot;? Petugas akan memprosesnya."
              data-konfirmasi-judul="Pinjam buku ini?" data-konfirmasi-tombol="Ya, ajukan">
            @csrf
            <button class="btn sky" type="submit">Pinjam Buku</button>
        </form>
    @endif
</article>
</div>
@endsection
