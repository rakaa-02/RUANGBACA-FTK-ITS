<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\Visitor;
use App\Http\Middleware\PeranMiddleware;
use Illuminate\Support\Facades\Route;

// ── Publik: beranda, katalog, detail buku (tanpa login) ─────────────
Route::get('/', [KatalogController::class, 'beranda'])->name('beranda');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');
Route::get('/buku/{buku}', [KatalogController::class, 'show'])->whereNumber('buku')->name('buku.show');

// Anggota masuk lewat modal. GET /login hanya mengarahkan ke beranda dengan modal terbuka.
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,masuk')->name('login.proses');
Route::get('/daftar', [AuthController::class, 'showDaftar'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:15,10,daftar')->name('daftar.proses');
Route::get('/lupa-password', [AuthController::class, 'lupaPassword'])->name('lupa');

// Pintu masuk admin & petugas: hanya memeriksa tabel `admin`; peran dibaca dari kolom `role`
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'loginAdmin'])->middleware('throttle:10,1,admin')->name('admin.login.proses');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Anggota (mahasiswa/siswa) ────────────────────────────────────────
Route::middleware(PeranMiddleware::class.':visitor')->group(function () {
    Route::post('/buku/{buku}/pinjam', [KatalogController::class, 'pinjam'])
        ->whereNumber('buku')->middleware('throttle:10,1,pinjam')->name('buku.pinjam');
    Route::get('/mahasiswa/status', [Visitor\BerandaController::class, 'status'])->name('visitor.status');
    Route::get('/mahasiswa/beranda', [Visitor\BerandaController::class, 'index'])->name('visitor.beranda');
});

// ── Khusus admin ─────────────────────────────────────────────────────
Route::middleware(PeranMiddleware::class.':admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/buku/export', [Admin\BukuController::class, 'export'])->name('buku.export');
    Route::resource('buku', Admin\BukuController::class)->except('index', 'show')->parameters(['buku' => 'buku']);

    Route::delete('/anggota/{akun}', [Admin\AnggotaController::class, 'destroy'])->name('anggota.destroy');
    Route::delete('/peminjaman/{peminjaman}', [Admin\PeminjamanController::class, 'destroy'])->name('peminjaman.destroy');

    Route::resource('petugas-akun', Admin\PetugasController::class)->except('show')
        ->parameters(['petugas-akun' => 'admin'])->names('pengelola');
});

// ── Admin dan petugas ────────────────────────────────────────────────
Route::middleware(PeranMiddleware::class.':admin,petugas')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/petugas', [Admin\PetugasDashboardController::class, 'index'])->name('petugas.dashboard');

    Route::get('/buku/cari', [Admin\BukuController::class, 'cari'])->name('buku.cari');
    Route::get('/buku', [Admin\BukuController::class, 'index'])->name('buku.index');

    Route::get('/permintaan', [Admin\PermintaanController::class, 'index'])->name('permintaan.index');
    Route::get('/permintaan/{peminjaman}', [Admin\PermintaanController::class, 'show'])->whereNumber('peminjaman')->name('permintaan.show');
    Route::post('/notifikasi/tarik', [Admin\NotifikasiController::class, 'tarik'])->name('notifikasi.tarik');
    Route::post('/notifikasi/baca-semua', [Admin\NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca');
    Route::patch('/permintaan/{peminjaman}/setujui', [Admin\PermintaanController::class, 'setujui'])->name('permintaan.setujui');
    Route::patch('/permintaan/{peminjaman}/tolak', [Admin\PermintaanController::class, 'tolak'])->name('permintaan.tolak');
    Route::patch('/permintaan/{peminjaman}/serahkan', [Admin\PermintaanController::class, 'serahkan'])->name('permintaan.serahkan');

    Route::get('/peminjaman', [Admin\PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman', [Admin\PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::patch('/peminjaman/{peminjaman}/kembalikan', [Admin\PeminjamanController::class, 'kembalikan'])->name('peminjaman.kembalikan');
    Route::patch('/peminjaman/{peminjaman}/bayar', [Admin\PeminjamanController::class, 'bayar'])->name('peminjaman.bayar');

    Route::get('/dipinjam/export', [Admin\DipinjamController::class, 'export'])->name('dipinjam.export');
    Route::get('/dipinjam', [Admin\DipinjamController::class, 'index'])->name('dipinjam');

    Route::resource('anggota', Admin\AnggotaController::class)->except('show', 'destroy')->parameters(['anggota' => 'akun']);

    Route::get('/peminjam/{akun}', [Admin\PeminjamController::class, 'show'])->name('peminjam.show');
});
