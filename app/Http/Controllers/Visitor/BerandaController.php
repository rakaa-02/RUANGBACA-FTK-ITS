<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman khusus mahasiswa/siswa: hanya melihat peminjaman miliknya sendiri. */
class BerandaController extends Controller
{
    /** Dipanggil berkala: berubah bila ada status peminjaman anggota yang berganti. */
    public function status(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->session()->reflash();

        return response()->json(['tanda' => self::tanda((int) $request->session()->get('uid'))]);
    }

    public static function tanda(int $idAkun): string
    {
        return md5(Peminjaman::where('id_akun', $idAkun)->orderBy('id_peminjaman')
            ->toBase()->get(['id_peminjaman', 'status_peminjaman', 'catatan_petugas'])->toJson());
    }

    public function index(Request $request): View
    {
        $akun = Akun::findOrFail($request->session()->get('uid'));

        $sedang = Peminjaman::with('buku')
            ->where('id_akun', $akun->id)
            ->aktif()
            ->orderBy('batas_pengembalian')
            ->get();

        $riwayat = Peminjaman::with('buku')
            ->where('id_akun', $akun->id)
            ->where('status_peminjaman', 'ya')
            ->orderByDesc('tanggal_pinjam')->orderByDesc('id_peminjaman')
            ->paginate(8);

        $permintaan = Peminjaman::with('buku')
            ->where('id_akun', $akun->id)
            ->whereIn('status_peminjaman', ['menunggu', 'disetujui', 'ditolak'])
            ->orderByDesc('id_peminjaman')
            ->limit(10)
            ->get();

        return view('visitor.beranda', compact('akun', 'sedang', 'riwayat', 'permintaan'));
    }
}
