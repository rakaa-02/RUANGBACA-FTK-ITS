<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $table = 'admin';
    protected $primaryKey = 'id_admin';

    const UPDATED_AT = null; // tabel lama hanya punya created_at

    protected $fillable = ['username', 'password', 'nama_lengkap', 'email', 'role'];
    protected $hidden = ['password'];

    public const PERAN = ['admin' => 'Admin', 'petugas' => 'Petugas'];

    /**
     * Peran akun ini. Sebelum database/tambah-peran.sql dijalankan, kolom `role` belum ada
     * dan semua akun diperlakukan sebagai admin (sama seperti perilaku lama).
     */
    public function peran(): string
    {
        if (! array_key_exists('role', $this->getAttributes())) {
            return 'admin';
        }

        return $this->role === 'admin' ? 'admin' : 'petugas';
    }
}
