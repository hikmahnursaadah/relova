<?php
/**
 * Data tambahan per pesanan: checkout (penerima/alamat), pembayaran simulasi,
 * pengiriman, dan ulasan. Semua bersifat aditif dan tidak mengubah status
 * pesanan lewat state machine.
 */

declare(strict_types=1);

final class PesananTambahanModel
{
    /** @return array{checkout:?array,pembayaran:?array,pengiriman:?array,ulasan:?array} */
    public static function untuk(int $pesananId): array
    {
        $checkout = Database::satu(
            'SELECT c.* FROM checkout c JOIN checkout_item ci ON ci.checkout_id = c.id WHERE ci.pesanan_id = ?',
            [$pesananId]
        );
        return [
            'checkout'   => $checkout,
            'pembayaran' => Database::satu('SELECT * FROM pembayaran WHERE pesanan_id = ?', [$pesananId]),
            'pengiriman' => Database::satu('SELECT * FROM pengiriman WHERE pesanan_id = ?', [$pesananId]),
            'ulasan'     => Database::satu('SELECT * FROM ulasan WHERE pesanan_id = ?', [$pesananId]),
        ];
    }

    /** Menandai pembayaran SIMULASI sebagai sudah dibayar. Tidak mengubah status pesanan. */
    public static function simulasiBayar(int $pesananId, int $akunId): array
    {
        return Database::transaksi(static function (PDO $db) use ($pesananId, $akunId): array {
            $s = $db->prepare('SELECT id, buyer_id, seller_id, status FROM pesanan WHERE id = ? FOR UPDATE');
            $s->execute([$pesananId]);
            $p = $s->fetch();
            if ($p === false) {
                throw new GagalException('Pesanan tidak ditemukan.', 404);
            }
            if ((int) $p['buyer_id'] !== $akunId) {
                throw new GagalException('Hanya pembeli pesanan ini yang bisa menandai pembayaran.', 403);
            }
            if (!in_array($p['status'], daftar('status_pesanan_aktif'), true)) {
                throw new GagalException('Pesanan ini sudah berakhir; pembayaran tidak bisa diubah.', 409);
            }

            $b = $db->prepare('SELECT * FROM pembayaran WHERE pesanan_id = ? FOR UPDATE');
            $b->execute([$pesananId]);
            $bayar = $b->fetch();
            if ($bayar === false) {
                throw new GagalException('Pesanan ini tidak memiliki catatan pembayaran simulasi.', 404);
            }
            if ($bayar['status'] === 'dibayar') {
                return $bayar;
            }
            if ($bayar['status'] === 'batal') {
                throw new GagalException('Pembayaran ini sudah dibatalkan.', 409);
            }

            $db->prepare("UPDATE pembayaran SET status = 'dibayar', dibayar_at = NOW() WHERE pesanan_id = ?")
               ->execute([$pesananId]);
            NotifikasiModel::kirimDalam(
                $db, (int) $p['seller_id'], 'pembayaran', 'Pembayaran simulasi diterima',
                'Pembeli menandai pembayaran untuk pesanan #' . $pesananId . ' sebagai sudah dibayar (simulasi).',
                '/pesanan/' . $pesananId
            );
            $bayar['status'] = 'dibayar';
            $bayar['dibayar_at'] = date('Y-m-d H:i:s');
            return $bayar;
        });
    }

    /** Seller menyimpan kurir dan nomor resi. Tidak mengubah status pesanan. */
    public static function simpanPengiriman(int $pesananId, int $akunId, string $kurir, ?string $nomorResi): array
    {
        return Database::transaksi(static function (PDO $db) use ($pesananId, $akunId, $kurir, $nomorResi): array {
            $s = $db->prepare('SELECT id, seller_id, buyer_id, status FROM pesanan WHERE id = ? FOR UPDATE');
            $s->execute([$pesananId]);
            $p = $s->fetch();
            if ($p === false) {
                throw new GagalException('Pesanan tidak ditemukan.', 404);
            }
            if ((int) $p['seller_id'] !== $akunId) {
                throw new GagalException('Hanya penjual pesanan ini yang bisa mengisi data pengiriman.', 403);
            }
            if (!in_array($p['status'], ['diterima', 'diproses', 'dikirim'], true)) {
                throw new GagalException('Data pengiriman hanya bisa diisi saat pesanan Diproses atau Dikirim.', 409);
            }

            $db->prepare(
                'INSERT INTO pengiriman (pesanan_id, kurir, nomor_resi, status) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE kurir = VALUES(kurir), nomor_resi = VALUES(nomor_resi)'
            )->execute([$pesananId, $kurir, $nomorResi, $p['status'] === 'dikirim' ? 'dikirim' : 'menunggu']);

            NotifikasiModel::kirimDalam(
                $db, (int) $p['buyer_id'], 'pengiriman', 'Data pengiriman diperbarui',
                'Penjual mengisi ' . $kurir . ($nomorResi ? ' dengan resi ' . $nomorResi : '') . ' untuk pesanan #' . $pesananId . '.',
                '/pesanan/' . $pesananId
            );
            return Database::satu('SELECT * FROM pengiriman WHERE pesanan_id = ?', [$pesananId]) ?? [];
        });
    }
}
