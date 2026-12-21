-- Jalankan SEKALI pada database yang sudah ada (lokal: rb_db / ruangbaca, dan database Wasmer lewat DB Explorer).
-- Menambah 2 kolom baru; data lama tidak berubah.

ALTER TABLE `akun`
  ADD COLUMN `no_telepon` VARCHAR(20) NULL DEFAULT NULL AFTER `NIM`;

ALTER TABLE `peminjaman`
  ADD COLUMN `tanggal_bayar` DATE NULL DEFAULT NULL AFTER `denda`;
