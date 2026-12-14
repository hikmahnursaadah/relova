<?php
/**
 * Halaman toko publik milik Seller (fitur tambahan).
 * Hanya menampilkan produk yang Tersedia dan Publik, sama seperti katalog.
 */

declare(strict_types=1);

final class TokoModel
{
    public static function profil(int $sellerId): ?array
    {
        return Database::satu(
            "SELECT id, nama, dibuat_at FROM akun WHERE id = ? AND peran = 'pengguna' AND status = 'aktif'",
            [$sellerId]
        );
    }

    /** @return list<array> */
    public static function produk(int $sellerId): array
    {
        return Database::semua(
            "SELECT p.id, p.nama, p.harga, p.kondisi, p.ukuran_label, p.tanpa_label, p.ukuran_eu, p.dibuat_at,
                    t.nama AS tipe_nama,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id ORDER BY pf.urutan, pf.id LIMIT 1) AS sampul
               FROM produk p JOIN tipe t ON t.id = p.tipe_id
              WHERE p.seller_id = ? AND p.siklus = 'tersedia' AND p.visibilitas = 'publik'
              ORDER BY p.dibuat_at DESC, p.id DESC",
            [$sellerId]
        );
    }

    /** @return array{tersedia:int,terjual:int,rating:?float,jumlah_ulasan:int} */
    public static function ringkasan(int $sellerId): array
    {
        $tersedia = (int) Database::nilai(
            "SELECT COUNT(*) FROM produk WHERE seller_id = ? AND siklus = 'tersedia' AND visibilitas = 'publik'",
            [$sellerId]
        );
        $terjual = (int) Database::nilai(
            "SELECT COUNT(*) FROM pesanan WHERE seller_id = ? AND status = 'selesai'",
            [$sellerId]
        );
        $u = UlasanModel::ringkasan($sellerId);
        return [
            'tersedia' => $tersedia,
            'terjual' => $terjual,
            'rating' => $u['rating'],
            'jumlah_ulasan' => $u['jumlah'],
        ];
    }
}
