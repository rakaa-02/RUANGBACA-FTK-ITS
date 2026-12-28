<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buku extends Model
{
    protected $table = 'buku';
    protected $primaryKey = 'id_buku';
    public $timestamps = false; // tabel lama memakai kolom `tanggal` sebagai tanggal masuk

    protected $fillable = [
        'tanggal', 'judul', 'pengarang', 'kota_terbit', 'penerbit', 'tahun_terbit',
        'no_class', 'no_induk', 'deskripsi_fisik', 'isbn', 'lokasi',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /** Singkatan yang tetap kapital saat judul HURUF KAPITAL SEMUA dirapikan. */
    private const SINGKATAN = ['ITS', 'FTK', 'IEEE', 'ASME', 'ASCE', 'AISC', 'API', 'ISO', 'ABS', 'BKI', 'IMO', 'SOLAS', 'MARPOL', 'STCW', 'ANSI', 'AWS', 'ASTM', 'CAD', 'CAE', 'FEM', 'CFD', 'ANSYS', 'AI', 'IT', 'UK', 'USA', 'OTC', 'OMAE', 'ISOPE', 'SNI', 'RI'];

    private const KATA_KECIL = ['a', 'an', 'and', 'as', 'at', 'by', 'for', 'from', 'in', 'of', 'on', 'or', 'the', 'to', 'with', 'dan', 'di', 'ke', 'dari', 'untuk', 'yang', 'pada', 'dengan', 'atau'];

    /** Judul untuk tampilan publik. Data di database tidak diubah. */
    public function getJudulTampilAttribute(): string
    {
        $judul = trim((string) $this->judul);
        // hanya judul yang seluruhnya kapital yang dirapikan
        if ($judul === '' || mb_strtoupper($judul) !== $judul) {
            return $judul;
        }

        $awal = true;

        return preg_replace_callback('/[\p{L}\p{N}][\p{L}\p{N}\'’.]*|[:.?!\-–—(]/u', function ($m) use (&$awal) {
            $kata = $m[0];
            if (! preg_match('/[\p{L}\p{N}]/u', $kata)) {
                $awal = $awal || in_array($kata, [':', '.', '?', '!'], true);

                return $kata;
            }

            $pertama = $awal;
            $awal = false;
            $inti = rtrim($kata, '.');
            $kecil = mb_strtolower($kata);

            if (! $pertama && in_array(mb_strtolower($inti), self::KATA_KECIL, true)) {
                return $kecil;
            }
            if (in_array($inti, self::SINGKATAN, true)
                || preg_match('/\p{N}/u', $inti)                        // 3D, ISO9001, 14TH
                || preg_match('/^(?:\p{L}\.)+\p{L}?$/u', $inti)           // U.S, S.N.I
                || preg_match('/^(?=[IVXL]{2,}$)X{0,3}(IX|IV|V?I{0,3})$/', $inti) // II, VIII, XIV
                || ! preg_match('/[AIUEOY]/u', $inti)) {                 // tanpa vokal: CFRP, DNV
                return preg_match('/^\d+(TH|ST|ND|RD)$/', $inti) ? $kecil : $kata;
            }

            return mb_strtoupper(mb_substr($kata, 0, 1)).mb_substr($kecil, 1);
        }, $judul);
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'id_buku');
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        if (! $kata) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('judul', 'like', "%{$kata}%")
            ->orWhere('no_induk', 'like', "%{$kata}%")
            ->orWhere('pengarang', 'like', "%{$kata}%")
            ->orWhere('lokasi', 'like', "%{$kata}%"));
    }
}
