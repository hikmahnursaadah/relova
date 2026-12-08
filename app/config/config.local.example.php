<?php
/**
 * Contoh konfigurasi lokal.
 *
 * Salin file ini menjadi "config.local.php" di folder yang sama,
 * lalu sesuaikan isinya dengan komputer Anda.
 * File config.local.php tidak perlu dibagikan ke orang lain.
 */

return [
    // Alamat situs tanpa garis miring di akhir.
    // Laragon membuat alamat ini otomatis dari nama folder proyek.
    'base_url' => 'http://localhost/relova',

    // true  = tampilkan detail kesalahan (untuk pengembangan).
    // false = sembunyikan detail kesalahan (untuk penilaian/presentasi).
    'debug' => true,

    // Sesuaikan dengan host, port, user, dan password MySQL lokal Anda.
    // Password kosong hanya benar jika MySQL memang dikonfigurasi tanpa password.
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'nama'     => 'relova',
        'user'     => 'root',
        'password' => '',
    ],
];
