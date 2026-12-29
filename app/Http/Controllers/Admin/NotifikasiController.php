<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Notifikasi pengajuan pinjam untuk admin & petugas. Status baca disimpan per akun. */
class NotifikasiController extends Controller
{
    private const TABEL = 'notifikasi_admin';

    /** Dipanggil berkala oleh browser: daftar terbaru, jumlah belum dibaca, dan toast yang belum pernah tampil. */
    public function tarik(Request $request): JsonResponse
    {
        try {
            return $this->isi($request);
        } catch (QueryException $e) {
            if (Schema::hasTable(self::TABEL)) {
                throw $e;
            }

            return response()->json(['pesan' => 'Tabel notifikasi belum dibuat. Jalankan database/tambah-notifikasi.sql.'], 503);
        }
    }

    /** Berubah setiap ada pengajuan baru atau status peminjaman berganti. */
    public static function tanda(): string
    {
        return md5(Peminjaman::query()->toBase()
            ->selectRaw('status_peminjaman, COUNT(*) AS n, MAX(id_peminjaman) AS akhir, SUM(id_peminjaman) AS jumlah')
            ->groupBy('status_peminjaman')->orderBy('status_peminjaman')->get()->toJson());
    }

    private function isi(Request $request): JsonResponse
    {
        $request->session()->reflash(); // polling tidak boleh menghabiskan pesan sukses halaman lain
        $uid = (int) $request->session()->get('uid');

        $terbaru = $this->pengajuan()->with(['akun', 'buku'])
            ->orderByDesc('tanggal_permintaan')->orderByDesc('id_peminjaman')
            ->limit(20)->get();

        $dibaca = DB::table(self::TABEL)->where('id_admin', $uid)->whereNotNull('dibaca_pada')
            ->whereIn('id_peminjaman', $terbaru->modelKeys())->pluck('id_peminjaman')->flip();

        $toast = [];
        $baru = $this->belumDicatat($uid)->menunggu()->with(['akun', 'buku'])
            ->orderByDesc('tanggal_permintaan')->limit(50)->get();
        foreach ($baru as $p) {
            // hanya satu tab/perangkat yang berhasil mencatat, jadi toast tidak pernah berulang
            if (DB::table(self::TABEL)->insertOrIgnore(['id_admin' => $uid, 'id_peminjaman' => $p->getKey(), 'ditampilkan_pada' => now()])) {
                $toast[] = $this->bentuk($p, false);
            }
        }

        return response()->json([
            'tanda' => self::tanda(),
            'belum' => $this->belumDibaca($uid)->count(),
            'daftar' => $terbaru->map(fn ($p) => $this->bentuk($p, $dibaca->has($p->getKey())))->all(),
            'toast' => $toast,
        ]);
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        $request->session()->reflash();
        $uid = (int) $request->session()->get('uid');

        $this->belumDibaca($uid)->pluck('id_peminjaman')->chunk(500)
            ->each(fn ($ids) => self::tandaiDibaca($uid, $ids->all()));

        return response()->json(['belum' => 0]);
    }

    /** @param int[] $ids */
    public static function tandaiDibaca(int $uid, array $ids): void
    {
        if (! Schema::hasTable(self::TABEL)) {
            return; // halaman detail tetap bisa dibuka sebelum SQL dijalankan
        }

        DB::table(self::TABEL)->insertOrIgnore(array_map(fn ($id) => ['id_admin' => $uid, 'id_peminjaman' => $id], $ids));
        DB::table(self::TABEL)->where('id_admin', $uid)->whereIn('id_peminjaman', $ids)
            ->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);
    }

    /** Pengajuan dari anggota (peminjaman loket tidak punya tanggal_permintaan). */
    private function pengajuan(): Builder
    {
        return Peminjaman::query()->whereNotNull('tanggal_permintaan');
    }

    private function catatan(int $uid): \Closure
    {
        return fn ($q) => $q->from(self::TABEL)->where('id_admin', $uid)
            ->whereColumn(self::TABEL.'.id_peminjaman', 'peminjaman.id_peminjaman');
    }

    private function belumDicatat(int $uid): Builder
    {
        return $this->pengajuan()->whereNotExists($this->catatan($uid));
    }

    private function belumDibaca(int $uid): Builder
    {
        $catatan = $this->catatan($uid);

        return $this->pengajuan()->whereNotExists(fn ($q) => $catatan($q)->whereNotNull('dibaca_pada'));
    }

    private function bentuk(Peminjaman $p, bool $dibaca): array
    {
        return [
            'id' => $p->getKey(),
            'nama' => $p->akun->Nickname,
            'nrp' => $p->akun->NIM,
            'judul' => $p->buku->judul,
            'waktu' => $p->tanggal_permintaan->translatedFormat('d M Y, H:i'),
            'status' => ucfirst($p->label),
            'dibaca' => $dibaca,
            'url' => route('admin.permintaan.show', $p),
        ];
    }
}
