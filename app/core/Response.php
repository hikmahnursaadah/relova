<?php
/**
 * Pengirim respons JSON untuk semua endpoint API.
 *
 * Bentuk respons selalu sama:
 *   { "sukses": true|false, "data": ..., "pesan": "...", "galat": { "nama_kolom": "pesan" } }
 * "galat" berisi pesan per kolom form, supaya bisa ditampilkan di dekat kolomnya.
 */

declare(strict_types=1);

final class Response
{
    public static function json(bool $sukses, mixed $data, string $pesan, array $galat, int $kodeHttp): never
    {
        http_response_code($kodeHttp);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode(
            [
                'sukses' => $sukses,
                'data'   => $data,
                'pesan'  => $pesan,
                'galat'  => (object) $galat,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    public static function sukses(mixed $data = null, string $pesan = '', int $kodeHttp = 200): never
    {
        self::json(true, $data, $pesan, [], $kodeHttp);
    }

    /**
     * @param array<string,string> $galat
     */
    public static function gagal(string $pesan, int $kodeHttp = 400, array $galat = []): never
    {
        self::json(false, null, $pesan, $galat, $kodeHttp);
    }
}
