# Ruang Baca FTK — Sistem Informasi Perpustakaan (Laravel 13)

Panduan singkat: cara memasang pembaruan, serta peta file untuk bahan presentasi.

## 1. Memasang pembaruan ini (v5)
1. **Ekspor cadangan database** dulu.
2. Jalankan `database/tambah-kolom.sql` **sekali** pada database (HeidiSQL/phpMyAdmin → tab SQL).
   Lakukan juga di database Wasmer lewat **DB Explorer → SQL**.
   Isinya menambah 2 kolom: `akun.no_telepon` dan `peminjaman.tanggal_bayar`.
   (Atau impor ulang `rb_db_v5.sql` pada database kosong: sudah memuat kolom tersebut.)
3. Salin isi zip ke folder proyek (Replace). Logo Anda tidak ikut tertimpa karena tidak ada di zip.
4. Hapus file yang sudah tidak dipakai (daftar di bawah).
5. `php artisan config:clear`, lalu `php artisan serve` dan coba.
6. Kirim ke GitHub: `git add -A`, `git commit -m "v5"`, `git push` → Wasmer memasang otomatis.

Jika tampilan di browser/Wasmer belum berubah setelah push: tekan Ctrl+F5 (di iPad/iPhone: tutup tab lalu buka lagi).
Alamat CSS/JS sudah memakai nomor versi otomatis, jadi file baru selalu terbaca. Bila masih lama, di dashboard Wasmer
buka Settings → CDN Cache lalu bersihkan cache.

### File yang boleh dihapus dari proyek
- `database/migrations/` (seluruh isi) dan `database/seeders/DatabaseSeeder.php`, `database/bersihkan-tabel.sql`
- `resources/views/admin/peminjam/index.blade.php` (digabung ke halaman Buku Dipinjam)
- `resources/views/welcome.blade.php`, `app/Models/User.php`, `database/factories/UserFactory.php`,
  `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` (bawaan Laravel, tidak dipakai)

Jangan hapus `package.json`, `vite.config.js`, `resources/css`, `resources/js`: dipakai proses build di Wasmer.

## 2. Database: 4 tabel
| Tabel | Isi |
|---|---|
| `admin` | akun petugas |
| `akun` | akun mahasiswa (dibuat admin), termasuk `no_telepon` |
| `buku` | data buku; `tanggal` = tanggal masuk (diisi otomatis, tidak bisa diubah) |
| `peminjaman` | catatan pinjam/kembali; `denda`, `tanggal_bayar` (kosong = belum dibayar) |

## 3. Peta file (untuk presentasi)
| Bagian | Lokasi | Fungsi |
|---|---|---|
| Routes | `routes/web.php` | daftar alamat halaman; admin dan mahasiswa dipisah |
| Hak akses | `app/Http/Middleware/PeranMiddleware.php` | mahasiswa tidak bisa membuka halaman admin, dan sebaliknya |
| Login | `app/Http/Controllers/AuthController.php` | cek username/password, pilih peran |
| Model | `app/Models/` (Admin, Akun, Buku, Peminjaman) | satu model = satu tabel; aturan denda ada di `Peminjaman.php` |
| Controller admin | `app/Http/Controllers/Admin/` | Dashboard, Buku, Peminjaman, Dipinjam, Peminjam (detail), Anggota (akun mahasiswa) |
| Controller mahasiswa | `app/Http/Controllers/Visitor/BerandaController.php` | buku yang dipinjam mahasiswa itu sendiri |
| Export Excel | `app/Services/ExcelExporter.php`, `XlsxExporter.php` | membuat file Excel yang rapi |
| Tampilan | `resources/views/` | halaman (Blade); `layouts/` kerangka, `admin/`, `visitor/`, `auth/` |
| Gaya & skrip | `public/css/app.css`, `public/js/app.js` | warna biru, tampilan responsif, menu HP |

Alur: **Browser → routes → middleware → controller → model → database**, lalu controller mengirim data ke **view**.

## 4. Aturan yang dipakai (mudah diubah)
- Denda Rp 1.000 per hari terlambat: `Peminjaman::DENDA_PER_HARI` di `app/Models/Peminjaman.php`.
- Denda menjadi pasti setelah buku dikembalikan. Admin menekan **Tandai Dibayar** → status **Sudah dibayar** dan tanggal bayar tersimpan.
- "Segera jatuh tempo" = batas kembali dalam 3 hari: `scopeSegera` di `Peminjaman.php`.
- Satu buku (satu baris di tabel `buku`) tidak bisa dipinjam lagi sebelum dikembalikan.
- Nomor telepon wajib saat membuat/mengubah akun mahasiswa; disimpan dalam bentuk `08xxxxxxxxxx`.
- Tombol **WhatsApp** membuka chat dengan pesan pengingat yang sudah terisi.

## 5. Pengaturan server (Wasmer)
Environment variables: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`.
`config/session.php` = `cookie`, `config/cache.php` = `array`, `config/queue.php` = `sync` (tanpa tabel tambahan).
