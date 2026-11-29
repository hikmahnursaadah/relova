<?php
/**
 * Mengisi data contoh untuk mencoba Relova di komputer sendiri. JANGAN dijalankan di server sungguhan.
 *
 * Jalankan dari Terminal Laragon, di folder proyek, SETELAH schema.sql diimpor:
 *   php tools/isi-contoh.php
 *
 * Yang dibuat:
 *   - 3 akun Pengguna (Sari, Budi, Dina) dan 1 Admin (akun pribadinya Dina, untuk mencoba konflik kepentingan)
 *   - 9 produk dengan foto contoh dari folder tools/contoh-foto
 * Semua akun memakai password yang sama, ditampilkan di akhir. Pesanan dan laporan tidak dibuat:
 * buat sendiri lewat aplikasi mengikuti docs/UAT.md.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/core/bootstrap.php';

const PASSWORD_CONTOH = 'relova123';

if ((int) Database::nilai('SELECT COUNT(*) FROM akun') > 0) {
    fwrite(STDERR, "Database sudah berisi akun. Data contoh hanya diisi ke database kosong.\n"
        . "Untuk mengulang: hapus database relova di phpMyAdmin, impor ulang database/schema.sql, lalu jalankan perintah ini lagi.\n");
    exit(1);
}

$akun = [
    'sari' => ['Sari Wulandari', 'sari@contoh.test', '+6281200000001'],
    'budi' => ['Budi Santoso', 'budi@contoh.test', '+6281200000002'],
    'dina' => ['Dina Pratiwi', 'dina@contoh.test', '+6581234567'],
];

// Nilai ukuran contoh per kode kolom (cm).
$ukuranContoh = [
    'lb' => 104, 'lebar_bahu' => 44, 'panjang_baju' => 68, 'panjang_lengan' => 21, 'lingkar_lengan' => 36,
    'lingkar_pinggang' => 72, 'lingkar_pinggul' => 96, 'lp' => 56, 'panjang_celana' => 98, 'bukaan_kaki' => 34,
    'panjang_rok' => 78, 'panjang_dress' => 128, 'panjang_jaket' => 70, 'panjang_cardigan' => 66, 'panjang_blazer' => 72,
    'panjang_insole' => 24.5, 'lebar_sepatu' => 9.5, 'panjang' => 38, 'lebar' => 12, 'tinggi' => 34, 'lingkar_kepala' => 57,
];

// [pemilik, tipe_id, nama, harga, kondisi, label, tanpa_label, eu, foto, deskripsi]
$produk = [
    ['sari', 1, 'Kaos katun putih polos', 85000, 'sangat_baik', 'M', 0, null, 'kaos',
     'Kaos katun tebal warna putih tulang. Dipakai beberapa kali, tidak ada noda kuning di ketiak maupun kerah.'],
    ['sari', 2, 'Kemeja flanel kotak merah bata', 120000, 'baik', 'L', 0, null, 'kemeja',
     'Flanel lembut, kancing lengkap. Ada sedikit serat berbulu di bagian siku karena pemakaian, tidak bolong.'],
    ['sari', 5, 'Celana jeans high waist biru tua', 150000, 'baik', '28', 0, null, 'celana',
     'Jeans potongan lurus dengan pinggang tinggi. Warna sedikit pudar di lutut, jahitan masih rapat semua.'],
    ['sari', 6, 'Rok plisket midi hijau zaitun', 95000, 'seperti_baru', null, 1, null, 'rok',
     'Rok plisket bahan ringan, pinggang karet. Label ukuran sudah dilepas, jadi silakan cek ukuran aktual.'],
    ['sari', 9, 'Jaket denim oversized', 175000, 'cukup_baik', 'XL', 0, null, 'jaket',
     'Jaket denim model longgar. Ada noda kecil samar di saku kiri bawah (terlihat di foto detail), sudah dicuci.'],
    ['sari', 12, 'Sneakers kanvas putih', 210000, 'baik', null, 0, 39.0, 'sepatu',
     'Sneakers kanvas putih, sol masih tebal. Sudah dicuci bersih, ada sedikit kekuningan di karet samping.'],
    ['sari', 17, 'Tote bag kanvas cokelat susu', 60000, 'sangat_baik', null, 0, null, 'tas',
     'Tote bag kanvas tebal dengan tali kulit sintetis. Muat laptop 14 inci. Bagian dalam bersih.'],
    ['dina', 8, 'Dress panjang motif bunga', 135000, 'sangat_baik', 'S', 0, null, 'dress',
     'Dress panjang bahan rayon adem dengan motif bunga kecil. Resleting belakang lancar, tidak ada sobek.'],
    ['dina', 21, 'Topi bucket krem', 45000, 'baik', 'All size', 0, null, 'topi',
     'Topi bucket bahan katun twill warna krem. Ada tali pengatur di dalam, cocok untuk lingkar kepala 55-58 cm.'],
];

$folderFoto = __DIR__ . '/contoh-foto';
$folderTujuan = config('path.upload_produk');
if (!is_dir($folderTujuan) && !mkdir($folderTujuan, 0775, true)) {
    fwrite(STDERR, "Folder uploads/produk tidak bisa dibuat.\n");
    exit(1);
}

$disalin = [];
try {
    Database::transaksi(static function (PDO $db) use ($akun, $produk, $ukuranContoh, $folderFoto, $folderTujuan, &$disalin): void {
        $hash = password_hash(PASSWORD_CONTOH, PASSWORD_DEFAULT);
        $id = [];
        $s = $db->prepare('INSERT INTO akun (nama, email, password_hash, telepon, telepon_setuju_at) VALUES (?, ?, ?, ?, NOW())');
        foreach ($akun as $kunci => [$nama, $email, $telepon]) {
            $s->execute([$nama, $email, $hash, $telepon]);
            $id[$kunci] = (int) $db->lastInsertId();
        }
        $db->prepare("INSERT INTO akun (peran, nama, email, password_hash, akun_pribadi_id) VALUES ('admin', ?, ?, ?, ?)")
           ->execute(['Admin Relova', 'admin@relova.test', $hash, $id['dina']]);

        $simpanProduk = $db->prepare(
            'INSERT INTO produk (seller_id, tipe_id, nama, harga, kondisi, deskripsi, ukuran_label, tanpa_label, ukuran_eu)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $simpanUkuran = $db->prepare('INSERT INTO produk_ukuran (produk_id, kolom_ukuran_id, nilai) VALUES (?, ?, ?)');
        $simpanFoto = $db->prepare('INSERT INTO produk_foto (produk_id, path, urutan) VALUES (?, ?, ?)');

        foreach ($produk as [$pemilik, $tipe, $nama, $harga, $kondisi, $label, $tanpaLabel, $eu, $foto, $deskripsi]) {
            $simpanProduk->execute([$id[$pemilik], $tipe, $nama, $harga, $kondisi, $deskripsi, $label, $tanpaLabel, $eu]);
            $idProduk = (int) $db->lastInsertId();
            foreach (KategoriModel::kolomTipe($tipe) as $kolom) {
                $simpanUkuran->execute([$idProduk, $kolom['id'], $ukuranContoh[$kolom['kode']]]);
            }
            foreach ([1, 2] as $urutan) {
                $namaBaru = bin2hex(random_bytes(16)) . '.jpg';
                if (!copy("$folderFoto/$foto-$urutan.jpg", "$folderTujuan/$namaBaru")) {
                    throw new RuntimeException("Foto contoh $foto-$urutan.jpg gagal disalin.");
                }
                $disalin[] = "$folderTujuan/$namaBaru";
                $simpanFoto->execute([$idProduk, $namaBaru, $urutan]);
            }
        }
    });
} catch (Throwable $e) {
    foreach ($disalin as $file) {
        @unlink($file);
    }
    fwrite(STDERR, 'Gagal mengisi data contoh: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Data contoh berhasil dibuat.\n\n";
echo "Password semua akun: " . PASSWORD_CONTOH . "\n";
echo "  Pengguna (penjual)        sari@contoh.test\n";
echo "  Pengguna (pembeli)        budi@contoh.test\n";
echo "  Pengguna (akun pribadi Admin) dina@contoh.test\n";
echo "  Admin                     admin@relova.test\n";
