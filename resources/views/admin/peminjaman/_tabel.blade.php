{{-- Tabel peminjaman dipakai di halaman Peminjaman dan Buku Dipinjam. Variabel: $daftar (paginator) --}}
<div class="table-wrap">
    <table class="tbl wide">
        <thead>
        <tr>
            <th>No</th><th>Peminjam</th><th>Buku</th><th>Tanggal</th><th>Status</th><th>Denda</th><th>Aksi</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($daftar as $p)
            <tr>
                <td>{{ $daftar->firstItem() + $loop->index }}</td>
                <td>
                    <a class="tautan" href="{{ route('admin.peminjam.show', $p->akun) }}">{{ $p->akun->Nickname }}</a>
                    <small>{{ $p->akun->NIM }}</small>
                    @if ($p->akun->no_telepon)<small>{{ $p->akun->no_telepon }}</small>@endif
                </td>
                <td>
                    {{ $p->buku->judul }}
                    <small>{{ $p->buku->no_induk }} · {{ $p->buku->lokasi }}</small>
                </td>
                <td>
                    <dl class="tgl">
                        <dt>Pinjam</dt><dd>{{ $p->tanggal_pinjam?->format('d-m-Y') ?? '-' }}</dd>
                        <dt>Batas</dt><dd>{{ $p->batas_pengembalian?->format('d-m-Y') ?? '-' }}</dd>
                        <dt>Kembali</dt><dd>{{ $p->tanggal_dikembalikan?->format('d-m-Y') ?? '-' }}</dd>
                    </dl>
                </td>
                <td>
                    <span class="badge {{ $p->label }}">{{ ucfirst($p->label) }}</span>
                    @if ($p->label === 'dipinjam' && $p->sisa_hari <= 3)
                        <small>{{ $p->sisa_hari === 0 ? 'jatuh tempo hari ini' : $p->sisa_hari.' hari lagi' }}</small>
                    @endif
                </td>
                <td>
                    @if ($p->denda_tampil > 0)
                        <span class="denda">Rp {{ number_format($p->denda_tampil, 0, ',', '.') }}</span>
                        @if (! $p->sudah_kembali)
                            <small>berjalan · {{ $p->hari_terlambat }} hari</small>
                        @elseif ($p->sudah_bayar)
                            <span class="badge dikembalikan">Sudah dibayar</span>
                            <small>{{ $p->tanggal_bayar->format('d-m-Y') }}</small>
                        @else
                            <span class="badge terlambat">Belum dibayar</span>
                        @endif
                    @else
                        -
                    @endif
                </td>
                <td>
                    <div class="aksi">
                        @unless ($p->sudah_kembali)
                            <form method="POST" action="{{ route('admin.peminjaman.kembalikan', $p) }}"
                                  data-konfirmasi="Tandai buku &quot;{{ \Illuminate\Support\Str::limit($p->buku->judul, 60) }}&quot; dari {{ $p->akun->Nickname }} sudah dikembalikan hari ini?"
                                  data-konfirmasi-judul="Buku dikembalikan" data-konfirmasi-tombol="Ya, sudah dikembalikan" data-konfirmasi-gaya="green">
                                @csrf @method('PATCH')
                                <button class="btn sm green" type="submit">Kembalikan</button>
                            </form>
                        @endunless
                        @if ($p->butuh_bayar)
                            <form method="POST" action="{{ route('admin.peminjaman.bayar', $p) }}"
                                  data-konfirmasi="Catat pembayaran denda Rp {{ number_format($p->denda, 0, ',', '.') }} dari {{ $p->akun->Nickname }}? Tanggal bayar akan tersimpan sebagai hari ini ({{ now()->translatedFormat('d F Y') }})."
                                  data-konfirmasi-judul="Denda sudah dibayar?" data-konfirmasi-tombol="Ya, sudah dibayar" data-konfirmasi-gaya="sky">
                                @csrf @method('PATCH')
                                <button class="btn sm sky" type="submit">Tandai Dibayar</button>
                            </form>
                        @endif
                        @if (session('peran') === 'admin')
                        <form method="POST" action="{{ route('admin.peminjaman.destroy', $p) }}"
                              data-konfirmasi="Catatan peminjaman ini akan dihapus permanen dan tidak bisa dikembalikan."
                              data-konfirmasi-judul="Hapus catatan?" data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-gaya="danger">
                            @csrf @method('DELETE')
                            <button class="btn sm danger" type="submit">Hapus</button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Tidak ada data peminjaman.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
