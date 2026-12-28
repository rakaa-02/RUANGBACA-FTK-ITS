<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arti kolom status_peminjaman:
 *   menunggu  = permintaan anggota, belum diproses petugas
 *   disetujui = disetujui, buku disiapkan, belum diserahkan
 *   ditolak   = ditolak petugas
 *   tidak     = sudah diserahkan, belum dikembalikan (nilai database lama)
 *   terlambat = nilai database lama; aplikasi menghitung terlambat dari tanggal
 *   ya        = sudah dikembalikan
 * Hanya baris yang sudah diserahkan (tidak/terlambat/ya) yang punya tanggal pinjam dan batas kembali.
 */
class Peminjaman extends Model
{
    /** Denda per hari keterlambatan (rupiah). */
    public const DENDA_PER_HARI = 1000;

    /** Lama pinjam maksimal (hari), dihitung sejak buku diserahkan. */
    public const LAMA_PINJAM = 14;

    /** Jumlah maksimal buku yang boleh dipinjam/diminta seorang anggota pada saat bersamaan. */
    public const MAKS_PINJAM = 3;

    /** Buku sedang di tangan peminjam. */
    public const AKTIF = ['tidak', 'terlambat'];

    /** Sudah pernah diserahkan (aktif atau sudah kembali): inilah "transaksi peminjaman". */
    public const TRANSAKSI = ['ya', 'tidak', 'terlambat'];

    /** Eksemplar tidak tersedia: diminta, disiapkan, atau sedang dipinjam. */
    public const MENAHAN = ['menunggu', 'disetujui', 'tidak', 'terlambat'];

    protected $table = 'peminjaman';
    protected $primaryKey = 'id_peminjaman';

    const UPDATED_AT = null;

    protected $fillable = [
        'id_akun', 'id_buku', 'tanggal_permintaan', 'tanggal_pinjam', 'batas_pengembalian',
        'tanggal_dikembalikan', 'status_peminjaman', 'denda', 'tanggal_bayar', 'catatan_petugas',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_permintaan' => 'datetime',
            'tanggal_pinjam' => 'date',
            'batas_pengembalian' => 'date',
            'tanggal_dikembalikan' => 'date',
            'tanggal_bayar' => 'date',
            'denda' => 'integer',
        ];
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku');
    }

    /** Buku sedang dipinjam (sudah diserahkan, belum dikembalikan). */
    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereIn('status_peminjaman', self::AKTIF);
    }

    /** Transaksi nyata: sudah diserahkan, baik masih dipinjam maupun sudah kembali. */
    public function scopeTransaksi(Builder $q): Builder
    {
        return $q->whereIn('status_peminjaman', self::TRANSAKSI);
    }

    /** Eksemplar sedang tidak tersedia (diminta, disiapkan, atau dipinjam). */
    public function scopeMenahan(Builder $q): Builder
    {
        return $q->whereIn('status_peminjaman', self::MENAHAN);
    }

    public function scopeMenunggu(Builder $q): Builder
    {
        return $q->where('status_peminjaman', 'menunggu');
    }

    public function scopeDisetujui(Builder $q): Builder
    {
        return $q->where('status_peminjaman', 'disetujui');
    }

    /** Sudah dikembalikan, ada denda, dan belum dibayar. */
    public function scopeDendaBelumBayar(Builder $q): Builder
    {
        return $q->where('status_peminjaman', 'ya')->where('denda', '>', 0)->whereNull('tanggal_bayar');
    }

    /** Belum dikembalikan dan sudah lewat batas. */
    public function scopeTerlambat(Builder $q): Builder
    {
        return $q->aktif()->where('batas_pengembalian', '<', now()->toDateString());
    }

    /** Belum dikembalikan, batas kembali dalam $hari hari ke depan (termasuk hari ini). */
    public function scopeSegera(Builder $q, int $hari = 3): Builder
    {
        return $q->aktif()->whereBetween('batas_pengembalian', [now()->toDateString(), now()->addDays($hari)->toDateString()]);
    }

    public function getSudahBayarAttribute(): bool
    {
        return $this->tanggal_bayar !== null;
    }

    /** Denda sudah pasti (buku sudah kembali), >0, dan belum dibayar. */
    public function getButuhBayarAttribute(): bool
    {
        return $this->sudah_kembali && $this->denda > 0 && ! $this->sudah_bayar;
    }

    public function getSudahKembaliAttribute(): bool
    {
        return $this->status_peminjaman === 'ya';
    }

    /** Hari lewat batas (sampai hari ini bila belum kembali). */
    public function getHariTerlambatAttribute(): int
    {
        if ($this->batas_pengembalian === null) {
            return 0; // permintaan yang belum diserahkan belum punya batas
        }

        $batas = $this->batas_pengembalian->copy()->startOfDay();
        $akhir = ($this->tanggal_dikembalikan ?? now())->copy()->startOfDay();

        return max(0, (int) $batas->diffInDays($akhir, false));
    }

    /** Denda yang ditampilkan: nilai tersimpan bila sudah kembali, hitung berjalan bila belum. */
    public function getDendaTampilAttribute(): int
    {
        return $this->sudah_kembali ? $this->denda : $this->hari_terlambat * self::DENDA_PER_HARI;
    }

    /** menunggu | disetujui | ditolak | dipinjam | terlambat | dikembalikan */
    public function getLabelAttribute(): string
    {
        if (in_array($this->status_peminjaman, ['menunggu', 'disetujui', 'ditolak'], true)) {
            return $this->status_peminjaman;
        }

        if ($this->sudah_kembali) {
            return 'dikembalikan';
        }

        return $this->hari_terlambat > 0 ? 'terlambat' : 'dipinjam';
    }

    /** Sisa hari sampai batas (negatif bila lewat). */
    public function getSisaHariAttribute(): int
    {
        if ($this->batas_pengembalian === null) {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($this->batas_pengembalian->copy()->startOfDay(), false);
    }

    /** Alasan anggota belum boleh mengajukan peminjaman; null bila memenuhi syarat. */
    public static function alasanTidakLayak(int $idAkun): ?string
    {
        $milik = fn () => self::query()->where('id_akun', $idAkun);

        if ($milik()->terlambat()->exists()) {
            return 'Anda masih punya buku yang melewati batas kembali. Kembalikan dulu sebelum meminjam lagi.';
        }
        if ($milik()->dendaBelumBayar()->exists()) {
            return 'Anda masih punya denda yang belum dibayar. Selesaikan dulu di petugas ruang baca.';
        }
        if ($milik()->menahan()->count() >= self::MAKS_PINJAM) {
            return 'Batas '.self::MAKS_PINJAM.' buku (dipinjam atau sedang diajukan) sudah tercapai.';
        }

        return null;
    }

    public function tandaiBayar(): void
    {
        if ($this->butuh_bayar) {
            $this->update(['tanggal_bayar' => now()->toDateString()]);
        }
    }

    public function tandaiKembali(): void
    {
        if (! in_array($this->status_peminjaman, self::AKTIF, true)) {
            return; // hanya buku yang sedang dipinjam yang bisa dikembalikan
        }

        $hari = now()->startOfDay();
        $telat = max(0, (int) $this->batas_pengembalian->copy()->startOfDay()->diffInDays($hari, false));

        $this->update([
            'status_peminjaman' => 'ya',
            'tanggal_dikembalikan' => $hari->toDateString(),
            'denda' => $telat * self::DENDA_PER_HARI,
        ]);
    }
}
