<?php
/**
 * Koneksi database (PDO) yang dipakai seluruh aplikasi.
 *
 * - Semua query WAJIB memakai prepared statement.
 * - EMULATE_PREPARES dimatikan, jadi parameter benar-benar dikirim terpisah dari SQL.
 * - Gunakan Database::transaksi() untuk proses yang harus berhasil seluruhnya
 *   atau gagal seluruhnya, misalnya membuat pesanan (NFR-05).
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $db  = config('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $db['host'],
                (int) $db['port'],
                $db['nama']
            );

            self::$pdo = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);

            // Samakan zona waktu MySQL dengan PHP (WIB).
            self::$pdo->exec("SET time_zone = '+07:00'");
        }

        return self::$pdo;
    }

    /**
     * Menjalankan fungsi di dalam satu transaksi database.
     * Jika terjadi kesalahan apa pun, semua perubahan dibatalkan (rollback).
     *
     * Contoh:
     *   $id = Database::transaksi(function (PDO $db) {
     *       $db->prepare('SELECT ... FOR UPDATE')->execute([...]);
     *       ...
     *       return $idBaru;
     *   });
     */
    public static function transaksi(callable $fungsi): mixed
    {
        $db = self::pdo();
        $db->beginTransaction();
        try {
            $hasil = $fungsi($db);
            $db->commit();
            return $hasil;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menjalankan query dan mengembalikan statement-nya.
     */
    public static function jalankan(string $sql, array $parameter = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($parameter);
        return $stmt;
    }

    /** Mengambil satu baris, atau null jika tidak ada. */
    public static function satu(string $sql, array $parameter = []): ?array
    {
        $baris = self::jalankan($sql, $parameter)->fetch();
        return $baris === false ? null : $baris;
    }

    /** Mengambil semua baris. */
    public static function semua(string $sql, array $parameter = []): array
    {
        return self::jalankan($sql, $parameter)->fetchAll();
    }

    /** Mengambil satu nilai (kolom pertama baris pertama). */
    public static function nilai(string $sql, array $parameter = []): mixed
    {
        $nilai = self::jalankan($sql, $parameter)->fetchColumn();
        return $nilai === false ? null : $nilai;
    }
}
