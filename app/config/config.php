<?php
/**
 * Konfigurasi utama Relova.
 *
 * Semua batas angka dari SKS bagian 15 dikumpulkan di sini, supaya
 * validasi frontend dan backend memakai sumber yang sama.
 * Nilai yang berbeda per komputer ada di config.local.php.
 */

declare(strict_types=1);

$fileLokal = __DIR__ . '/config.local.php';
if (!is_file($fileLokal)) {
    http_response_code(500);
    exit('File app/config/config.local.php belum ada. '
       . 'Salin app/config/config.local.example.php menjadi config.local.php, lalu sesuaikan isinya.');
}
$lokal = require $fileLokal;

$root = dirname(__DIR__, 2);

return [
    'app' => [
        'nama'       => 'Relova',
        'base_url'   => rtrim((string) $lokal['base_url'], '/'),
        'debug'      => (bool) ($lokal['debug'] ?? false),
        'zona_waktu' => 'Asia/Jakarta',
    ],

    'db' => $lokal['db'],

    // Lokasi folder di server (BRD 10.1).
    'path' => [
        'root'             => $root,
        'views'            => $root . '/views',
        'upload_produk'    => $root . '/uploads/produk',
        'upload_profil'    => $root . '/uploads/profil',
        'storage_snapshot' => $root . '/storage/snapshots',   // privat
        'storage_lampiran' => $root . '/storage/lampiran',    // privat
        'storage_log'      => $root . '/storage/log',
    ],

    // Alamat URL untuk file yang boleh dibuka langsung.
    'url' => [
        'upload_produk' => '/uploads/produk',
        'upload_profil' => '/uploads/profil',
        'assets'        => '/assets',
    ],

    'session' => [
        'nama' => 'RELOVASESSID',
    ],

    // Batas data dan validasi (SKS 15).
    'batas' => [
        // 15.1 Akun
        'nama_akun'      => ['min' => 3, 'maks' => 50],
        'email_maks'     => 100,
        'password'       => ['min' => 8, 'maks' => 64],
        'telepon_digit'  => ['min' => 8, 'maks' => 15],

        // Foto (produk, profil, lampiran)
        'foto_maks_byte' => 2 * 1024 * 1024,
        'foto_mime'      => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ],

        // 15.2 Produk
        'nama_produk'       => ['min' => 5, 'maks' => 100],
        'deskripsi_produk'  => ['min' => 20, 'maks' => 2000],
        'harga'             => ['min' => 1000, 'maks' => 50000000],
        'foto_produk'       => ['min' => 1, 'maks' => 30],
        'ukuran_label_maks' => 10,
        'ukuran_eu'         => ['min' => 20, 'maks' => 50],
        'pengukuran'        => ['min' => 1, 'maks' => 300],

        // 15.3 Pesanan
        'catatan_buyer_maks' => 500,
        'keterangan_alasan'  => ['min' => 10, 'maks' => 300],

        // 15.3 Checkout, pengiriman, dan ulasan (fitur tambahan)
        'nama_penerima' => ['min' => 3, 'maks' => 50],
        'alamat'        => ['min' => 10, 'maks' => 255],
        'kota'          => ['min' => 3, 'maks' => 80],
        'kode_pos'      => ['min' => 3, 'maks' => 10],
        'kurir'         => ['min' => 2, 'maks' => 50],
        'nomor_resi'    => ['min' => 3, 'maks' => 60],
        'komentar_ulasan' => ['min' => 1, 'maks' => 1000],

        // 15.4 Laporan
        'deskripsi_laporan'  => ['min' => 20, 'maks' => 2000],
        'tanggapan_laporan'  => ['min' => 1, 'maks' => 1000],
        'foto_lampiran_maks' => 5,
    ],

    // Batas waktu dalam jam (SKS 6.5 dan 15.5). Hanya dipakai untuk memeriksa
    // syarat dan menampilkan penanda; tidak pernah mengubah status otomatis.
    'waktu' => [
        'verifikasi_pengiriman_jam'   => 7 * 24,
        'verifikasi_serah_terima_jam' => 3 * 24,
        'batas_laporan_jam'           => 48,
    ],

    // Jumlah data per halaman.
    'paginasi' => [
        'beranda'  => 12,
        'jelajahi' => 24,
        'admin'    => 30,
    ],

    // Pustaka animasi untuk halaman Pengguna (atas permintaan pemilik proyek, mengubah NFR-08).
    // Jika file ada di assets/vendor, file lokal yang dipakai (berguna saat tanpa internet);
    // jika tidak, diambil dari CDN. Jika keduanya gagal, halaman tetap berfungsi tanpa animasi.
    // Font judul (Lexend) dan teks (Nunito Sans). Tanpa internet, font cadangan sistem dipakai.
    'font_url' => 'https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&family=Nunito+Sans:ital,opsz,wght@0,6..12,200..1000;1,6..12,200..1000&display=swap',

    'pustaka_gerak' => [
        'gsap.min.js'          => 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js',
        'ScrollTrigger.min.js' => 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js',
        'lenis.min.js'         => 'https://cdn.jsdelivr.net/npm/lenis@1.3.23/dist/lenis.min.js',
    ],
];
