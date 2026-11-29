<?php
/**
 * Kesalahan yang pesannya aman dan memang ditujukan untuk pengguna.
 *
 * Contoh:
 *   throw new GagalException('Produk ini sudah dipesan orang lain. Silakan pilih produk lain.', 409);
 *   throw new GagalException('Periksa kembali isian Anda.', 422, ['harga' => 'Harga minimal Rp1.000.']);
 *
 * Kode HTTP:
 *   400 permintaan tidak lengkap · 401 belum login · 403 tidak berhak
 *   404 data tidak ditemukan     · 405 metode salah  · 409 bentrok dengan data terbaru
 *   419 token keamanan kedaluwarsa · 422 isian tidak valid
 */

declare(strict_types=1);

final class GagalException extends RuntimeException
{
    /**
     * @param array<string,string> $galat Pesan per kolom form.
     */
    public function __construct(
        string $pesan,
        public readonly int $kodeHttp = 400,
        public readonly array $galat = []
    ) {
        parent::__construct($pesan);
    }
}
