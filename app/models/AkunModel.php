<?php
/**
 * Data akun: registrasi, login, profil, nomor telepon (SKS 3).
 */

declare(strict_types=1);

final class AkunModel
{
    public static function cariEmail(string $email): ?array
    {
        return Database::satu('SELECT * FROM akun WHERE email = ?', [$email]);
    }

    public static function cariId(int $id): ?array
    {
        return Database::satu('SELECT * FROM akun WHERE id = ?', [$id]);
    }

    public static function emailTerpakai(string $email): bool
    {
        return (int) Database::nilai('SELECT COUNT(*) FROM akun WHERE email = ?', [$email]) > 0;
    }

    /** Registrasi hanya untuk akun Pengguna; peran tidak bisa dipilih (SKS 3.1). */
    public static function buat(string $nama, string $email, string $password): int
    {
        Database::jalankan(
            "INSERT INTO akun (peran, nama, email, password_hash) VALUES ('pengguna', ?, ?, ?)",
            [$nama, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    public static function perbaruiHashJikaPerlu(int $id, string $password, string $hashLama): void
    {
        if (password_needs_rehash($hashLama, PASSWORD_DEFAULT)) {
            Database::jalankan('UPDATE akun SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
        }
    }

    public static function ubahNama(int $id, string $nama): void
    {
        Database::jalankan('UPDATE akun SET nama = ? WHERE id = ?', [$nama, $id]);
    }

    /** Mengganti foto profil dan mengembalikan nama file lama (untuk dihapus dari folder). */
    public static function ubahFoto(int $id, string $namaFile): ?string
    {
        $lama = Database::nilai('SELECT foto_profil FROM akun WHERE id = ?', [$id]);
        Database::jalankan('UPDATE akun SET foto_profil = ? WHERE id = ?', [$namaFile, $id]);
        return $lama === null ? null : (string) $lama;
    }

    /** Nomor dan persetujuan berbagi nomor selalu disimpan bersama (SKS 3.5). */
    public static function aturTelepon(int $id, string $telepon): void
    {
        Database::jalankan('UPDATE akun SET telepon = ?, telepon_setuju_at = NOW() WHERE id = ?', [$telepon, $id]);
    }

    public static function ubahPassword(int $id, string $passwordBaru): void
    {
        Database::jalankan('UPDATE akun SET password_hash = ? WHERE id = ?', [password_hash($passwordBaru, PASSWORD_DEFAULT), $id]);
    }

    /** Penangguhan yang masih berlaku, untuk menjelaskan alasan saat login ditolak (FR-AKN-04). */
    public static function penangguhanAktif(int $id): ?array
    {
        return Database::satu(
            'SELECT alasan, keterangan, ditangguhkan_at FROM penangguhan WHERE akun_id = ? AND dipulihkan_at IS NULL',
            [$id]
        );
    }

    /** Jumlah pesanan aktif sebagai Buyer atau Seller (untuk peringatan FR-AKN-10). */
    public static function jumlahPesananAktif(int $id): int
    {
        $aktif = daftar('status_pesanan_aktif');
        $tanda = implode(',', array_fill(0, count($aktif), '?'));
        return (int) Database::nilai(
            "SELECT COUNT(*) FROM pesanan WHERE (buyer_id = ? OR seller_id = ?) AND status IN ($tanda)",
            array_merge([$id, $id], $aktif)
        );
    }
}
