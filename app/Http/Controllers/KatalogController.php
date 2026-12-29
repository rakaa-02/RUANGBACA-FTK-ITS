<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Buku;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Beranda, katalog, dan detail buku untuk umum; pengajuan pinjam untuk anggota yang sudah masuk. */
class KatalogController extends Controller
{
    /** Beranda: banner, koleksi terbaru, info, tentang kami, FAQ, lokasi. */
    public function beranda(Request $request): View|RedirectResponse
    {
        // tautan lama /?q=... dan /?page=... diteruskan ke halaman Katalog
        if ($request->hasAny(['q', 'page'])) {
            return redirect()->route('katalog', $request->only('q', 'page'));
        }

        return view('publik.beranda', ['terbaru' => $this->daftarBuku()->limit(8)->get()]);
    }

    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = $request->query('q');

        $buku = $this->daftarBuku()->cari($q)->paginate(12)->withQueryString();

        return view('publik.katalog', compact('buku', 'q'));
    }

    private function daftarBuku()
    {
        return Buku::query()
            ->withExists(['peminjaman as ditahan' => fn ($w) => $w->menahan()])
            ->orderByDesc('id_buku');
    }

    public function show(Request $request, Buku $buku): View
    {
        $uid = $request->session()->get('peran') === 'visitor' ? (int) $request->session()->get('uid') : null;

        $milikSaya = $uid
            ? Peminjaman::menahan()->where('id_akun', $uid)->where('id_buku', $buku->id_buku)->first()
            : null;

        return view('publik.buku', [
            'buku' => $buku,
            'tersedia' => ! Peminjaman::menahan()->where('id_buku', $buku->id_buku)->exists(),
            'milikSaya' => $milikSaya,
            'alasan' => $uid ? Peminjaman::alasanTidakLayak($uid) : null,
        ]);
    }

    /** Ajukan peminjaman: stok dan kelayakan diperiksa di server, lalu menunggu petugas. */
    public function pinjam(Request $request, Buku $buku): RedirectResponse
    {
        $uid = (int) $request->session()->get('uid');

        $galat = DB::transaction(function () use ($uid, $buku) {
            // kunci akun dan buku agar klik ganda / dua anggota bersamaan tidak lolos keduanya
            Akun::whereKey($uid)->lockForUpdate()->firstOrFail();
            Buku::whereKey($buku->id_buku)->lockForUpdate()->firstOrFail();

            if (Peminjaman::menahan()->where('id_buku', $buku->id_buku)->exists()) {
                return 'Buku ini sedang tidak tersedia.';
            }
            if ($alasan = Peminjaman::alasanTidakLayak($uid)) {
                return $alasan;
            }

            Peminjaman::create([
                'id_akun' => $uid,
                'id_buku' => $buku->id_buku,
                'tanggal_permintaan' => now(),
                'tanggal_pinjam' => null,
                'batas_pengembalian' => null,
                'status_peminjaman' => 'menunggu',
                'denda' => 0,
            ]);

            return null;
        });

        return redirect()->route('buku.show', $buku)->with(
            $galat ? 'galat' : 'sukses',
            $galat ?? 'Pengajuan terkirim. Tunggu persetujuan petugas; statusnya ada di "Peminjaman Saya".'
        );
    }
}
