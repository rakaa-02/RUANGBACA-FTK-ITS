# Ruang Baca FTK — Sistem Informasi Perpustakaan (Laravel 13)

Panduan singkat: cara memasang pembaruan, serta peta file untuk bahan presentasi.

## Pembaruan v12: notifikasi, muat ulang otomatis, footer
1. Salin isi zip ke folder proyek (Replace). Pastikan `database/tambah-notifikasi.sql` sudah dijalankan.
2. `php artisan route:clear`, `php artisan view:clear`, `php artisan config:clear`, lalu Ctrl+F5.
3. Muat ulang otomatis (lokal): sekali `npm install -D vite`, lalu jalankan `npx vite --config vite.reload.config.mjs`
   di terminal kedua, di samping `php artisan serve`. Butuh `APP_ENV=local`.
4. Footer: gambar latar di `public/img/footer-bg.jpg`, logo di `public/img/logo-its.png`, kontak di `config/kontak.php`,
   profil dan jam di `config/tentang.php`.

## Pembaruan v11: lebar layar, Tentang Kami
1. Salin isi zip ke folder proyek (Replace). Tidak ada perubahan database. `config/ruangbaca.php` tidak ditimpa.
2. Ganti teks "(contoh)" di `config/tentang.php`. Kunci `profil` dan `jam_buka` di `config/ruangbaca.php` tidak dipakai lagi.
3. `php artisan view:clear`, `php artisan config:clear`, lalu Ctrl+F5.

## Pembaruan v9: susunan beranda
1. Salin isi zip ke folder proyek (Replace). Tidak ada perubahan database.
2. Taruh logo ITS resmi di `public/img/logo-its.png` (atau `.svg`).
3. Isi `config/ruangbaca.php` (jam buka, alamat, peta, pengumuman, agenda). Yang kosong disembunyikan.
4. `php artisan route:clear`, `php artisan view:clear`, `php artisan config:clear`, lalu Ctrl+F5.

## Pembaruan v8: pop-up masuk/daftar, notifikasi, desain
Syarat: v7 (bagian di bawah) sudah terpasang.
1. Ekspor cadangan database, lalu jalankan `database/tambah-notifikasi.sql` **sekali** (lokal dan Wasmer).
   Hanya membuat tabel baru `notifikasi_admin`. Tanpa ini, halaman detail pengajuan akan error.
2. Salin isi zip ke folder proyek (Replace), lalu hapus `resources/views/auth/daftar.blade.php`.
3. `php artisan route:clear`, `php artisan view:clear`, `php artisan config:clear`, lalu tekan Ctrl+F5 di browser.

## 0. Pembaruan v7: autentikasi
1. **Ekspor cadangan database.**
2. Pastikan `database/ubah-peminjaman.sql` (tahap 2) sudah dijalankan. Jangan jalankan dua kali.
3. Jalankan `database/tambah-peran.sql` **sekali** (lokal dan Wasmer). Akun petugas lama menjadi `admin`.
4. Salin isi zip ke folder proyek (Replace), lalu hapus `resources/views/auth/login.blade.php`.
5. `php artisan route:clear`, `php artisan view:clear`, `php artisan config:clear`.

| Fitur | Admin | Petugas |
|---|---|---|
| Permintaan, peminjaman loket, pengembalian, denda, buku dipinjam | ya | ya |
| Akun mahasiswa: lihat, tambah, ubah (termasuk reset password) | ya | ya |
| Hapus akun mahasiswa, hapus catatan peminjaman | ya | tidak |
| Tambah/ubah/hapus/export buku (petugas hanya melihat) | ya | tidak |
| Kelola akun admin & petugas, dashboard analitik | ya | tidak |

Aturan pinjam anggota: tidak ada buku terlambat, tidak ada denda belum dibayar, maksimal 3 buku
(`Peminjaman::MAKS_PINJAM`).

## 1. Memasang pembaruan sebelumnya (v5)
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
