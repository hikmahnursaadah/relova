<?php
/**
 * Wishlist (daftar simpan) akun. Satu produk hanya bisa disimpan sekali
 * per akun; dijaga UNIQUE (akun_id, produk_id).
 */

declare(strict_types=1);

final class WishlistModel
{
    /** @return list<array> */
    public static function item(int $akunId): array
    {
        $baris = Database::semua(
            "SELECT w.produk_id, w.dibuat_at AS disimpan_at, p.nama, p.harga, p.siklus, p.visibilitas, p.seller_id,
                    p.kondisi, p.ukuran_label, p.tanpa_label, p.ukuran_eu, t.nama AS tipe_nama, a.nama AS seller_nama,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id ORDER BY pf.urutan, pf.id LIMIT 1) AS sampul
               FROM wishlist w
               JOIN produk p ON p.id = w.produk_id
               JOIN tipe t ON t.id = p.tipe_id
               JOIN akun a ON a.id = p.seller_id
              WHERE w.akun_id = ?
              ORDER BY w.dibuat_at DESC, w.id DESC",
            [$akunId]
        );
        foreach ($baris as &$b) {
            $b['tersedia'] = $b['siklus'] === 'tersedia'
                && $b['visibilitas'] === 'publik'
                && (int) $b['seller_id'] !== $akunId;
        }
        return $baris;
    }

    public static function jumlah(int $akunId): int
    {
        return (int) Database::nilai('SELECT COUNT(*) FROM wishlist WHERE akun_id = ?', [$akunId]);
    }

    public static function punya(int $akunId, int $produkId): bool
    {
        return (int) Database::nilai(
            'SELECT COUNT(*) FROM wishlist WHERE akun_id = ? AND produk_id = ?',
            [$akunId, $produkId]
        ) > 0;
    }

    /** @return bool true bila produk sekarang tersimpan, false bila dihapus. */
    public static function toggle(int $akunId, int $produkId): bool
    {
        if (self::punya($akunId, $produkId)) {
            Database::jalankan('DELETE FROM wishlist WHERE akun_id = ? AND produk_id = ?', [$akunId, $produkId]);
            return false;
        }

        $p = Database::satu('SELECT id, seller_id, siklus, visibilitas FROM produk WHERE id = ?', [$produkId]);
        if ($p === null) {
            throw new GagalException('Produk tidak ditemukan.', 404);
        }
        if ((int) $p['seller_id'] === $akunId) {
            throw new GagalException('Anda tidak bisa menyimpan produk milik sendiri.', 403);
        }
        if ($p['siklus'] !== 'tersedia' || $p['visibilitas'] !== 'publik') {
            throw new GagalException('Produk ini sudah tidak tersedia.', 409);
        }
        Database::jalankan(
            'INSERT INTO wishlist (akun_id, produk_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE dibuat_at = dibuat_at',
            [$akunId, $produkId]
        );
        return true;
    }
}
