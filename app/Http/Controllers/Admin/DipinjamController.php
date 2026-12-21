<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Peminjaman;
use App\Services\ExcelExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Halaman "Buku Dipinjam": semua peminjaman, dalam dua tampilan
 *  - daftar    : satu baris per peminjaman
 *  - mahasiswa : satu baris per mahasiswa, berisi buku yang dibawanya
 * Filter: status, satu tanggal pinjam (opsional), kata kunci. Ada juga Export Excel.
 */
class DipinjamController extends Controller
{
    public const STATUS = [
        'semua' => 'Semua',
        'dipinjam' => 'Sedang dipinjam',
        'segera' => 'Segera jatuh tempo',
        'terlambat' => 'Terlambat',
        'denda' => 'Denda belum dibayar',
        'kembali' => 'Sudah dikembalikan',
    ];

    public function index(Request $request): View
    {
        [$status, $tanggal, $q, $tampil] = $this->masukan($request);

        // ringkasan (mengikuti filter tanggal saja)
        $dasar = fn () => Peminjaman::query()->when($tanggal, fn ($w) => $w->where('tanggal_pinjam', $tanggal));
        $hariIni = now()->toDateString();

        $ringkas = [
            'total' => $dasar()->count(),
            'dipinjam' => $dasar()->aktif()->count(),
            'terlambat' => $dasar()->terlambat()->count(),
            // denda buku yang sudah kembali + denda berjalan buku yang masih terlambat
            'denda' => (int) $dasar()->dendaBelumBayar()->sum('denda')
                + (int) $dasar()->terlambat()->selectRaw('COALESCE(SUM(DATEDIFF(?, batas_pengembalian)), 0) as hari', [$hariIni])->value('hari') * Peminjaman::DENDA_PER_HARI,
        ];

        // jumlah di tiap chip status
        $jumlah = [];
        foreach (array_keys(self::STATUS) as $kode) {
            $kueri = $dasar()->tap(fn ($w) => $this->saringStatus($w, $kode));
            // tab daftar menghitung peminjaman; tab mahasiswa menghitung orangnya
            $jumlah[$kode] = $tampil === 'mahasiswa' ? $kueri->distinct()->count('id_akun') : $kueri->count();
        }

        $data = ['status' => $status, 'tanggal' => $tanggal, 'q' => $q, 'tampil' => $tampil,
            'ringkas' => $ringkas, 'jumlah' => $jumlah, 'labelStatus' => self::STATUS];

        if ($tampil === 'mahasiswa') {
            $saring = fn ($w) => $this->saringStatus($w->when($tanggal, fn ($x) => $x->where('tanggal_pinjam', $tanggal)), $status);

            $data['mahasiswa'] = Akun::cari($q)
                ->whereHas('peminjaman', $saring)
                ->withCount([
                    'peminjaman as aktif_count' => fn ($w) => $w->aktif(),
                    'peminjaman as terlambat_count' => fn ($w) => $w->terlambat(),
                    'peminjaman as total_count',
                ])
                ->withSum(['peminjaman as denda_menunggu' => fn ($w) => $w->dendaBelumBayar()], 'denda')
                ->with(['peminjaman' => fn ($w) => $saring($w)->with('buku:id_buku,judul,no_induk')
                    ->orderBy('batas_pengembalian')])
                ->orderByDesc('aktif_count')->orderBy('Nickname')
                ->paginate(10)->withQueryString();
        } else {
            $data['daftar'] = $this->kueriDaftar($status, $tanggal, $q)
                ->with(['akun', 'buku'])
                ->orderByDesc('tanggal_pinjam')->orderByDesc('id_peminjaman')
                ->paginate(15)->withQueryString();
        }

        return view('admin.peminjaman.dipinjam', $data);
    }

    public function export(Request $request): BinaryFileResponse
    {
        [$status, $tanggal, $q] = $this->masukan($request);

        $baris = $this->kueriDaftar($status, $tanggal, $q)
            ->with(['akun', 'buku'])
            ->orderByDesc('tanggal_pinjam')->orderByDesc('id_peminjaman')
            ->cursor()
            ->map(function (Peminjaman $p, $i) {
                static $no = 0;

                return [
                    ++$no,
                    $p->akun->Nickname, $p->akun->NIM, $p->akun->Fakultas, $p->akun->no_telepon ?? '',
                    $p->buku->judul, $p->buku->no_induk, $p->buku->lokasi,
                    $p->tanggal_pinjam->format('Y-m-d'),
                    $p->batas_pengembalian->format('Y-m-d'),
                    $p->tanggal_dikembalikan?->format('Y-m-d') ?? '',
                    ucfirst($p->label),
                    $p->denda_tampil,
                    $p->denda_tampil <= 0 ? '' : ($p->sudah_bayar ? 'Lunas' : ($p->sudah_kembali ? 'Belum dibayar' : 'Berjalan')),
                ];
            });

        $judul = 'Data Peminjaman Buku — '.self::STATUS[$status]
            .($tanggal ? ' — tanggal pinjam '.$tanggal : '');

        return ExcelExporter::unduh('peminjaman-'.now()->format('Ymd'), 'Peminjaman', $judul, [
            ['No', 6, 'angka-tengah'], ['Nickname', 22], ['NIM', 16, 'teks-tengah'], ['Fakultas', 30], ['No. Telepon', 16, 'teks-tengah'],
            ['Judul Buku', 48], ['No Induk', 16, 'teks-tengah'], ['Lokasi', 12, 'teks-tengah'],
            ['Tgl Pinjam', 13, 'tanggal'], ['Batas Kembali', 13, 'tanggal'], ['Tgl Dikembalikan', 15, 'tanggal'],
            ['Status', 14, 'teks-tengah'], ['Denda (Rp)', 14, 'rupiah'], ['Status Denda', 15, 'teks-tengah'],
        ], $baris);
    }

    /** @return array{0:string,1:?string,2:?string,3:string} */
    private function masukan(Request $request): array
    {
        $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_keys(self::STATUS))],
            'tampil' => ['nullable', 'in:daftar,mahasiswa'],
            'tanggal' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tampil = $request->query('tampil', 'daftar');

        return [
            // tab Per Mahasiswa membuka dengan mahasiswa yang SEDANG meminjam; tab daftar menampilkan semua
            $request->query('status', $tampil === 'mahasiswa' ? 'dipinjam' : 'semua'),
            $request->query('tanggal') ?: null,
            $request->query('q') ?: null,
            $tampil,
        ];
    }

    private function kueriDaftar(string $status, ?string $tanggal, ?string $q): Builder
    {
        return $this->saringStatus(Peminjaman::query(), $status)
            ->when($tanggal, fn ($w) => $w->where('tanggal_pinjam', $tanggal))
            ->when($q, fn ($w) => $w->where(fn ($x) => $x
                ->whereHas('akun', fn ($a) => $a->cari($q))
                ->orWhereHas('buku', fn ($b) => $b->cari($q))));
    }

    /** @param Builder|\Illuminate\Database\Eloquent\Relations\Relation $w */
    private function saringStatus($w, string $status)
    {
        return match ($status) {
            'dipinjam' => $w->aktif(),
            'segera' => $w->segera(),
            'terlambat' => $w->terlambat(),
            'denda' => $w->dendaBelumBayar(),
            'kembali' => $w->where('status_peminjaman', 'ya'),
            default => $w,
        };
    }
}
