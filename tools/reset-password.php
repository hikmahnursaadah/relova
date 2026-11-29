<?php
/**
 * Mengganti password sebuah akun (asumsi Tahap 0, A03).
 * Relova tidak punya fitur lupa password, jadi reset dilakukan Pengelola Sistem.
 *
 * Jalankan dari Terminal Laragon, di folder proyek:
 *   php tools/reset-password.php --email=sari@contoh.com
 *
 * Password baru diminta setelah perintah dijalankan.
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

$opsi  = getopt('', ['email:']);
$email = strtolower(trim((string) ($opsi['email'] ?? '')));

if ($email === '') {
    keluar('Sebutkan email akun. Contoh: php tools/reset-password.php --email=sari@contoh.com');
}

$akun = Database::satu('SELECT id, nama FROM akun WHERE email = ?', [$email]);
if ($akun === null) {
    keluar('Akun dengan email itu tidak ditemukan.');
}

$batasPw = config('batas.password');
fwrite(STDOUT, "Password baru untuk {$akun['nama']} ({$batasPw['min']}–{$batasPw['maks']} karakter): ");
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
    'UPDATE akun SET password_hash = ? WHERE id = ?',
    [password_hash($password, PASSWORD_DEFAULT), $akun['id']]
);

keluar('Password berhasil diganti. Beri tahu pemilik akun lewat jalur yang aman.', 0);
