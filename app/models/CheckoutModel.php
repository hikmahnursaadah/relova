<?php
/**
 * Checkout multi-barang (fitur tambahan).
 *
 * Karena setiap barang preloved unik dan state machine pesanan sudah ada,
 * satu checkout membuat SATU pesanan per barang, lalu semua pesanan itu
 * dikaitkan ke satu baris `checkout`. Dengan cara ini 19 transisi, snapshot,
 * dan jaminan satu pesanan aktif per produk tetap utuh.
 *
 * Idempotensi: (buyer_id, idempotency_key) UNIQUE mencegah pesanan ganda
 * saat tombol checkout terkirim dua kali.
 */

declare(strict_types=1);

final class CheckoutModel
{
    private static function kode(): string
    {
        return 'CK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * @param array $data {idempotency_key, nama_penerima, telepon_penerima, alamat, kota, kode_pos,
     *                     metode_penyerahan, metode_pembayaran, catatan}
     * @return array{checkout_id:int,baru:bool}
     */
    public static function buat(array $buyer, array $data): array
    {
        $pesananIds = [];
        try {
            return Database::transaksi(static function (PDO $db) use ($buyer, $data, &$pesananIds): array {
                $idBuyer = (int) $buyer['id'];

                // Idempotensi: checkout yang sama tidak dibuat dua kali.
                $cek = $db->prepare('SELECT id FROM checkout WHERE buyer_id = ? AND idempotency_key = ?');
                $cek->execute([$idBuyer, $data['idempotency_key']]);
                $ada = $cek->fetchColumn();
                if ($ada !== false) {
                    return ['checkout_id' => (int) $ada, 'baru' => false];
                }

                $ids = KeranjangModel::produkIds($idBuyer);
                if ($ids === []) {
                    throw new GagalException('Keranjang Anda kosong. Tambahkan barang sebelum checkout.', 422);
                }

                // Kunci dan periksa semua produk lebih dulu; harga dihitung dari database.
                $rincian = [];
                $total = 0;
                foreach ($ids as $produkId) {
                    $s = $db->prepare('SELECT id, seller_id, siklus, visibilitas, harga, nama FROM produk WHERE id = ? FOR UPDATE');
                    $s->execute([$produkId]);
                    $p = $s->fetch();
                    if ($p === false) {
                        throw new GagalException('Salah satu barang di keranjang tidak ditemukan lagi.', 409);
                    }
                    if ((int) $p['seller_id'] === $idBuyer) {
                        throw new GagalException('Keranjang berisi produk milik sendiri. Hapus dulu barang itu.', 403);
                    }
                    if ($p['siklus'] !== 'tersedia' || $p['visibilitas'] !== 'publik') {
                        throw new GagalException('"' . $p['nama'] . '" baru saja dipesan orang lain atau tidak lagi tersedia. Hapus dari keranjang untuk melanjutkan.', 409);
                    }
                    $total += (int) $p['harga'];
                    $rincian[] = $p;
                }

                try {
                    $db->prepare(
                        'INSERT INTO checkout (kode, buyer_id, idempotency_key, nama_penerima, telepon_penerima, alamat, kota,
                            kode_pos, metode_penyerahan, metode_pembayaran, catatan, total)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        self::kode(), $idBuyer, $data['idempotency_key'], $data['nama_penerima'], $data['telepon_penerima'],
                        $data['alamat'], $data['kota'], $data['kode_pos'], $data['metode_penyerahan'],
                        $data['metode_pembayaran'], $data['catatan'], $total,
                    ]);
                } catch (PDOException $e) {
                    // Kiriman ganda yang berjalan bersamaan: pakai checkout yang sudah dibuat.
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $cek->execute([$idBuyer, $data['idempotency_key']]);
                    $ada = $cek->fetchColumn();
                    if ($ada === false) {
                        throw $e;
                    }
                    return ['checkout_id' => (int) $ada, 'baru' => false];
                }
                $checkoutId = (int) $db->lastInsertId();

                foreach ($rincian as $p) {
                    // Satu pesanan per barang, memakai state machine yang sudah ada.
                    $pesananId = PesananModel::buat(
                        $buyer, (int) $p['id'], $data['metode_penyerahan'], $data['catatan'], $db
                    );
                    $pesananIds[] = $pesananId;

                    $db->prepare(
                        'INSERT INTO checkout_item (checkout_id, pesanan_id, produk_id, harga) VALUES (?, ?, ?, ?)'
                    )->execute([$checkoutId, $pesananId, (int) $p['id'], (int) $p['harga']]);

                    $db->prepare(
                        'INSERT INTO pembayaran (pesanan_id, metode, jumlah) VALUES (?, ?, ?)'
                    )->execute([$pesananId, $data['metode_pembayaran'], (int) $p['harga']]);

                    $db->prepare('INSERT INTO pengiriman (pesanan_id, status) VALUES (?, ?)')
                       ->execute([$pesananId, 'menunggu']);

                    NotifikasiModel::kirimDalam(
                        $db, (int) $p['seller_id'], 'pesanan_baru', 'Pesanan baru masuk',
                        $buyer['nama'] . ' memesan "' . $p['nama'] . '". Buka Pesanan Masuk untuk menerimanya.',
                        '/jual/pesanan'
                    );
                }

                KeranjangModel::kosongkan($db, $idBuyer);
                return ['checkout_id' => $checkoutId, 'baru' => true];
            });
        } catch (Throwable $e) {
            // Transaksi dibatalkan: hapus salinan snapshot yang sudah terlanjur dibuat.
            foreach ($pesananIds as $id) {
                self::hapusFolderSnapshot($id);
            }
            throw $e;
        }
    }

    public static function detail(int $checkoutId, int $buyerId): ?array
    {
        $c = Database::satu('SELECT * FROM checkout WHERE id = ? AND buyer_id = ?', [$checkoutId, $buyerId]);
        if ($c === null) {
            return null;
        }
        $c['item'] = Database::semua(
            'SELECT ci.pesanan_id, ci.produk_id, ci.harga, p.status, s.produk_nama, s.metode_penyerahan,
                    (SELECT f.id FROM pesanan_snapshot_foto f WHERE f.pesanan_id = ci.pesanan_id ORDER BY f.urutan, f.id LIMIT 1) AS foto_id
               FROM checkout_item ci
               JOIN pesanan p ON p.id = ci.pesanan_id
               JOIN pesanan_snapshot s ON s.pesanan_id = ci.pesanan_id
              WHERE ci.checkout_id = ?
              ORDER BY ci.id',
            [$checkoutId]
        );
        return $c;
    }

    /** @return list<array> Pesanan dalam satu checkout (untuk halaman hasil). */
    public static function itemCheckout(int $checkoutId): array
    {
        return Database::semua(
            'SELECT ci.pesanan_id, ci.produk_id, ci.harga, p.status, s.produk_nama
               FROM checkout_item ci JOIN pesanan p ON p.id = ci.pesanan_id
               JOIN pesanan_snapshot s ON s.pesanan_id = ci.pesanan_id
              WHERE ci.checkout_id = ? ORDER BY ci.id',
            [$checkoutId]
        );
    }

    private static function hapusFolderSnapshot(int $pesananId): void
    {
        $folder = config('path.storage_snapshot') . '/' . $pesananId;
        if (!is_dir($folder)) {
            return;
        }
        $isi = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($isi as $berkas) {
            $berkas->isDir() ? @rmdir($berkas->getPathname()) : @unlink($berkas->getPathname());
        }
        @rmdir($folder);
    }
}
