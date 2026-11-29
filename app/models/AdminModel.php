<?php
/**
 * Data dan tindakan Admin (SKS 9). Setiap tindakan yang menyangkut Pengguna, produk, atau
 * pesanan wajib berdasar laporan aktif, wajib beralasan, tidak boleh ada konflik kepentingan,
 * dan dicatat di Riwayat Aktivitas (BRL-21 s.d. BRL-24).
 */

declare(strict_types=1);

final class AdminModel
{
    /** Sumber penyembunyian yang hanya bisa dibuka Admin (SKS 5.3). */
    public const SUMBER_ADMIN = ['moderasi_admin', 'pembatalan_admin', 'penangguhan'];

    /** Siklus produk tanpa pesanan aktif, sehingga boleh dihapus Admin (SKS 5.4). */
    private const SIKLUS_BOLEH_DIHAPUS = ['tersedia', 'terjual'];

    /* ===================== Dasbor ===================== */

    public static function ringkasan(): array
    {
        $aktif = daftar('status_pesanan_aktif');
        $tanda = implode(',', array_fill(0, count($aktif), '?'));
        return [
            'laporan'        => LaporanModel::jumlahPerStatus(),
            'lewat_batas'    => LaporanModel::jumlahLewatBatas(),
            'verifikasi'     => (int) Database::nilai("SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu_verifikasi_admin'"),
            'pesanan_aktif'  => (int) Database::nilai("SELECT COUNT(*) FROM pesanan WHERE status IN ($tanda)", $aktif),
            'pengguna'       => (int) Database::nilai("SELECT COUNT(*) FROM akun WHERE peran = 'pengguna'"),
            'produk'         => (int) Database::nilai("SELECT COUNT(*) FROM produk WHERE siklus <> 'dihapus'"),
            'pesanan'        => (int) Database::nilai('SELECT COUNT(*) FROM pesanan'),
            'pesanan_selesai'=> (int) Database::nilai("SELECT COUNT(*) FROM pesanan WHERE status = 'selesai'"),
            'nilai_selesai'  => (int) Database::nilai("SELECT COALESCE(SUM(s.harga), 0) FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id WHERE p.status = 'selesai'"),
            'ditangguhkan'   => (int) Database::nilai("SELECT COUNT(*) FROM akun WHERE peran = 'pengguna' AND status = 'ditangguhkan'"),
            'produk_tampil'  => (int) Database::nilai("SELECT COUNT(*) FROM produk WHERE siklus = 'tersedia' AND visibilitas = 'publik'"),
            'produk_moderasi'=> (int) Database::nilai("SELECT COUNT(*) FROM produk WHERE siklus <> 'dihapus' AND sumber_sembunyi IN ('moderasi_admin','pembatalan_admin','penangguhan')"),
        ];
    }

    /**
     * Grafik Dasbor: nilai dan jumlah pesanan Selesai per bulan, 12 bulan terakhir
     * (bulan = waktu status terakhir berubah). Hanya data yang sudah tercatat; Relova tidak memproses pembayaran.
     *
     * @return list<array{label:string, nilai:int, jumlah:int}>
     */
    public static function grafikSelesai(): array
    {
        $NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $JUMLAH_BULAN = 12;
        $awal = new DateTimeImmutable('first day of this month 00:00');
        $bulan = [];
        for ($i = $JUMLAH_BULAN - 1; $i >= 0; $i--) {
            $b = $awal->modify("-$i month");
            $bulan[$b->format('Y-m')] = ['label' => $NAMA_BULAN[(int) $b->format('n') - 1] . ' ' . $b->format('y'), 'nilai' => 0, 'jumlah' => 0];
        }
        $sejak = $awal->modify('-' . ($JUMLAH_BULAN - 1) . ' month')->format('Y-m-d H:i:s');
        foreach (Database::semua(
            "SELECT DATE_FORMAT(p.diubah_at, '%Y-%m') AS bulan, SUM(s.harga) AS nilai, COUNT(*) AS jumlah
               FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id
              WHERE p.status = 'selesai' AND p.diubah_at >= ?
              GROUP BY bulan",
            [$sejak]
        ) as $b) {
            if (isset($bulan[$b['bulan']])) {
                $bulan[$b['bulan']]['nilai'] = (int) $b['nilai'];
                $bulan[$b['bulan']]['jumlah'] = (int) $b['jumlah'];
            }
        }
        return array_values($bulan);
    }

