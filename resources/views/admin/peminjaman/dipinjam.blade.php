@extends('layouts.admin')

@section('title', 'Buku Dipinjam')
@section('heading', 'Buku yang Dipinjam')
@section('lead', 'Lihat semua peminjaman, atau daftar mahasiswa yang sedang membawa buku.')

@php
    $param = fn (array $ubah = []) => array_filter(
        array_merge(['tampil' => $tampil, 'status' => $status, 'tanggal' => $tanggal, 'q' => $q], $ubah),
        fn ($v) => filled($v)
    );
@endphp

@section('content')
<div class="grid g4">
    <div class="card stat">
        <div><small>Total peminjaman{{ $tanggal ? ' (tanggal dipilih)' : '' }}</small><strong>{{ $ringkas['total'] }}</strong></div>
        <span class="ico">@include('partials.icons', ['nama' => 'buku'])</span>
    </div>
    <div class="card stat">
        <div><small>Sedang dipinjam</small><strong>{{ $ringkas['dipinjam'] }}</strong></div>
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
    {{-- Dua tampilan --}}
    <div class="tabs" role="tablist">
        <a role="tab" class="{{ $tampil === 'daftar' ? 'on' : '' }}" href="{{ route('admin.dipinjam', $param(['tampil' => 'daftar', 'status' => null])) }}">Semua Peminjaman</a>
        <a role="tab" class="{{ $tampil === 'mahasiswa' ? 'on' : '' }}" href="{{ route('admin.dipinjam', $param(['tampil' => 'mahasiswa', 'status' => null])) }}">Per Mahasiswa</a>
    </div>

    {{-- Filter status --}}
    <div class="chips">
        @foreach ($labelStatus as $kode => $label)
            <a class="chip {{ $status === $kode ? 'on' : '' }}" href="{{ route('admin.dipinjam', $param(['status' => $kode])) }}">
                {{ $label }}<em>{{ $jumlah[$kode] }}</em>
            </a>
        @endforeach
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('admin.dipinjam') }}" class="filters">
        <input type="hidden" name="tampil" value="{{ $tampil }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="field grow">
            <label for="q">Cari</label>
            <input class="input" type="search" id="q" name="q" value="{{ $q }}" placeholder="Nickname, NIM, judul buku, lokasi...">
        </div>
        <div class="field">
            <label for="tanggal">Tanggal pinjam (opsional)</label>
            <input class="input" type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}">
        </div>
        <button class="btn sky" type="submit">Terapkan</button>
        @if ($q || $tanggal || $status !== ($tampil === 'mahasiswa' ? 'dipinjam' : 'semua'))
            <a class="btn ghost" href="{{ route('admin.dipinjam', ['tampil' => $tampil]) }}">Reset</a>
        @endif
        @if ($tampil === 'daftar')
            <a class="btn green" href="{{ route('admin.dipinjam.export', $param()) }}">Export Excel</a>
        @endif
    </form>
</div>

<div class="card mt">
    @if ($tampil === 'daftar')
        <div class="card-head">
            <h2>Daftar Peminjaman <span class="ringan">· {{ $labelStatus[$status] }}@if ($tanggal), {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}@endif</span></h2>
            <span>{{ $daftar->total() }} data</span>
        </div>
        @include('admin.peminjaman._tabel', ['daftar' => $daftar])
        {{ $daftar->links() }}
    @else
        <div class="card-head">
            <h2>Mahasiswa yang Meminjam <span class="ringan">· {{ $labelStatus[$status] }}</span></h2>
            <span>{{ $mahasiswa->total() }} mahasiswa</span>
        </div>

        <div class="table-wrap">
            <table class="tbl wide">
                <thead>
                <tr><th>No</th><th>Mahasiswa</th><th>Kontak</th><th>Buku</th><th>Denda</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($mahasiswa as $m)
                    @php
                        $aktif = $m->peminjaman->first(fn ($p) => ! $p->sudah_kembali);
                        $pesan = null;
                        if ($aktif) {
                            $pesan = "Halo {$m->Nickname}, ini Ruang Baca FTK. "
                                .($aktif->label === 'terlambat'
                                    ? "Buku \"{$aktif->buku->judul}\" sudah melewati batas kembali ".$aktif->batas_pengembalian->translatedFormat('d F Y').'. Mohon segera dikembalikan.'
                                    : "Mohon mengembalikan buku \"{$aktif->buku->judul}\" paling lambat ".$aktif->batas_pengembalian->translatedFormat('d F Y').'.')
                                .' Terima kasih.';
                        }
                        $wa = $m->linkWa($pesan);
                    @endphp
                    <tr>
                        <td>{{ $mahasiswa->firstItem() + $loop->index }}</td>
                        <td>
                            <a class="tautan" href="{{ route('admin.peminjam.show', $m) }}">{{ $m->Nickname }}</a>
                            <small>{{ $m->NIM }}</small>
                            <small>{{ $m->Fakultas }}</small>
                        </td>
                        <td>
                            @if ($m->no_telepon)
                                <span class="nowrap">{{ $m->no_telepon }}</span>
                                @if ($wa)<a class="btn sm wa" href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                            @else
                                <span class="redup">Belum diisi</span>
                            @endif
                        </td>
                        <td>
                            @foreach ($m->peminjaman->take(4) as $p)
                                <div class="buku-baris">
                                    <span>{{ \Illuminate\Support\Str::limit($p->buku->judul, 55) }}</span>
                                    <small>
                                        batas {{ $p->batas_pengembalian->translatedFormat('d M Y') }}
                                        · <span class="badge {{ $p->label }}">{{ $p->label === 'terlambat' ? 'Terlambat '.$p->hari_terlambat.' hr' : ucfirst($p->label) }}</span>
                                        @if ($p->label === 'dipinjam' && $p->sisa_hari <= 3)· {{ $p->sisa_hari === 0 ? 'hari ini' : $p->sisa_hari.' hari lagi' }}@endif
                                    </small>
                                </div>
                            @endforeach
                            @if ($m->peminjaman->count() > 4)
                                <small>+ {{ $m->peminjaman->count() - 4 }} peminjaman lainnya</small>
                            @endif
                        </td>
                        <td>
                            @if ($m->denda_menunggu)<span class="denda">Rp {{ number_format($m->denda_menunggu, 0, ',', '.') }}</span>@else - @endif
                        </td>
                        <td><a class="btn sm" href="{{ route('admin.peminjam.show', $m) }}">Lihat detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Tidak ada mahasiswa pada pilihan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $mahasiswa->links() }}
    @endif
</div>
@endsection
