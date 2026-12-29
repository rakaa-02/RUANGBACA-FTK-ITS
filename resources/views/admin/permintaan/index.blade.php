@extends('layouts.admin')

@section('title', 'Permintaan Pinjam')
@section('heading', 'Permintaan Pinjam')
@section('lead', 'Setujui atau tolak pengajuan, lalu serahkan bukunya saat diambil.')

@section('content')
<div data-segar>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>No</th><th>Peminjam</th><th>Buku</th><th>Diajukan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($daftar as $p)
                <tr>
                    <td>{{ $daftar->firstItem() + $loop->index }}</td>
                    <td>
                        <a class="tautan" href="{{ route('admin.peminjam.show', $p->akun) }}">{{ $p->akun->Nickname }}</a>
                        <small>{{ $p->akun->NIM }}</small>
                    </td>
                    <td><a class="tautan" href="{{ route('admin.permintaan.show', $p) }}">{{ $p->buku->judul }}</a><small>{{ $p->buku->no_induk }} · {{ $p->buku->lokasi }}</small></td>
                    <td>{{ $p->tanggal_permintaan?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                    <td><span class="badge {{ $p->label === 'disetujui' ? 'dikembalikan' : 'dipinjam' }}">{{ ucfirst($p->label) }}</span></td>
                    <td>
                        <div class="aksi">
                            @if ($p->label === 'menunggu')
                                <form method="POST" action="{{ route('admin.permintaan.setujui', $p) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn sm green" type="submit">Setujui</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.permintaan.serahkan', $p) }}"
                                      data-konfirmasi="Buku sudah diterima {{ $p->akun->Nickname }}? Masa pinjam dimulai hari ini."
                                      data-konfirmasi-judul="Serahkan buku" data-konfirmasi-tombol="Ya, serahkan" data-konfirmasi-gaya="green">
                                    @csrf @method('PATCH')
                                    <button class="btn sm sky" type="submit">Serahkan</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.permintaan.tolak', $p) }}" class="tolak-baris">
                                @csrf @method('PATCH')
                                <input class="input" name="catatan_petugas" maxlength="255" placeholder="Alasan (opsional)" aria-label="Alasan penolakan">
                                <button class="btn sm danger" type="submit">Tolak</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Tidak ada permintaan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
</div>
</div>
@endsection
