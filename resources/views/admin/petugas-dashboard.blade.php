@extends('layouts.admin')

@section('title', 'Dashboard Petugas')
@section('heading', 'Dashboard Petugas')

@section('content')
<div data-segar>
<div class="grid g4">
    <a class="card stat" href="{{ route('admin.permintaan.index') }}">
        <div><small>Menunggu diproses</small><strong>{{ $stats['menunggu'] }}</strong></div>
        <span class="ico amber">@include('partials.icons', ['nama' => 'jam'])</span>
    </a>
    <a class="card stat" href="{{ route('admin.permintaan.index') }}">
        <div><small>Siap diserahkan</small><strong>{{ $stats['disetujui'] }}</strong></div>
        <span class="ico green">@include('partials.icons', ['nama' => 'cek'])</span>
    </a>
    <a class="card stat" href="{{ route('admin.dipinjam', ['status' => 'dipinjam']) }}">
        <div><small>Sedang dipinjam</small><strong>{{ $stats['dipinjam'] }}</strong></div>
        <span class="ico">@include('partials.icons', ['nama' => 'pinjam'])</span>
    </a>
    <a class="card stat" href="{{ route('admin.dipinjam', ['status' => 'terlambat']) }}">
        <div><small>Terlambat</small><strong>{{ $stats['terlambat'] }}</strong></div>
        <span class="ico red">@include('partials.icons', ['nama' => 'awas'])</span>
    </a>
</div>

<div class="card mt">
    <div class="card-head"><h2>Pengajuan Terlama</h2><a class="tautan" href="{{ route('admin.permintaan.index') }}">Proses semua</a></div>
    @forelse ($terbaru as $p)
        <div class="buku-baris">
            <b>{{ $p->akun->Nickname }}</b> · {{ $p->buku->judul }}
            <small class="redup">{{ $p->tanggal_permintaan?->translatedFormat('d M Y H:i') }}</small>
        </div>
    @empty
        <p class="empty">Tidak ada pengajuan yang menunggu.</p>
    @endforelse
</div>
</div>
@endsection
