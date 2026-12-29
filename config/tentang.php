<?php

/**
 * Isi bagian "Tentang Kami". SEMUA TEKS DI BAWAH MASIH CONTOH: ganti dengan data asli,
 * lalu hapus tanda "(contoh)". Teks bertanda petik satu (') ditulis \\'.
 * Setelah mengubah: php artisan config:clear
 */
return [
    'profil' => '(contoh) Ruang Baca FTK-ITS menyediakan koleksi buku dan prosiding bidang teknologi kelautan untuk mahasiswa dan dosen.',

    'visi' => '(contoh) Menjadi ruang baca rujukan di bidang teknologi kelautan.',

    'misi' => [
        '(contoh) Menyediakan koleksi yang relevan dengan kebutuhan perkuliahan dan penelitian.',
        '(contoh) Memberikan layanan peminjaman yang mudah dan tertib.',
        '(contoh) Merawat dan memperbarui data koleksi.',
    ],

    // ditampilkan di "Tentang Kami" dan di FAQ
    'jam_layanan' => [
        'Senin–Kamis (contoh)' => '08.00–16.00',
        'Jumat (contoh)' => '08.00–15.00',
        'Sabtu–Minggu (contoh)' => 'Tutup',
    ],

    // Foto: taruh file di folder public/img/ lalu tulis namanya, misalnya 'img/ruang-baca.jpg'
    'foto' => '',
];
