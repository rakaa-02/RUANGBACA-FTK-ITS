@extends('layouts.admin')

@section('title', 'Detail Pengajuan')
@section('heading', 'Detail Pengajuan')

@section('content')
<div data-segar>
@php
    $label = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'dikembalikan' => 'Dikembalikan'][$p->label];
    $warna = ['menunggu' => 'dipinjam', 'disetujui' => 'dikembalikan', 'ditolak' => 'terlambat'][$p->label] ?? $p->label;
@endphp
<div class="card accent" style="max-width:760px;margin:0 auto">
    <div class="card-head"><h2>{{ $p->buku->judul }}</h2><span class="badge {{ $warna }}">{{ $label }}</span></div>

    @foreach ($alasan as $a)<div class="alert galat">{{ $a }}</div>@endforeach

    <dl class="rinci">
        <dt>Mahasiswa</dt><dd><a class="tautan" href="{{ route('admin.peminjam.show', $p->akun) }}">{{ $p->akun->Nickname }}</a></dd>
        <dt>NRP</dt><dd>{{ $p->akun->NIM }}</dd>
        <dt>Departemen</dt><dd>{{ $p->akun->Fakultas }}</dd>
        <dt>Telepon</dt><dd>{{ $p->akun->no_telepon ?: '-' }}</dd>
        <dt>No. induk / rak</dt><dd>{{ $p->buku->no_induk }} · {{ $p->buku->lokasi }}</dd>
        <dt>Diajukan</dt><dd>{{ $p->tanggal_permintaan->translatedFormat('d F Y, H:i') }}</dd>
        @if ($p->batas_pengembalian)<dt>Batas kembali</dt><dd>{{ $p->batas_pengembalian->translatedFormat('d F Y') }}</dd>@endif
        @if ($p->catatan_petugas)<dt>Alasan ditolak</dt><dd>{{ $p->catatan_petugas }}</dd>@endif
    </dl>

    <div class="aksi-detail">
        @if ($p->label === 'menunggu')
            <form method="POST" action="{{ route('admin.permintaan.setujui', $p) }}">
                @csrf @method('PATCH')
                <button class="btn green" type="submit">Setujui</button>
            </form>
        @elseif ($p->label === 'disetujui')
            <form method="POST" action="{{ route('admin.permintaan.serahkan', $p) }}"
                  data-konfirmasi="Buku sudah diterima {{ $p->akun->Nickname }}? Masa pinjam dimulai hari ini."
                  data-konfirmasi-judul="Serahkan buku" data-konfirmasi-tombol="Ya, serahkan" data-konfirmasi-gaya="green">
                @csrf @method('PATCH')
                <button class="btn sky" type="submit">Serahkan buku</button>
            </form>
        @endif
        @if (in_array($p->label, ['menunggu', 'disetujui'], true))
            <form method="POST" action="{{ route('admin.permintaan.tolak', $p) }}" class="tolak">
                @csrf @method('PATCH')
                <input class="input" name="catatan_petugas" maxlength="255" placeholder="Alasan (opsional)" aria-label="Alasan penolakan">
                <button class="btn danger" type="submit">Tolak</button>
            </form>
        @endif
        <a class="btn ghost" href="{{ route('admin.permintaan.index') }}">Semua permintaan</a>
    </div>
</div>
</div>
@endsection
