<?php
/**
 * Ulasan pembeli (fitur tambahan).
 *
 * Hanya pembeli yang pesanannya sudah Selesai yang boleh mengulas, dan
 * satu pesanan hanya boleh menghasilkan satu ulasan (UNIQUE pesanan_id).
 */

declare(strict_types=1);

final class UlasanModel
{
    /** @return array{rating:?float,jumlah:int} */
    public static function ringkasan(int $sellerId): array
    {
        $b = Database::satu(
            'SELECT AVG(rating) AS rata, COUNT(*) AS jumlah FROM ulasan WHERE seller_id = ?',
            [$sellerId]
        );
        $jumlah = (int) ($b['jumlah'] ?? 0);
        return [
            'rating' => $jumlah > 0 ? round((float) $b['rata'], 1) : null,
            'jumlah' => $jumlah,
        ];
    }

    /** @return list<array> */
    public static function daftarSeller(int $sellerId, int $batas = 50): array
    {
        $batas = max(1, min(100, $batas));
        return Database::semua(
            "SELECT u.id, u.pesanan_id, u.rating, u.komentar, u.dibuat_at, a.nama AS buyer_nama, s.produk_nama
               FROM ulasan u
               JOIN akun a ON a.id = u.buyer_id
               JOIN pesanan_snapshot s ON s.pesanan_id = u.pesanan_id
              WHERE u.seller_id = ?
              ORDER BY u.dibuat_at DESC, u.id DESC LIMIT $batas",
            [$sellerId]
        );
    }

    public static function sudahUlas(int $pesananId): bool
    {
        return (int) Database::nilai('SELECT COUNT(*) FROM ulasan WHERE pesanan_id = ?', [$pesananId]) > 0;
    }

    public static function untukPesanan(int $pesananId): ?array
    {
        return Database::satu('SELECT * FROM ulasan WHERE pesanan_id = ?', [$pesananId]);
    }

    /**
     * Pesanan yang boleh diulas akun ini, atau null bila tidak memenuhi syarat.
     * Syarat: pesanan milik pembeli, status Selesai, dan belum pernah diulas.
     */
    public static function bisaUlas(int $pesananId, int $buyerId): ?array
    {
        $p = Database::satu(
            'SELECT p.id, p.status, p.buyer_id, p.produk_id, p.seller_id, p.diubah_at,
                    s.produk_nama, s.harga, a.nama AS seller_nama
               FROM pesanan p
               JOIN pesanan_snapshot s ON s.pesanan_id = p.id
               JOIN akun a ON a.id = p.seller_id
              WHERE p.id = ?',
            [$pesananId]
        );
        if ($p === null || (int) $p['buyer_id'] !== $buyerId || $p['status'] !== 'selesai') {
            return null;
        }
        if (self::sudahUlas($pesananId)) {
            return null;
        }
        return $p;
    }

    /** Pesanan Selesai milik pembeli yang belum diulas. */
    public static function belumDiulas(int $buyerId): array
    {
        return Database::semua(
            "SELECT p.id, p.produk_id, p.diubah_at, s.produk_nama, s.harga, a.nama AS seller_nama
               FROM pesanan p
               JOIN pesanan_snapshot s ON s.pesanan_id = p.id
               JOIN akun a ON a.id = p.seller_id
              WHERE p.buyer_id = ? AND p.status = 'selesai'
                AND NOT EXISTS (SELECT 1 FROM ulasan u WHERE u.pesanan_id = p.id)
              ORDER BY p.diubah_at DESC, p.id DESC",
            [$buyerId]
        );
    }

    public static function buat(array $buyer, int $pesananId, int $rating, ?string $komentar): int
    {
        return Database::transaksi(static function (PDO $db) use ($buyer, $pesananId, $rating, $komentar): int {
            $s = $db->prepare(
                "SELECT p.id, p.status, p.buyer_id, p.produk_id, p.seller_id, s.produk_nama
                   FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id
                  WHERE p.id = ? FOR UPDATE"
            );
            $s->execute([$pesananId]);
            $p = $s->fetch();
            if ($p === false) {
                throw new GagalException('Pesanan tidak ditemukan.', 404);
            }
            if ((int) $p['buyer_id'] !== (int) $buyer['id']) {
                throw new GagalException('Anda hanya bisa mengulas pesanan milik sendiri.', 403);
            }
            if ($p['status'] !== 'selesai') {
                throw new GagalException('Ulasan hanya bisa diberikan setelah pesanan Selesai.', 409);
            }
            $ada = $db->prepare('SELECT COUNT(*) FROM ulasan WHERE pesanan_id = ?');
            $ada->execute([$pesananId]);
            if ((int) $ada->fetchColumn() > 0) {
                throw new GagalException('Pesanan ini sudah pernah diulas.', 409);
            }
            try {
                $db->prepare(
                    'INSERT INTO ulasan (pesanan_id, produk_id, buyer_id, seller_id, rating, komentar)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    $pesananId, (int) $p['produk_id'], (int) $buyer['id'], (int) $p['seller_id'],
                    $rating, $komentar,
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw new GagalException('Pesanan ini sudah pernah diulas.', 409);
                }
                throw $e;
            }
            $id = (int) $db->lastInsertId();
            NotifikasiModel::kirimDalam(
                $db, (int) $p['seller_id'], 'ulasan', 'Ulasan baru diterima',
                'Pembeli memberi nilai ' . $rating . '/5 untuk "' . $p['produk_nama'] . '".',
                '/toko/' . (int) $p['seller_id']
            );
            return $id;
        });
    }
}
