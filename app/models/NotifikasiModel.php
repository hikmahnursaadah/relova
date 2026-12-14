<?php
/**
 * Pusat notifikasi akun (fitur tambahan).
 *
 * Notifikasi hanya catatan di dalam aplikasi: tidak mengirim email atau SMS.
 * Setiap akun hanya bisa membaca dan menandai notifikasinya sendiri.
 */

declare(strict_types=1);

final class NotifikasiModel
{
    public static function kirim(int $akunId, string $jenis, string $judul, string $isi, ?string $tautan = null): void
    {
        self::kirimDalam(Database::pdo(), $akunId, $jenis, $judul, $isi, $tautan);
    }

    public static function kirimDalam(
        PDO $db, int $akunId, string $jenis, string $judul, string $isi, ?string $tautan = null
    ): void {
        $db->prepare(
            'INSERT INTO notifikasi (akun_id, jenis, judul, isi, tautan) VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $akunId,
            mb_substr($jenis, 0, 40),
            mb_substr($judul, 0, 120),
            mb_substr($isi, 0, 500),
            $tautan === null ? null : mb_substr($tautan, 0, 255),
        ]);
    }

    /** @return list<array> */
    public static function milik(int $akunId, int $batas = 100): array
    {
        $batas = max(1, min(200, $batas));
        return Database::semua(
            "SELECT * FROM notifikasi WHERE akun_id = ? ORDER BY dibuat_at DESC, id DESC LIMIT $batas",
            [$akunId]
        );
    }

    public static function jumlahBelumDibaca(int $akunId): int
    {
        return (int) Database::nilai(
            'SELECT COUNT(*) FROM notifikasi WHERE akun_id = ? AND dibaca_at IS NULL',
            [$akunId]
        );
    }

    public static function tandai(int $id, int $akunId): void
    {
        Database::jalankan(
            'UPDATE notifikasi SET dibaca_at = COALESCE(dibaca_at, NOW()) WHERE id = ? AND akun_id = ?',
            [$id, $akunId]
        );
    }

    public static function tandaiSemua(int $akunId): void
    {
        Database::jalankan(
            'UPDATE notifikasi SET dibaca_at = NOW() WHERE akun_id = ? AND dibaca_at IS NULL',
            [$akunId]
        );
    }
}
