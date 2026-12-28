-- Jalankan SATU KALI setelah ekspor cadangan database. Hanya menambah 1 kolom; data lama tetap utuh.
-- Semua akun petugas yang SUDAH ADA menjadi 'admin'. Akun baru bawaannya 'petugas' (hak paling kecil).

ALTER TABLE `admin`
  ADD COLUMN `role` ENUM('admin','petugas') NOT NULL DEFAULT 'petugas';

UPDATE `admin` SET `role` = 'admin';
