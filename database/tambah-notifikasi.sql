-- Jalankan SATU KALI. Hanya membuat 1 tabel baru; tabel lama tidak disentuh.
-- Notifikasinya berasal dari pengajuan di tabel `peminjaman`; tabel ini menyimpan
-- per akun admin/petugas: kapan toast ditampilkan dan kapan dibaca.

CREATE TABLE IF NOT EXISTS `notifikasi_admin` (
  `id_admin` INT UNSIGNED NOT NULL,
  `id_peminjaman` INT UNSIGNED NOT NULL,
  `ditampilkan_pada` DATETIME NULL DEFAULT NULL,
  `dibaca_pada` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id_admin`, `id_peminjaman`)
);
