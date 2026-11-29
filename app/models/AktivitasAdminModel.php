<?php
/**
 * Riwayat Aktivitas Admin (SKS 9.2). Hanya bisa ditambah; trigger database menolak UPDATE dan DELETE.
 */

declare(strict_types=1);

final class AktivitasAdminModel
{
    /** Label tindakan untuk halaman Riwayat Aktivitas. Kunci = nilai kolom "tindakan". */
    public const TINDAKAN = [
        'mulai_tinjau_laporan'   => 'Mulai meninjau laporan',
        'minta_informasi'        => 'Meminta informasi tambahan',
        'lanjut_tinjau_laporan'  => 'Melanjutkan peninjauan',
        'tuntaskan_laporan'      => 'Menuntaskan laporan',
        'tutup_laporan'          => 'Menutup laporan',
        'buka_kembali_laporan'   => 'Membuka kembali laporan',
        'buat_laporan'           => 'Membuat laporan Admin',
        'ubah_status_pesanan'    => 'Mengubah status pesanan',
        'tangguhkan_akun'        => 'Menangguhkan akun',
        'pulihkan_akun'          => 'Memulihkan akun',
        'sembunyikan_produk'     => 'Menyembunyikan produk',
        'tampilkan_produk'       => 'Menampilkan kembali produk',
        'hapus_produk'           => 'Menghapus produk',
        'tandai_lampiran'        => 'Mengubah penanda lampiran',
        'ubah_aktif_struktur'    => 'Mengaktifkan/menonaktifkan struktur produk',
        'ubah_urutan_struktur'   => 'Mengubah urutan struktur produk',
    ];

    public static function catat(
        PDO $db, int $adminId, string $tindakan, string $objekTipe, int $objekId,
        ?array $sebelum, ?array $sesudah, ?string $alasan, ?int $laporanId
    ): void {
        if (!isset(self::TINDAKAN[$tindakan])) {
            throw new LogicException('Tindakan Admin tidak dikenal: ' . $tindakan);
        }
        $json = static fn (?array $x): ?string => $x === null ? null : json_encode($x, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $db->prepare(
            'INSERT INTO aktivitas_admin (admin_id, tindakan, objek_tipe, objek_id, nilai_sebelum, nilai_sesudah, alasan, laporan_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $adminId, $tindakan, $objekTipe, $objekId, $json($sebelum), $json($sesudah),
            $alasan === null ? null : mb_substr($alasan, 0, (int) config('batas.keterangan_alasan.maks')), $laporanId,
        ]);
    }

    /** Daftar aktivitas dengan filter sederhana (FR-ADM-15). */
    public static function daftar(array $f, int $halaman, int $perHalaman): array
    {
        $where = ['1 = 1'];
        $param = [];
        if (!empty($f['tindakan']) && isset(self::TINDAKAN[$f['tindakan']])) {
            $where[] = 'x.tindakan = ?';
            $param[] = $f['tindakan'];
        }
        if (!empty($f['admin'])) {
            $where[] = 'x.admin_id = ?';
            $param[] = (int) $f['admin'];
        }
        $sql = implode(' AND ', $where);
        $total = (int) Database::nilai("SELECT COUNT(*) FROM aktivitas_admin x WHERE $sql", $param);
        $batas = max(1, $perHalaman);
        $lewati = max(0, ($halaman - 1) * $batas);
        $baris = Database::semua(
            "SELECT x.*, a.nama AS admin_nama FROM aktivitas_admin x JOIN akun a ON a.id = x.admin_id
              WHERE $sql ORDER BY x.id DESC LIMIT $batas OFFSET $lewati",
            $param
        );
        return ['baris' => $baris, 'total' => $total];
    }

    public static function daftarAdmin(): array
    {
        return Database::semua("SELECT id, nama FROM akun WHERE peran = 'admin' ORDER BY nama");
    }
}
