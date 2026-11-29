<?php
/**
 * Konfigurasi lokal Relova.
 */

return [
    // Alamat situs tanpa garis miring di akhir.
    'base_url' => 'http://localhost/relova',

    // true  = tampilkan detail kesalahan (untuk pengembangan).
    // false = sembunyikan detail kesalahan (untuk penilaian/presentasi).
    'debug' => true,

    // Bawaan MySQL di Laragon: pengguna "root" tanpa password.
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'nama'     => 'relova',
        'user'     => 'root',
        'password' => '',
    ],
];