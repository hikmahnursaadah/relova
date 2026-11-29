<?php
/**
 * Membuat akun Admin baru (SKS 3.2). Hanya untuk Pengelola Sistem.
 *
 * Jalankan dari Terminal Laragon, di folder proyek:
 *   php tools/buat-admin.php --nama="Admin Relova" --email=admin@relova.test
 *
 * Jika Admin ini juga punya akun Pengguna pribadi (untuk belanja/berjualan),
 * catat hubungannya supaya sistem bisa memblokir konflik kepentingan (SKS 9.3):
 *   php tools/buat-admin.php --nama="Admin Relova" --email=admin@relova.test --akun-pribadi=sari@contoh.com
 *
 * Password diminta setelah perintah dijalankan, tidak ditulis di perintah.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/core/bootstrap.php';

function keluar(string $pesan, int $kode = 1): never
{
    fwrite($kode === 0 ? STDOUT : STDERR, $pesan . PHP_EOL);
    exit($kode);
}

$opsi  = getopt('', ['nama:', 'email:', 'akun-pribadi::']);
$nama  = trim((string) ($opsi['nama'] ?? ''));
$email = strtolower(trim((string) ($opsi['email'] ?? '')));
$emailPribadi = strtolower(trim((string) ($opsi['akun-pribadi'] ?? '')));

// Validasi sesuai SKS 15.1.
$batasNama = config('batas.nama_akun');
if (mb_strlen($nama) < $batasNama['min'] || mb_strlen($nama) > $batasNama['maks']) {
    keluar("Nama wajib diisi, {$batasNama['min']}–{$batasNama['maks']} karakter. Contoh: --nama=\"Admin Relova\"");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > config('batas.email_maks')) {
    keluar('Email tidak valid. Contoh: --email=admin@relova.test');
}
if (Database::nilai('SELECT COUNT(*) FROM akun WHERE email = ?', [$email]) > 0) {
    keluar('Email ini sudah dipakai akun lain. Admin harus memakai email tersendiri.');
}

// Cari akun pribadi bila disebutkan.
$idPribadi = null;
if ($emailPribadi !== '') {
    $pribadi = Database::satu('SELECT id, peran FROM akun WHERE email = ?', [$emailPribadi]);
    if ($pribadi === null) {
        keluar('Akun pribadi dengan email itu tidak ditemukan.');
    }
    if ($pribadi['peran'] !== 'pengguna') {
        keluar('Akun pribadi harus akun Pengguna, bukan Admin.');
    }
    if (Database::nilai('SELECT COUNT(*) FROM akun WHERE akun_pribadi_id = ?', [$pribadi['id']]) > 0) {
        keluar('Akun pribadi itu sudah tercatat milik Admin lain.');
    }
    $idPribadi = (int) $pribadi['id'];
}

// Minta password dua kali.
$batasPw = config('batas.password');
fwrite(STDOUT, "Password Admin ({$batasPw['min']}–{$batasPw['maks']} karakter): ");
$password = rtrim((string) fgets(STDIN), "\r\n");
fwrite(STDOUT, 'Ulangi password: ');
$ulang = rtrim((string) fgets(STDIN), "\r\n");

if (strlen($password) < $batasPw['min'] || strlen($password) > $batasPw['maks']) {
    keluar("Password harus {$batasPw['min']}–{$batasPw['maks']} karakter.");
}
if ($password !== $ulang) {
    keluar('Kedua password tidak sama.');
}

Database::jalankan(
    'INSERT INTO akun (peran, nama, email, password_hash, akun_pribadi_id) VALUES (\'admin\', ?, ?, ?, ?)',
    [$nama, $email, password_hash($password, PASSWORD_DEFAULT), $idPribadi]
);

keluar('Akun Admin berhasil dibuat untuk ' . $email . '. Silakan login di ' . url('/masuk'), 0);
