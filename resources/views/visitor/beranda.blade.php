@extends('layouts.visitor')

@section('title', 'Peminjaman Saya')

@section('content')
<div data-segar>
<section class="hello">
    <h1>Halo, {{ $akun->Nickname }}</h1>
    <p>{{ $akun->Fakultas }} · NIM {{ $akun->NIM }}</p>
</section>

@if ($permintaan->isNotEmpty())
    <div class="card" style="margin-bottom:22px">
        <div class="card-head"><h2>Pengajuan Peminjaman</h2><span>Diproses oleh petugas</span></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Buku</th><th>Diajukan</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($permintaan as $p)
                    <tr>
                        <td><a class="tautan" href="{{ route('buku.show', $p->buku) }}">{{ $p->buku->judul_tampil }}</a></td>
                        <td class="nowrap">{{ $p->tanggal_permintaan?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                        <td>
                            <span class="badge {{ ['menunggu' => 'dipinjam', 'disetujui' => 'dikembalikan', 'ditolak' => 'terlambat'][$p->label] }}">
                                {{ ['menunggu' => 'Menunggu petugas', 'disetujui' => 'Disetujui, silakan diambil', 'ditolak' => 'Ditolak'][$p->label] }}
                            </span>
                            @if ($p->label === 'ditolak' && $p->catatan_petugas)<small>{{ $p->catatan_petugas }}</small>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card-head"><h2>Buku yang Sedang Anda Pinjam</h2></div>

@if ($sedang->isEmpty())
    <div class="kosong">
        <strong>Belum ada peminjaman buku</strong>
        Saat Anda meminjam buku, judul dan batas pengembaliannya akan muncul di sini.
    </div>
@else
    <div class="pinjam-grid">
        @foreach ($sedang as $p)
            <article class="pinjam {{ $p->label }}">
                <h3>{{ $p->buku->judul_tampil }}</h3>
                <div class="pengarang">{{ $p->buku->pengarang ?: 'Pengarang tidak tercatat' }}</div>

                <dl>
                    <dt>Dipinjam</dt><dd>{{ $p->tanggal_pinjam->translatedFormat('d M Y') }}</dd>
                    <dt>Batas kembali</dt><dd>{{ $p->batas_pengembalian->translatedFormat('d M Y') }}</dd>
                    <dt>Lokasi rak</dt><dd>{{ $p->buku->lokasi ?: '-' }}</dd>
                </dl>

                @if ($p->label === 'terlambat')
                    <span class="badge terlambat">Terlambat {{ $p->hari_terlambat }} hari</span>
                    <span class="denda" style="margin-left:8px">Denda Rp {{ number_format($p->denda_tampil, 0, ',', '.') }}</span>
                @elseif ($p->sisa_hari === 0)
                    <span class="badge dipinjam">Batas kembali hari ini</span>
                @else
                    <span class="badge dipinjam">{{ $p->sisa_hari }} hari lagi</span>
                @endif
            </article>
        @endforeach
    </div>
@endif

<div class="card mt">
    <div class="card-head"><h2>Riwayat Peminjaman</h2><span>Buku yang sudah Anda kembalikan</span></div>

    @if ($riwayat->isEmpty())
        <p class="empty">Belum ada riwayat.</p>
    @else
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Buku</th><th>Dipinjam</th><th>Dikembalikan</th><th>Denda</th></tr></thead>
                <tbody>
                @foreach ($riwayat as $p)
                    <tr>
                        <td>{{ $p->buku->judul_tampil }}</td>
                        <td class="nowrap">{{ $p->tanggal_pinjam->translatedFormat('d M Y') }}</td>
                        <td class="nowrap">{{ $p->tanggal_dikembalikan?->translatedFormat('d M Y') ?? '-' }}</td>
                        <td>
                            @if ($p->denda > 0)
                                <span class="denda">Rp {{ number_format($p->denda, 0, ',', '.') }}</span>
                                @if ($p->sudah_bayar)<span class="badge dikembalikan">Sudah dibayar</span>@else<span class="badge terlambat">Belum dibayar</span>@endif
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $riwayat->links() }}
    @endif
</div>
</div>
@endsection