    /* ===================== Pengguna ===================== */

    public static function daftarPengguna(array $f, int $halaman, int $perHalaman): array
    {
        $where = ["a.peran = 'pengguna'"];
        $param = [];
        if (!empty($f['q'])) {
            $where[] = '(a.nama LIKE ? OR a.email LIKE ?)';
            $pola = '%' . addcslashes($f['q'], '%_\\') . '%';
            array_push($param, $pola, $pola);
        }
        if (!empty($f['status']) && in_array($f['status'], ['aktif', 'ditangguhkan'], true)) {
            $where[] = 'a.status = ?';
            $param[] = $f['status'];
        }
        $sql = implode(' AND ', $where);
        $total = (int) Database::nilai("SELECT COUNT(*) FROM akun a WHERE $sql", $param);
        $batas = max(1, $perHalaman);
        $lewati = max(0, ($halaman - 1) * $batas);
        $baris = Database::semua(
            "SELECT a.id, a.nama, a.email, a.status, a.dibuat_at,
                    (SELECT COUNT(*) FROM produk p WHERE p.seller_id = a.id AND p.siklus <> 'dihapus') AS jumlah_produk,
                    (SELECT COUNT(*) FROM laporan l WHERE l.terlapor_id = a.id) AS jumlah_dilaporkan
               FROM akun a WHERE $sql ORDER BY a.dibuat_at DESC LIMIT $batas OFFSET $lewati",
            $param
        );
        return ['baris' => $baris, 'total' => $total];
    }

    /** Detail Pengguna. Nomor telepon hanya tampil bila ada laporan aktif yang menyebut akun ini (BRL-18). */
    public static function detailPengguna(int $id): ?array
    {
        $a = Database::satu("SELECT id, nama, email, telepon, foto_profil, status, dibuat_at FROM akun WHERE id = ? AND peran = 'pengguna'", [$id]);
        if ($a === null) {
            return null;
        }
        $adaLaporanAktif = (int) Database::nilai(
            "SELECT COUNT(*) FROM laporan WHERE (terlapor_id = ? OR (sumber = 'pengguna' AND pelapor_id = ?))
               AND status IN ('menunggu_pemeriksaan','sedang_ditinjau','menunggu_informasi')",
            [$id, $id]
        ) > 0;
        if (!$adaLaporanAktif) {
            $a['telepon'] = null;
        }
        $a['produk'] = Database::semua(
            "SELECT id, nama, harga, siklus, visibilitas, sumber_sembunyi FROM produk WHERE seller_id = ? ORDER BY id DESC",
            [$id]
        );
        $a['pesanan'] = Database::semua(
            'SELECT p.id, p.status, p.buyer_id, p.seller_id, p.diubah_at, s.produk_nama FROM pesanan p
               JOIN pesanan_snapshot s ON s.pesanan_id = p.id WHERE p.buyer_id = ? OR p.seller_id = ? ORDER BY p.id DESC',
            [$id, $id]
        );
        $a['laporan'] = Database::semua(
            "SELECT id, kategori, status, sumber, pelapor_id, terlapor_id, dibuat_at FROM laporan
              WHERE terlapor_id = ? OR (sumber = 'pengguna' AND pelapor_id = ?) ORDER BY id DESC",
            [$id, $id]
        );
        $a['penangguhan'] = Database::semua(
            'SELECT t.*, ad.nama AS admin_nama, pu.nama AS pemulih_nama FROM penangguhan t
               JOIN akun ad ON ad.id = t.admin_id LEFT JOIN akun pu ON pu.id = t.dipulihkan_oleh
              WHERE t.akun_id = ? ORDER BY t.id DESC',
            [$id]
        );
        return $a;
    }

