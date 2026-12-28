<?php

/**
 * Isi beranda. Bagian yang KOSONG otomatis disembunyikan, jadi isi hanya dengan data yang benar.
 * Setelah mengubah file ini: php artisan config:clear
 */
return [
    // Contoh: ['Senin–Kamis' => '08.00–16.00', 'Jumat' => '08.00–15.00']
    'jam_buka' => [],

    // Teks singkat tentang ruang baca
    'profil' => '',

    'alamat' => '',

    // Alamat "src" dari Google Maps → Bagikan → Sematkan peta (diawali https://www.google.com/maps/embed)
    'peta' => '',

    // Syarat/cara perpanjangan. Belum ada fitur perpanjangan di sistem, jadi isi hanya bila layanannya ada.
    'perpanjangan' => '',

    // Contoh: [['tanggal' => '2027-01-04', 'judul' => 'Judul pengumuman', 'ket' => 'Keterangan (boleh kosong)']]
    'pengumuman' => [],
    'agenda' => [],
];
