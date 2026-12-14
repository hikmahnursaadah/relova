<?php
/**
 * Keranjang belanja akun (fitur tambahan).
 *
 * Setiap barang preloved bersifat unik (produk.stok = 1), jadi keranjang
 * menyimpan satu baris per produk tanpa kolom jumlah. Keranjang disimpan
 * di database supaya tetap ada saat pengguna masuk dari perangkat lain.
 */

declare(strict_types=1);

final class KeranjangModel
{
    /** @return list<array> */
    public static function item(int $akunId): array
    {
        $baris = Database::semua(
            "SELECT k.produk_id, k.dibuat_at AS ditambahkan_at, p.nama, p.harga, p.siklus, p.visibilitas, p.seller_id,
                    p.kondisi, p.ukuran_label, p.tanpa_label, p.ukuran_eu, t.nama AS tipe_nama, a.nama AS seller_nama,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id ORDER BY pf.urutan, pf.id LIMIT 1) AS sampul
               FROM keranjang k
               JOIN produk p ON p.id = k.produk_id
               JOIN tipe t ON t.id = p.tipe_id
               JOIN akun a ON a.id = p.seller_id
              WHERE k.akun_id = ?
              ORDER BY k.dibuat_at DESC, k.id DESC",
            [$akunId]
        );
        foreach ($baris as &$b) {
            $b['tersedia'] = $b['siklus'] === 'tersedia'
                && $b['visibilitas'] === 'publik'
                && (int) $b['seller_id'] !== $akunId;
        }
        return $baris;
    }

    /** Barang di keranjang yang benar-benar bisa di-checkout. */
    public static function siapCheckout(int $akunId): array
    {
        return array_values(array_filter(self::item($akunId), static fn ($b) => $b['tersedia']));
    }

    public static function jumlah(int $akunId): int
    {
        return (int) Database::nilai('SELECT COUNT(*) FROM keranjang WHERE akun_id = ?', [$akunId]);
    }

    /** Menambah produk ke keranjang. Melempar GagalException bila tidak boleh. */
    public static function tambah(int $akunId, int $produkId): void
    {
        $p = Database::satu('SELECT id, seller_id, siklus, visibilitas, nama FROM produk WHERE id = ?', [$produkId]);
        if ($p === null) {
            throw new GagalException('Produk tidak ditemukan.', 404);
        }
        if ((int) $p['seller_id'] === $akunId) {
            throw new GagalException('Anda tidak bisa menambahkan produk milik sendiri ke keranjang.', 403);
        }
        if ($p['siklus'] !== 'tersedia' || $p['visibilitas'] !== 'publik') {
            throw new GagalException('Produk ini sedang dipesan orang lain atau sudah tidak tersedia.', 409);
        }
        Database::jalankan(
            'INSERT INTO keranjang (akun_id, produk_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE dibuat_at = CURRENT_TIMESTAMP',
            [$akunId, $produkId]
        );
    }

    public static function hapus(int $akunId, int $produkId): void
    {
        Database::jalankan('DELETE FROM keranjang WHERE akun_id = ? AND produk_id = ?', [$akunId, $produkId]);
    }

    public static function kosongkan(PDO $db, int $akunId): void
    {
        $db->prepare('DELETE FROM keranjang WHERE akun_id = ?')->execute([$akunId]);
    }

    /** Barang yang dipakai saat checkout: dikunci dan diperiksa ulang di CheckoutModel. */
    public static function produkIds(int $akunId): array
    {
        return array_map('intval', array_column(
            Database::semua('SELECT produk_id FROM keranjang WHERE akun_id = ? ORDER BY dibuat_at, id', [$akunId]),
            'produk_id'
        ));
    }
}