    /**
     * Menangguhkan akun Pengguna (FR-ADM-03, SKS 3.6, 15.4). Produk Tersedia + Publik disembunyikan
     * dengan sumber "Penangguhan akun". Pesanan aktif tidak diubah otomatis; Admin meninjaunya di laporan yang sama.
     */
    public static function tangguhkan(array $admin, int $akunId, int $laporanId, string $alasan, string $keterangan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $akunId, $laporanId, $alasan, $keterangan): void {
            LaporanModel::wajibDasar($db, $laporanId, $admin, 'akun', $akunId);
            $s = $db->prepare('SELECT * FROM akun WHERE id = ? FOR UPDATE');
            $s->execute([$akunId]);
            $akun = $s->fetch();
            if ($akun === false || $akun['peran'] !== 'pengguna') {
                throw new GagalException('Akun Pengguna tidak ditemukan.', 404);
            }
            if ($akun['status'] === 'ditangguhkan') {
                throw new GagalException('Akun ini sudah ditangguhkan.', 409);
            }
            $db->prepare('INSERT INTO penangguhan (akun_id, laporan_id, admin_id, alasan, keterangan) VALUES (?, ?, ?, ?, ?)')
               ->execute([$akunId, $laporanId, $admin['id'], $alasan, $keterangan]);
            $db->prepare("UPDATE akun SET status = 'ditangguhkan' WHERE id = ?")->execute([$akunId]);

            $produk = $db->prepare("SELECT * FROM produk WHERE seller_id = ? AND siklus = 'tersedia' AND visibilitas = 'publik' FOR UPDATE");
            $produk->execute([$akunId]);
            $jumlah = 0;
            foreach ($produk->fetchAll() as $p) {
                ProdukModel::aturVisibilitas($db, $p, 'disembunyikan', 'penangguhan', 'admin', (int) $admin['id'], $keterangan, $laporanId);
                $jumlah++;
            }
            $teksAlasan = label('alasan_penangguhan', $alasan) . ': ' . $keterangan;
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'tangguhkan_akun', 'akun', $akunId,
                ['status' => 'aktif'], ['status' => 'ditangguhkan', 'produk_disembunyikan' => $jumlah], $teksAlasan, $laporanId);
        });
    }

    /**
     * Memulihkan akun (FR-ADM-03). Produk tidak otomatis tampil kembali: Admin memeriksa dan
     * memublikasikannya satu per satu (SKS 3.6, 5.3).
     */
    public static function pulihkan(array $admin, int $akunId, int $laporanId, string $alasan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $akunId, $laporanId, $alasan): void {
            LaporanModel::wajibDasar($db, $laporanId, $admin, 'akun', $akunId);
            $s = $db->prepare("SELECT * FROM penangguhan WHERE akun_id = ? AND dipulihkan_at IS NULL FOR UPDATE");
            $s->execute([$akunId]);
            $t = $s->fetch();
            if ($t === false) {
                throw new GagalException('Akun ini tidak sedang ditangguhkan.', 409);
            }
            $db->prepare('UPDATE penangguhan SET dipulihkan_at = NOW(), dipulihkan_oleh = ?, laporan_pemulihan_id = ? WHERE id = ?')
               ->execute([$admin['id'], $laporanId, $t['id']]);
            $db->prepare("UPDATE akun SET status = 'aktif' WHERE id = ?")->execute([$akunId]);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'pulihkan_akun', 'akun', $akunId,
                ['status' => 'ditangguhkan'], ['status' => 'aktif'], $alasan, $laporanId);
        });
    }

    /* ===================== Produk ===================== */

    public static function daftarProduk(array $f, int $halaman, int $perHalaman): array
    {
        $where = ['1 = 1'];
        $param = [];
        if (!empty($f['q'])) {
            $where[] = 'p.nama LIKE ?';
            $param[] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (!empty($f['siklus']) && array_key_exists($f['siklus'], daftar('siklus_produk'))) {
            $where[] = 'p.siklus = ?';
            $param[] = $f['siklus'];
        }
        if (!empty($f['visibilitas']) && array_key_exists($f['visibilitas'], daftar('visibilitas'))) {
            $where[] = 'p.visibilitas = ?';
            $param[] = $f['visibilitas'];
        }
        if (!empty($f['seller'])) {
            $where[] = 'p.seller_id = ?';
            $param[] = (int) $f['seller'];
        }
        $sql = implode(' AND ', $where);
        $total = (int) Database::nilai("SELECT COUNT(*) FROM produk p WHERE $sql", $param);
        $batas = max(1, $perHalaman);
        $lewati = max(0, ($halaman - 1) * $batas);
        $baris = Database::semua(
            "SELECT p.id, p.nama, p.harga, p.siklus, p.visibilitas, p.sumber_sembunyi, p.dibuat_at, a.nama AS seller_nama, a.id AS seller_id,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id ORDER BY pf.urutan, pf.id LIMIT 1) AS sampul
               FROM produk p JOIN akun a ON a.id = p.seller_id WHERE $sql ORDER BY p.id DESC LIMIT $batas OFFSET $lewati",
            $param
        );
        return ['baris' => $baris, 'total' => $total];
    }

    public static function riwayatVisibilitas(int $produkId): array
    {
        return Database::semua(
            'SELECT r.*, a.nama AS pelaku_nama FROM riwayat_visibilitas r LEFT JOIN akun a ON a.id = r.pelaku_id
              WHERE r.produk_id = ? ORDER BY r.id DESC',
            [$produkId]
        );
    }

    /**
     * Menyembunyikan produk karena moderasi (FR-ADM-05). Menimpa penyembunyian oleh Seller.
     * Laporan tidak wajib untuk menyembunyikan/memublikasikan (SKS 8.1); alasan tetap wajib.
     */
    public static function sembunyikanProduk(array $admin, int $produkId, ?int $laporanId, string $alasan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $produkId, $laporanId, $alasan): void {
            self::periksaProdukAdmin($db, $admin, $produkId, $laporanId);
            $p = self::kunciProduk($db, $produkId);
            if (in_array($p['sumber_sembunyi'], self::SUMBER_ADMIN, true)) {
                throw new GagalException('Produk ini sudah disembunyikan oleh Admin.', 409);
            }
            ProdukModel::aturVisibilitas($db, $p, 'disembunyikan', 'moderasi_admin', 'admin', (int) $admin['id'], $alasan, $laporanId);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'sembunyikan_produk', 'produk', $produkId,
                ['visibilitas' => $p['visibilitas'], 'sumber' => $p['sumber_sembunyi']],
                ['visibilitas' => 'disembunyikan', 'sumber' => 'moderasi_admin'], $alasan, $laporanId);
        });
    }

    /** Memublikasikan kembali produk yang disembunyikan Admin atau karena penangguhan (FR-ADM-05, SKS 5.3). */
    public static function tampilkanProduk(array $admin, int $produkId, ?int $laporanId, string $alasan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $produkId, $laporanId, $alasan): void {
            self::periksaProdukAdmin($db, $admin, $produkId, $laporanId);
            $p = self::kunciProduk($db, $produkId);
            if (!in_array($p['sumber_sembunyi'], self::SUMBER_ADMIN, true)) {
                throw new GagalException('Produk ini tidak sedang disembunyikan oleh Admin.', 409);
            }
            $statusSeller = Database::nilai('SELECT status FROM akun WHERE id = ?', [(int) $p['seller_id']]);
            if ($statusSeller !== 'aktif') {
                throw new GagalException('Akun Seller sedang ditangguhkan. Pulihkan akunnya terlebih dahulu.', 409);
            }
            ProdukModel::aturVisibilitas($db, $p, 'publik', null, 'admin', (int) $admin['id'], $alasan, $laporanId);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'tampilkan_produk', 'produk', $produkId,
                ['visibilitas' => 'disembunyikan', 'sumber' => $p['sumber_sembunyi']], ['visibilitas' => 'publik'], $alasan, $laporanId);
        });
    }

    /** Menghapus produk tanpa pesanan aktif (FR-ADM-05, SKS 5.4). Wajib berdasar laporan (BRL-21). */
    public static function hapusProduk(array $admin, int $produkId, int $laporanId, string $alasan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $produkId, $laporanId, $alasan): void {
            LaporanModel::wajibDasar($db, $laporanId, $admin, 'produk', $produkId);
            $p = self::kunciProduk($db, $produkId);
            if (!in_array($p['siklus'], self::SIKLUS_BOLEH_DIHAPUS, true)) {
                throw new GagalException('Produk ini masih punya pesanan aktif. Putuskan pesanannya lewat laporan; produk tetap bisa disembunyikan.', 409);
            }
            $db->prepare("UPDATE produk SET siklus = 'dihapus' WHERE id = ?")->execute([$produkId]);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'hapus_produk', 'produk', $produkId,
                ['siklus' => $p['siklus']], ['siklus' => 'dihapus'], $alasan, $laporanId);
        });
    }

    /** Konflik kepentingan selalu diperiksa; laporan, bila disebut, harus sah untuk produk ini. */
    private static function periksaProdukAdmin(PDO $db, array $admin, int $produkId, ?int $laporanId): void
    {
        if ($laporanId !== null) {
            LaporanModel::wajibDasar($db, $laporanId, $admin, 'produk', $produkId);
            return;
        }
        $seller = (int) Database::nilai('SELECT seller_id FROM produk WHERE id = ?', [$produkId]);
        if ((int) ($admin['akun_pribadi_id'] ?? 0) === $seller) {
            throw new GagalException('Produk ini milik akun pribadi Anda. Tindakan harus dilakukan Admin lain.', 403);
        }
    }

    private static function kunciProduk(PDO $db, int $id): array
    {
        $p = ProdukModel::kunci($db, $id);
        if ($p === null || $p['siklus'] === 'dihapus') {
            throw new GagalException('Produk tidak ditemukan atau sudah dihapus.', 404);
        }
        return $p;
    }

    /* ===================== Pesanan ===================== */

    /**
     * Mengubah status pesanan dari laporan (transisi 5 dan 14–19). Semua pemeriksaan ada di
     * PesananModel::jalankanTransisi(); di sini hanya pencatatan aktivitas dan hasil laporan.
     */
    public static function transisiPesanan(array $admin, int $pesananId, int $nomor, int $laporanId, string $alasan): void
    {
        if (!in_array($nomor, PesananModel::TRANSISI_ADMIN, true)) {
            throw new GagalException('Perubahan status ini tidak bisa dilakukan Admin.', 403);
        }
        Database::transaksi(static function (PDO $db) use ($admin, $pesananId, $nomor, $laporanId, $alasan): void {
            $sebelum = $db->prepare('SELECT status FROM pesanan WHERE id = ?');
            $sebelum->execute([$pesananId]);
            $statusLama = $sebelum->fetchColumn();
            $hasil = PesananModel::jalankanTransisi($db, $pesananId, $nomor, $admin, $alasan, $laporanId);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'ubah_status_pesanan', 'pesanan', $pesananId,
                ['status' => $statusLama], ['status' => $hasil['status'], 'transisi' => $nomor], $alasan, $laporanId);
            if (!empty(PesananModel::TRANSISI[$nomor]['hasil'])) {
                $db->prepare("INSERT INTO laporan_tanggapan (laporan_id, pengirim_id, peran, jenis, isi) VALUES (?, ?, 'admin', 'hasil', ?)")
                   ->execute([$laporanId, $admin['id'], label('hasil_laporan', PesananModel::TRANSISI[$nomor]['hasil']) . ': ' . $alasan]);
            }
        });
    }

    /** Transisi Admin yang bisa dijalankan dari sebuah laporan pada status pesanan saat ini. */
    public static function transisiTersedia(array $laporan, string $statusPesanan): array
    {
        $hasil = [];
        foreach (PesananModel::TRANSISI_ADMIN as $no) {
            $def = PesananModel::TRANSISI[$no];
            if (!in_array($statusPesanan, $def['dari'], true)) {
                continue;
            }
            if ($def['laporan'] !== null && !in_array($laporan['kategori'], $def['laporan'], true)) {
                continue;
            }
            $hasil[$no] = $def;
        }
        return $hasil;
    }

    /* ===================== Struktur produk ===================== */

    public static function aturAktifStruktur(array $admin, string $tingkat, int $id, bool $aktif): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $tingkat, $id, $aktif): void {
            $lama = KategoriModel::aturAktif($tingkat, $id, $aktif);
            if ($lama === null) {
                throw new GagalException('Data tidak ditemukan.', 404);
            }
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'ubah_aktif_struktur', $tingkat, $id,
                ['nama' => $lama['nama'], 'aktif' => (bool) $lama['aktif']], ['aktif' => $aktif], null, null);
        });
    }

    public static function aturUrutanStruktur(array $admin, string $tingkat, int $id, int $urutan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $tingkat, $id, $urutan): void {
            $lama = KategoriModel::aturUrutan($tingkat, $id, $urutan);
            if ($lama === null) {
                throw new GagalException('Data tidak ditemukan.', 404);
            }
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'ubah_urutan_struktur', $tingkat, $id,
                ['nama' => $lama['nama'], 'urutan' => (int) $lama['urutan']], ['urutan' => $urutan], null, null);
        });
    }
}
