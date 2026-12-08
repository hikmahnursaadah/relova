<?php
/**
 * Persiapan yang dijalankan oleh semua permintaan (index.php) dan skrip tools/.
 *
 * Tugasnya: memuat konfigurasi, mengatur zona waktu, memuat kelas secara
 * otomatis, memulai session, dan menangani kesalahan yang tidak tertangkap.
 */

declare(strict_types=1);

define('RELOVA_ROOT', dirname(__DIR__, 2));

if (!defined('RELOVA_API')) {
    define('RELOVA_API', false);
}

$GLOBALS['relova_config'] = require RELOVA_ROOT . '/app/config/config.php';
$GLOBALS['relova_daftar'] = require RELOVA_ROOT . '/app/config/daftar.php';

/**
 * Mengambil nilai konfigurasi dengan kunci bertitik, misalnya config('batas.harga.min').
 */
function config(string $kunci, mixed $bawaan = null): mixed
{
    $nilai = $GLOBALS['relova_config'];
    foreach (explode('.', $kunci) as $bagian) {
        if (!is_array($nilai) || !array_key_exists($bagian, $nilai)) {
            return $bawaan;
        }
        $nilai = $nilai[$bagian];
    }
    return $nilai;
}

/**
 * Mengambil daftar nilai tetap dari app/config/daftar.php, misalnya daftar('status_pesanan').
 */
function daftar(string $kunci): array
{
    return $GLOBALS['relova_daftar'][$kunci] ?? [];
}

/**
 * Label bahasa Indonesia dari sebuah nilai, misalnya label('kondisi', 'baik') → "Baik".
 */
function label(string $namaDaftar, ?string $nilai): string
{
    if ($nilai === null) {
        return '';
    }
    return daftar($namaDaftar)[$nilai] ?? $nilai;
}

/**
 * Escape teks sebelum masuk HTML (mencegah XSS). Wajib untuk semua data dari pengguna.
 */
function e(mixed $teks): string
{
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * URL lengkap dari sebuah path, misalnya url('/masuk') → "http://relova.test/masuk".
 */
function url(string $path = '/'): string
{
    return config('app.base_url') . '/' . ltrim($path, '/');
}

/**
 * URL aset dengan penanda versi dari waktu ubah berkas. Dipakai untuk CSS/JS
 * agar browser tidak terus memakai berkas lama yang tersimpan di cache.
 */
function aset(string $path): string
{
    $berkas = dirname(__DIR__, 2) . '/' . ltrim($path, '/');
    $versi  = is_file($berkas) ? filemtime($berkas) : false;

    return url($path) . ($versi !== false ? '?v=' . $versi : '');
}

/**
 * Format Rupiah tanpa desimal, misalnya rupiah(150000) → "Rp150.000".
 */
function rupiah(int $angka): string
{
    return 'Rp' . number_format($angka, 0, ',', '.');
}

/**
 * Pindah ke halaman lain (kode 303, aman setelah POST).
 */
function alihkan(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/** Nilai teks dari form (POST). Selain teks dianggap kosong. */
function masukan(string $kunci): ?string
{
    $nilai = $_POST[$kunci] ?? null;
    return is_string($nilai) ? $nilai : null;
}

/** Nilai daftar dari form (POST), misalnya ukuran[lb]. */
function masukanDaftar(string $kunci): array
{
    $nilai = $_POST[$kunci] ?? [];
    return is_array($nilai) ? $nilai : [];
}

/** Nilai teks dari alamat (GET). */
function kueri(string $kunci): ?string
{
    $nilai = $_GET[$kunci] ?? null;
    return is_string($nilai) ? trim($nilai) : null;
}

/** Nilai daftar dari alamat (GET), misalnya label[]=M&label[]=L. */
function kueriDaftar(string $kunci): array
{
    $nilai = $_GET[$kunci] ?? [];
    return is_array($nilai) ? $nilai : [];
}

/**
 * Tanggal bahasa Indonesia, misalnya "29 Nov 2026, 14.30".
 */
function tanggal(?string $waktu, bool $denganJam = true): string
{
    if ($waktu === null || $waktu === '') {
        return '';
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($waktu);
    $teks = date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $denganJam ? $teks . ', ' . date('H.i', $t) : $teks;
}

/** Angka pengukuran tanpa nol berlebih, misalnya 52.0 → "52", 52.5 → "52,5". */
function angkaUkuran(float|string $angka): string
{
    $teks = number_format((float) $angka, 1, ',', '');
    return str_ends_with($teks, ',0') ? substr($teks, 0, -2) : $teks;
}

date_default_timezone_set((string) config('app.zona_waktu'));

error_reporting(E_ALL);
ini_set('display_errors', '0');   // kesalahan tidak pernah dicetak mentah ke halaman
ini_set('log_errors', '1');
ini_set('error_log', config('path.storage_log') . '/php-error.log');

// Kelas dicari di app/core, app/controllers, lalu app/models.
spl_autoload_register(static function (string $kelas): void {
    foreach (['core', 'controllers', 'models'] as $folder) {
        $file = RELOVA_ROOT . '/app/' . $folder . '/' . $kelas . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Peringatan PHP diperlakukan sebagai kesalahan, supaya tidak ada yang lolos diam-diam.
set_error_handler(static function (int $level, string $pesan, string $file, int $baris): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    throw new ErrorException($pesan, 0, $level, $file, $baris);
});

set_exception_handler(static function (Throwable $e): void {
    // Buang tampilan setengah jadi agar halaman galat tidak tercampur.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Skrip tools/ di terminal: tampilkan pesan teks biasa, bukan halaman HTML.
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Gagal: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n");
        if ($e instanceof PDOException && str_contains($e->getMessage(), 'could not find driver')) {
            fwrite(STDERR, "PHP di terminal ini belum memuat ekstensi pdo_mysql. Lihat bagian \"Terminal: could not find driver\" di README.md.\n");
        }
        exit(1);
    }

    if ($e instanceof GagalException) {
        $kode  = $e->kodeHttp;
        $pesan = $e->getMessage();
        $galat = $e->galat;
    } else {
        // Kesalahan teknis: catat lengkap di log, tampilkan pesan umum ke pengguna.
        error_log((string) $e);
        $kode  = 500;
        $galat = [];
        $pesan = config('app.debug')
            ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
            : 'Terjadi kesalahan di server. Silakan muat ulang halaman, atau coba lagi beberapa saat lagi.';
    }

    if (RELOVA_API) {
        Response::gagal($pesan, $kode, $galat);
    }

    try {
        View::tampil('halaman/galat', ['judul' => 'Ada kendala', 'kode' => $kode, 'pesan' => $pesan], Auth::adalahAdmin() ? 'admin' : 'utama', $kode);
    } catch (Throwable $lagi) {
        // Jika tampilan pun gagal (misalnya database mati), tampilkan versi paling sederhana.
        error_log((string) $lagi);
        http_response_code($kode);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Relova</title><p>'
            . e($pesan) . '</p><p><a href="' . e(url('/')) . '">Kembali ke Beranda</a></p></html>';
    }
});

// Session hanya untuk permintaan web, tidak untuk skrip tools/.
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $pakaiHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name((string) config('session.nama'));
    session_set_cookie_params([
        'lifetime' => 0,            // berakhir saat browser ditutup
        'path'     => '/',
        'secure'   => $pakaiHttps,  // hanya dikirim lewat HTTPS bila situs memakai HTTPS
        'httponly' => true,         // tidak bisa dibaca JavaScript
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}
