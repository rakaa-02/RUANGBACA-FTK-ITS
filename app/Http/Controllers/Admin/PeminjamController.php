<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Peminjaman;
use Illuminate\View\View;

/** Detail satu mahasiswa: kontak dan seluruh riwayat peminjamannya. */
class PeminjamController extends Controller
{
    public function show(Akun $akun): View
    {
        $riwayat = Peminjaman::with(['akun', 'buku'])
            ->where('id_akun', $akun->id)
            ->orderByDesc('tanggal_pinjam')->orderByDesc('id_peminjaman')
            ->paginate(15);

        $ringkas = [
            'total' => $akun->peminjaman()->count(),
            'aktif' => $akun->peminjaman()->aktif()->count(),
            'terlambat' => $akun->peminjaman()->terlambat()->count(),
            'denda' => (int) $akun->peminjaman()->dendaBelumBayar()->sum('denda'),
        ];

        $segera = $akun->peminjaman()->aktif()->with('buku:id_buku,judul')->orderBy('batas_pengembalian')->first();
        $pesan = $segera
            ? "Halo {$akun->Nickname}, ini Ruang Baca FTK. Mohon mengembalikan buku \"{$segera->buku->judul}\" paling lambat "
                .$segera->batas_pengembalian->translatedFormat('d F Y').'. Terima kasih.'
            : null;

        return view('admin.peminjam.show', compact('akun', 'riwayat', 'ringkas', 'pesan'));
    }
}
