<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Akun mahasiswa/siswa (pengunjung). Dibuat oleh admin. */
class Akun extends Model
{
    protected $table = 'akun';

    const UPDATED_AT = null;

    protected $fillable = ['Nickname', 'Password', 'Fakultas', 'NIM', 'no_telepon'];
    protected $hidden = ['Password'];

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'id_akun');
    }

    /** Rapikan nomor HP ke bentuk 08xxxxxxxxxx (terima 08.., 628.., +628.., spasi/tanda hubung). */
    public static function rapikanTelepon(?string $nomor): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);
        if ($angka === '') {
            return null;
        }
        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif (! str_starts_with($angka, '0')) {
            $angka = '0'.$angka;
        }

        return $angka;
    }

    /** Tautan WhatsApp (wa.me) dengan pesan awal; null bila nomor belum diisi. */
    public function linkWa(?string $pesan = null): ?string
    {
        $nomor = self::rapikanTelepon($this->no_telepon);
        if (! $nomor) {
            return null;
        }

        return 'https://wa.me/62'.substr($nomor, 1).($pesan ? '?text='.rawurlencode($pesan) : '');
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        if (! $kata) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('Nickname', 'like', "%{$kata}%")
            ->orWhere('NIM', 'like', "%{$kata}%")
            ->orWhere('no_telepon', 'like', "%{$kata}%")
            ->orWhere('Fakultas', 'like', "%{$kata}%"));
    }
}
