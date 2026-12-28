<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Memproses pengajuan anggota: menunggu → disetujui → diserahkan (tidak), atau ditolak. */
class PermintaanController extends Controller
{
    public function index(): View
    {
        return view('admin.permintaan.index', [
            'daftar' => Peminjaman::with(['akun', 'buku'])
                ->whereIn('status_peminjaman', ['menunggu', 'disetujui'])
                ->orderBy('tanggal_permintaan')->orderBy('id_peminjaman')
                ->paginate(15),
        ]);
    }

    public function setujui(Peminjaman $peminjaman): RedirectResponse
    {
        return $this->ubah($peminjaman, ['menunggu'], ['status_peminjaman' => 'disetujui'],
            'Pengajuan disetujui. Siapkan bukunya, lalu tekan Serahkan saat diambil.');
    }

    public function tolak(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $data = $request->validate(['catatan_petugas' => ['nullable', 'string', 'max:255']]);

        return $this->ubah($peminjaman, ['menunggu', 'disetujui'], [
            'status_peminjaman' => 'ditolak',
            'catatan_petugas' => $data['catatan_petugas'] ?? null,
        ], 'Pengajuan ditolak.');
    }

    /** Buku diserahkan: tanggal pinjam dan batas kembali dihitung dari hari ini. */
    public function serahkan(Peminjaman $peminjaman): RedirectResponse
    {
        $mulai = now()->startOfDay();

        return $this->ubah($peminjaman, ['disetujui'], [
            'status_peminjaman' => 'tidak',
            'tanggal_pinjam' => $mulai->toDateString(),
            'batas_pengembalian' => $mulai->copy()->addDays(Peminjaman::LAMA_PINJAM)->toDateString(),
        ], 'Buku diserahkan. Batas kembali '.Peminjaman::LAMA_PINJAM.' hari dari hari ini.');
    }

    /** Ubah status hanya bila status sekarang masih sesuai (aman bila dua petugas menekan bersamaan). */
    private function ubah(Peminjaman $peminjaman, array $dari, array $nilai, string $pesan): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($peminjaman, $dari, $nilai) {
            Buku::whereKey($peminjaman->id_buku)->lockForUpdate()->firstOrFail();
            $baris = Peminjaman::whereKey($peminjaman->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($baris->status_peminjaman, $dari, true)) {
                return false;
            }
            $baris->update($nilai);

            return true;
        });

        return $berhasil
            ? back()->with('sukses', $pesan)
            : back()->with('galat', 'Status pengajuan sudah berubah. Muat ulang halaman.');
    }
}
