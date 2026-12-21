@extends('layouts.admin')

@section('title', 'Detail Peminjam')
@section('heading', $akun->Nickname)
@section('lead', $akun->Fakultas.' · NIM '.$akun->NIM)

@section('content')
<div class="toolbar">
    <div class="left">
        <a class="btn ghost" href="{{ route('admin.dipinjam', ['tampil' => 'mahasiswa']) }}">← Kembali</a>
        <a class="btn warn" href="{{ route('admin.anggota.edit', $akun) }}">Edit akun</a>
    </div>
    <div class="left kontak">
        @if ($akun->no_telepon)
            <span><b>Telepon:</b> {{ $akun->no_telepon }}</span>
            <a class="btn wa" href="{{ $akun->linkWa($pesan) }}" target="_blank" rel="noopener">Hubungi lewat WhatsApp</a>
        @else
            <span class="redup">Nomor telepon belum diisi.</span>
        @endif
    </div>
</div>

<div class="grid g4">
    <div class="card stat">
        <div><small>Total peminjaman</small><strong>{{ $ringkas['total'] }}</strong></div>
        <span class="ico">@include('partials.icons', ['nama' => 'buku'])</span>
    </div>
    <div class="card stat">
        <div><small>Sedang dipinjam</small><strong>{{ $ringkas['aktif'] }}</strong></div>
        <span class="ico amber">@include('partials.icons', ['nama' => 'pinjam'])</span>
    </div>
    <div class="card stat">
        <div><small>Terlambat</small><strong>{{ $ringkas['terlambat'] }}</strong></div>
        <span class="ico red">@include('partials.icons', ['nama' => 'awas'])</span>
    </div>
    <div class="card stat">
        <div><small>Denda belum dibayar</small><strong>Rp {{ number_format($ringkas['denda'], 0, ',', '.') }}</strong></div>
        <span class="ico red">@include('partials.icons', ['nama' => 'uang'])</span>
    </div>
</div>

<div class="card mt">
    <div class="card-head"><h2>Riwayat Peminjaman</h2><span>Terbaru di atas</span></div>
    @include('admin.peminjaman._tabel', ['daftar' => $riwayat])
    {{ $riwayat->links() }}
</div>
@endsection
