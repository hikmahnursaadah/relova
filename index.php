<?php
/**
 * Pintu masuk tunggal Relova (BRD 10.1).
 *
 * Semua permintaan halaman dan API diteruskan ke file ini oleh .htaccess,
 * kecuali file yang memang ada di assets/ dan uploads/.
 */

declare(strict_types=1);

require __DIR__ . '/app/core/Router.php';

// Jenis permintaan ditentukan sebelum yang lain dimuat, supaya kesalahan
// apa pun pada permintaan API selalu dibalas dalam bentuk JSON.
$path = Router::pathSekarang();
define('RELOVA_API', Router::apakahApi($path));

require __DIR__ . '/app/core/bootstrap.php';

$router = new Router(require __DIR__ . '/app/config/routes.php');
$router->jalankan($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
