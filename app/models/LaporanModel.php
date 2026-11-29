<?php
/**
 * Laporan (SKS 8): pembuatan, tanggapan, lampiran, dan pemeriksaan Admin.
 */

declare(strict_types=1);

final class LaporanModel
{
    public const STATUS_AKTIF = ['menunggu_pemeriksaan', 'sedang_ditinjau', 'menunggu_informasi'];

    /** Kategori yang boleh dibuat tanpa rujukan pesanan maupun produk. */
    private const KATEGORI_TANPA_RUJUKAN = ['lainnya'];

    /** Kategori yang boleh dipilih dari halaman produk. */
    private const KATEGORI_PRODUK = ['masalah_produk', 'masalah_seller', 'dugaan_penipuan', 'pelanggaran_aturan', 'lainnya'];

    /** Kategori yang menyembunyikan identitas pelapor dari terlapor (asumsi Tahap 0). */
    private const KATEGORI_ANONIM = ['masalah_produk'];

    /* ===================== Aturan kategori (SKS 8.2) ===================== */

    /**
     * Kategori yang tersedia untuk sebuah rujukan.
     * Nilai null = boleh dipilih; teks = alasan tidak bisa dipilih (ditampilkan di form).
     *
     * @return array<string, ?string>
     */
    public static function pilihanKategori(array $akun, ?array $pesanan, ?array $produk): array
    {
        $id = (int) $akun['id'];
        if ($pesanan !== null) {
            $sebagaiBuyer = (int) $pesanan['buyer_id'] === $id;
            $sebagaiSeller = (int) $pesanan['seller_id'] === $id;
            if (!$sebagaiBuyer && !$sebagaiSeller) {
                throw new GagalException('Anda hanya bisa melaporkan pesanan yang melibatkan Anda.', 403);
            }
            $pilihan = ['masalah_pesanan' => null];
            if ($sebagaiSeller) {
                // Kategori ini baru muncul setelah batas waktu 6.5 terlewati (FR-LAP-04).
                if (self::alasanVerifikasiBelumBisa($pesanan) === null) {
                    $pilihan['penerimaan_belum_dikonfirmasi'] = null;
                }
                $pilihan['masalah_buyer'] = null;
            } else {
                $pilihan['masalah_seller'] = null;
            }
            $pilihan += ['koreksi_pesanan' => null, 'dugaan_penipuan' => null, 'pelanggaran_aturan' => null, 'lainnya' => null];

            $aktif = Database::semua(
                "SELECT id, kategori FROM laporan WHERE pesanan_id = ? AND sumber = 'pengguna' AND status IN ('menunggu_pemeriksaan','sedang_ditinjau','menunggu_informasi')",
                [(int) $pesanan['id']]
            );
            foreach ($aktif as $l) {
                if (array_key_exists($l['kategori'], $pilihan)) {
                    $pilihan[$l['kategori']] = 'Sudah ada laporan aktif #' . $l['id'] . ' dengan kategori ini untuk pesanan ini.';
                }
            }
            return $pilihan;
        }

        if ($produk !== null) {
            if ((int) $produk['seller_id'] === $id) {
                throw new GagalException('Anda tidak bisa melaporkan produk milik sendiri.', 403);
            }
            return array_fill_keys(self::KATEGORI_PRODUK, null);
        }

        return array_fill_keys(self::KATEGORI_TANPA_RUJUKAN, null);
    }

    /** Syarat waktu verifikasi penerimaan (SKS 6.5, BRL-17). */
    private static function alasanVerifikasiBelumBisa(array $pesanan): ?string
    {
        if ($pesanan['status'] !== 'dikirim') {
            return 'Hanya untuk pesanan berstatus "Dikirim / Siap Diserahkan".';
        }
        $boleh = PesananModel::waktuBolehVerifikasi($pesanan, $pesanan['metode_penyerahan']);
        if ($boleh === null || time() < $boleh) {
            return 'Bisa diajukan mulai ' . tanggal(date('Y-m-d H:i:s', (int) $boleh)) . '.';
        }
        return null;
    }

    /** Pesanan untuk form laporan (status, pihak, waktu kirim, metode, nama produk). */
    public static function pesananRujukan(int $id): ?array
    {
        return Database::satu(
            'SELECT p.id, p.status, p.buyer_id, p.seller_id, p.produk_id, p.dikirim_at, s.metode_penyerahan, s.produk_nama
               FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id WHERE p.id = ?',
            [$id]
        );
    }

    public static function produkRujukan(int $id): ?array
    {
        return Database::satu("SELECT id, seller_id, nama, siklus FROM produk WHERE id = ? AND siklus <> 'dihapus'", [$id]);
    }

    /* ===================== Membuat laporan ===================== */

    /**
     * Laporan dari Pengguna (FR-LAP-01 s.d. FR-LAP-05). Laporan kategori Penerimaan Belum
     * Dikonfirmasi langsung menjalankan transisi 12 di transaksi yang sama.
     */
    public static function buat(array $akun, string $kategori, ?int $pesananId, ?int $produkId, string $deskripsi, array $foto): int
    {
        $tersimpan = [];
        try {
            return Database::transaksi(static function (PDO $db) use ($akun, $kategori, $pesananId, $produkId, $deskripsi, $foto, &$tersimpan): int {
                $pesanan = null;
                if ($pesananId !== null) {
                    $s = $db->prepare('SELECT id FROM pesanan WHERE id = ? FOR UPDATE');
                    $s->execute([$pesananId]);
                    $pesanan = $s->fetch() === false ? null : self::pesananRujukan($pesananId);
                    if ($pesanan === null) {
                        throw new GagalException('Pesanan yang dirujuk tidak ditemukan.', 404);
                    }
                    $produkId = null; // rujukan pesanan sudah memuat produknya
                }
                $produk = $produkId !== null ? self::produkRujukan($produkId) : null;
                if ($produkId !== null && $produk === null) {
                    throw new GagalException('Produk yang dirujuk tidak ditemukan.', 404);
                }

                $pilihan = self::pilihanKategori($akun, $pesanan, $produk);
                if ($kategori === 'penerimaan_belum_dikonfirmasi' && $pesanan !== null && !array_key_exists($kategori, $pilihan)
                    && (int) $pesanan['seller_id'] === (int) $akun['id']) {
                    $alasan = self::alasanVerifikasiBelumBisa($pesanan);
                    throw new GagalException($alasan, 409, ['kategori' => $alasan]);
                }
                if (!array_key_exists($kategori, $pilihan)) {
                    throw new GagalException('Kategori ini tidak bisa dipakai untuk rujukan tersebut.', 422, ['kategori' => 'Pilih kategori lain.']);
                }
                if ($pilihan[$kategori] !== null) {
                    throw new GagalException($pilihan[$kategori], 409, ['kategori' => $pilihan[$kategori]]);
                }

                $idSaya = (int) $akun['id'];
                $terlapor = match (true) {
                    $pesanan !== null => (int) $pesanan['buyer_id'] === $idSaya ? (int) $pesanan['seller_id'] : (int) $pesanan['buyer_id'],
                    $produk !== null => (int) $produk['seller_id'],
                    default => null,
                };
                $produkTerkait = $produk['id'] ?? ($pesanan['produk_id'] ?? null);
                $konflik = self::adaAdminTerlibat($db, [$idSaya, $terlapor]);

                try {
                    $db->prepare(
                        "INSERT INTO laporan (sumber, pelapor_id, terlapor_id, kategori, pesanan_id, produk_id, deskripsi, konflik_kepentingan)
                         VALUES ('pengguna', ?, ?, ?, ?, ?, ?, ?)"
                    )->execute([$idSaya, $terlapor, $kategori, $pesanan['id'] ?? null, $pesanan === null ? $produkTerkait : null, $deskripsi, (int) $konflik]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        throw new GagalException('Sudah ada laporan aktif dengan kategori ini untuk pesanan ini.', 409);
                    }
                    throw $e;
                }
                $id = (int) $db->lastInsertId();
                self::simpanLampiran($db, $id, null, $idSaya, $foto, $tersimpan);

                if ($kategori === 'penerimaan_belum_dikonfirmasi') {
                    PesananModel::jalankanTransisi($db, (int) $pesanan['id'], 12, null, null, $id);
                }
                return $id;
            });
        } catch (Throwable $e) {
            self::hapusFile($tersimpan);
            throw $e;
        }
    }

    /**
     * Laporan yang dibuat Admin dari Detail Pengguna, Produk, atau Pesanan (asumsi Tahap 0).
     * Langsung berstatus Sedang Ditinjau karena Admin sendiri yang menemukan masalahnya.
     */
    public static function buatOlehAdmin(array $admin, string $kategori, ?int $pesananId, ?int $produkId, ?int $terlaporId, string $deskripsi): int
    {
        return Database::transaksi(static function (PDO $db) use ($admin, $kategori, $pesananId, $produkId, $terlaporId, $deskripsi): int {
            if ($kategori === 'penerimaan_belum_dikonfirmasi') {
                throw new GagalException('Verifikasi penerimaan hanya bisa diajukan oleh Seller pesanan.', 422, ['kategori' => 'Pilih kategori lain.']);
            }
            if (!array_key_exists($kategori, daftar('kategori_laporan'))) {
                throw new GagalException('Pilih kategori laporan.', 422, ['kategori' => 'Pilih kategori laporan.']);
            }
            $pesanan = $pesananId !== null ? self::pesananRujukan($pesananId) : null;
            $produk = $produkId !== null ? Database::satu('SELECT id, seller_id FROM produk WHERE id = ?', [$produkId]) : null;
            if (($pesananId !== null && $pesanan === null) || ($produkId !== null && $produk === null)) {
                throw new GagalException('Data yang dirujuk tidak ditemukan.', 404);
            }
            if (in_array($kategori, ['masalah_pesanan', 'koreksi_pesanan', 'masalah_buyer'], true) && $pesanan === null) {
                throw new GagalException('Kategori ini wajib merujuk sebuah pesanan.', 422, ['kategori' => 'Buat dari halaman Detail Pesanan.']);
            }
            if ($kategori === 'masalah_produk' && $produk === null && $pesanan === null) {
                throw new GagalException('Kategori ini wajib merujuk sebuah produk.', 422, ['kategori' => 'Buat dari halaman Detail Produk.']);
            }
            if ($terlaporId !== null) {
                $sah = $pesanan !== null ? [(int) $pesanan['buyer_id'], (int) $pesanan['seller_id']]
                     : ($produk !== null ? [(int) $produk['seller_id']] : [$terlaporId]);
                $akunTerlapor = Database::satu("SELECT id FROM akun WHERE id = ? AND peran = 'pengguna'", [$terlaporId]);
                if ($akunTerlapor === null || !in_array($terlaporId, $sah, true)) {
                    throw new GagalException('Terlapor harus pihak dari data yang dirujuk.', 422, ['terlapor_id' => 'Pilih terlapor yang sesuai.']);
                }
            }
            $terlibat = array_filter([$terlaporId, $pesanan['buyer_id'] ?? null, $pesanan['seller_id'] ?? null, $produk['seller_id'] ?? null]);
            if (!empty($admin['akun_pribadi_id']) && in_array((int) $admin['akun_pribadi_id'], array_map('intval', $terlibat), true)) {
                throw new GagalException('Data ini melibatkan akun pribadi Anda. Laporan harus dibuat oleh Admin lain.', 403);
            }

            $db->prepare(
                "INSERT INTO laporan (sumber, pelapor_id, terlapor_id, kategori, pesanan_id, produk_id, deskripsi, status, konflik_kepentingan, ditinjau_at)
                 VALUES ('admin', ?, ?, ?, ?, ?, ?, 'sedang_ditinjau', ?, NOW())"
            )->execute([
                $admin['id'], $terlaporId, $kategori, $pesanan['id'] ?? null, $produk['id'] ?? ($pesanan['produk_id'] ?? null), $deskripsi,
                (int) self::adaAdminTerlibat($db, $terlibat),
            ]);
            $id = (int) $db->lastInsertId();
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'buat_laporan', 'laporan', $id, null,
                ['kategori' => $kategori, 'status' => 'sedang_ditinjau'], null, $id);
            return $id;
        });
    }

    /* ===================== Tanggapan ===================== */

    /** Tanggapan dari pelapor atau terlapor (FR-LAP-08, FR-LAP-09). */
    public static function tanggapi(array $akun, int $id, string $isi, array $foto): void
    {
        $tersimpan = [];
        try {
            Database::transaksi(static function (PDO $db) use ($akun, $id, $isi, $foto, &$tersimpan): void {
                $laporan = self::kunci($db, $id);
                $peran = $laporan === null ? null : self::peranPengguna($laporan, (int) $akun['id']);
                if ($peran === null) {
                    throw new GagalException('Laporan tidak ditemukan.', 404);
                }
                if (!in_array($laporan['status'], self::STATUS_AKTIF, true)) {
                    throw new GagalException('Laporan ini sudah selesai, jadi tidak bisa ditanggapi lagi.', 409);
                }
                $db->prepare("INSERT INTO laporan_tanggapan (laporan_id, pengirim_id, peran, jenis, isi) VALUES (?, ?, ?, 'tanggapan', ?)")
                   ->execute([$id, $akun['id'], $peran, $isi]);
                $idTanggapan = (int) $db->lastInsertId();
                self::simpanLampiran($db, $id, $idTanggapan, (int) $akun['id'], $foto, $tersimpan);

                // Status laporan tidak berubah: hanya Admin yang mengubahnya (SKS 8.5).
            });
        } catch (Throwable $e) {
            self::hapusFile($tersimpan);
            throw $e;
        }
    }

    /**
     * Peran yang dimintai informasi oleh permintaan terakhir dan belum menjawab sesudahnya.
     *
     * @return list<string> 'pelapor' | 'terlapor'
     */
    private static function belumMenjawab(PDO $db, int $id): array
    {
        $s = $db->prepare("SELECT id, ditujukan_ke FROM laporan_tanggapan WHERE laporan_id = ? AND jenis = 'permintaan_informasi' ORDER BY id DESC LIMIT 1");
        $s->execute([$id]);
        $minta = $s->fetch();
        if ($minta === false) {
            return [];
        }
        $target = $minta['ditujukan_ke'] === 'keduanya' ? ['pelapor', 'terlapor'] : [$minta['ditujukan_ke']];
        $s = $db->prepare("SELECT DISTINCT peran FROM laporan_tanggapan WHERE laporan_id = ? AND id > ? AND jenis = 'tanggapan'");
        $s->execute([$id, $minta['id']]);
        return array_values(array_diff($target, $s->fetchAll(PDO::FETCH_COLUMN)));
    }

    /* ===================== Membaca ===================== */

    /** Peran Pengguna pada laporan: pelapor, terlapor, atau null. */
    private static function peranPengguna(array $laporan, int $idAkun): ?string
    {
        if ($laporan['sumber'] === 'pengguna' && (int) $laporan['pelapor_id'] === $idAkun) {
            return 'pelapor';
        }
        if ($laporan['terlapor_id'] !== null && (int) $laporan['terlapor_id'] === $idAkun) {
            return 'terlapor';
        }
        return null;
    }

    /** SQL penanda "Perlu tanggapan Anda": status Menunggu Informasi dan permintaan terakhir menyasar akun ini. */
    private const SQL_PERLU = "
        l.status = 'menunggu_informasi' AND EXISTS (
          SELECT 1 FROM laporan_tanggapan m
           WHERE m.id = (SELECT MAX(m2.id) FROM laporan_tanggapan m2 WHERE m2.laporan_id = l.id AND m2.jenis = 'permintaan_informasi')
             AND (
                  (l.sumber = 'pengguna' AND l.pelapor_id = :akun1 AND m.ditujukan_ke IN ('pelapor','keduanya')
                   AND NOT EXISTS (SELECT 1 FROM laporan_tanggapan r WHERE r.laporan_id = l.id AND r.id > m.id AND r.peran = 'pelapor'))
               OR (l.terlapor_id = :akun2 AND m.ditujukan_ke IN ('terlapor','keduanya')
                   AND NOT EXISTS (SELECT 1 FROM laporan_tanggapan r WHERE r.laporan_id = l.id AND r.id > m.id AND r.peran = 'terlapor'))
             ))";

    public static function jumlahPerluTanggapan(int $idAkun): int
    {
        return (int) Database::nilai('SELECT COUNT(*) FROM laporan l WHERE ' . self::SQL_PERLU, ['akun1' => $idAkun, 'akun2' => $idAkun]);
    }

    /**
     * Laporan Saya (dibuat akun ini) atau Melibatkan Saya (akun ini terlapor) — FR-LAP-06.
     */
    public static function daftarUntuk(int $idAkun, string $tab): array
    {
        $syarat = $tab === 'melibatkan' ? 'l.terlapor_id = :akun3' : "l.sumber = 'pengguna' AND l.pelapor_id = :akun3";
        return Database::semua(
            'SELECT l.id, l.kategori, l.status, l.sumber, l.pesanan_id, l.produk_id, l.dibuat_at, l.diubah_at,
                    s.produk_nama AS pesanan_produk, pr.nama AS produk_nama,
                    (' . self::SQL_PERLU . ') AS perlu_tanggapan
               FROM laporan l
               LEFT JOIN pesanan_snapshot s ON s.pesanan_id = l.pesanan_id
               LEFT JOIN produk pr ON pr.id = l.produk_id
              WHERE ' . $syarat . '
              ORDER BY FIELD(l.status, \'menunggu_informasi\', \'sedang_ditinjau\', \'menunggu_pemeriksaan\', \'tuntas\', \'ditutup\'), l.diubah_at DESC',
            ['akun1' => $idAkun, 'akun2' => $idAkun, 'akun3' => $idAkun]
        );
    }

    /** Laporan terkait sebuah pesanan yang boleh dilihat akun ini (untuk Detail Pesanan). */
    public static function untukPesanan(int $pesananId, array $akun): array
    {
        if ($akun['peran'] === 'admin') {
            return Database::semua('SELECT id, kategori, status FROM laporan WHERE pesanan_id = ? ORDER BY id DESC', [$pesananId]);
        }
        $id = (int) $akun['id'];
        return Database::semua(
            "SELECT id, kategori, status FROM laporan
              WHERE pesanan_id = ? AND ((sumber = 'pengguna' AND pelapor_id = ?) OR terlapor_id = ?) ORDER BY id DESC",
            [$pesananId, $id, $id]
        );
    }

    /**
     * Detail laporan. Pengguna tidak melihat catatan pemeriksaan Admin, lampiran yang dibatasi
     * (kecuali miliknya), dan nama pelapor pada laporan anonim.
     */
    public static function detailUntuk(int $id, array $akun): ?array
    {
        $l = Database::satu(
            'SELECT l.*, pl.nama AS pelapor_nama, pl.peran AS pelapor_jenis, tl.nama AS terlapor_nama,
                    s.produk_nama AS pesanan_produk, p.status AS pesanan_status, p.buyer_id, p.seller_id,
                    pr.nama AS produk_nama, pr.seller_id AS produk_seller_id
               FROM laporan l
               JOIN akun pl ON pl.id = l.pelapor_id
               LEFT JOIN akun tl ON tl.id = l.terlapor_id
               LEFT JOIN pesanan p ON p.id = l.pesanan_id
               LEFT JOIN pesanan_snapshot s ON s.pesanan_id = l.pesanan_id
               LEFT JOIN produk pr ON pr.id = l.produk_id
              WHERE l.id = ?',
            [$id]
        );
        if ($l === null) {
            return null;
        }
        $adalahAdmin = $akun['peran'] === 'admin';
        $l['peran_saya'] = $adalahAdmin ? 'admin' : self::peranPengguna($l, (int) $akun['id']);
        if ($l['peran_saya'] === null) {
            return null;
        }
        $l['anonim'] = !$adalahAdmin && $l['peran_saya'] === 'terlapor' && in_array($l['kategori'], self::KATEGORI_ANONIM, true);
        if ($l['anonim']) {
            $l['pelapor_nama'] = null;
        }

        $tanggapan = Database::semua(
            'SELECT t.*, a.nama AS pengirim_nama FROM laporan_tanggapan t JOIN akun a ON a.id = t.pengirim_id
              WHERE t.laporan_id = ? ' . ($adalahAdmin ? '' : "AND t.jenis <> 'catatan_pemeriksaan'") . ' ORDER BY t.id',
            [$id]
        );
        $lampiran = Database::semua('SELECT * FROM laporan_lampiran WHERE laporan_id = ? ORDER BY id', [$id]);
        $l['lampiran_awal'] = [];
        $perTanggapan = [];
        foreach ($lampiran as $f) {
            $boleh = $adalahAdmin || !$f['akses_dibatasi'] || (int) $f['pengunggah_id'] === (int) $akun['id'];
            if (!$boleh) {
                continue;
            }
            if ($f['tanggapan_id'] === null) {
                $l['lampiran_awal'][] = $f;
            } else {
                $perTanggapan[(int) $f['tanggapan_id']][] = $f;
            }
        }
        foreach ($tanggapan as &$t) {
            $t['lampiran'] = $perTanggapan[(int) $t['id']] ?? [];
            if ($l['anonim'] && $t['peran'] === 'pelapor') {
                $t['pengirim_nama'] = null;
            }
        }
        unset($t);
        $l['tanggapan'] = $tanggapan;

        $db = Database::pdo();
        $belum = in_array($l['status'], ['menunggu_informasi'], true) ? self::belumMenjawab($db, $id) : [];
        $l['menunggu_dari'] = $belum;
        $l['perlu_tanggapan'] = !$adalahAdmin && in_array($l['peran_saya'], $belum, true);
        $l['bisa_ditanggapi'] = !$adalahAdmin && in_array($l['status'], self::STATUS_AKTIF, true);
        $l['lewat_batas'] = self::lewatBatas($l);
        $l['konflik_saya'] = $adalahAdmin && self::adaKonflikUntuk($akun, $l);
        return $l;
    }

    /** Laporan Menunggu Pemeriksaan lebih dari 48 jam (SKS 15.5). Dihitung saat halaman dibuka. */
    public static function lewatBatas(array $l): bool
    {
        return $l['status'] === 'menunggu_pemeriksaan'
            && strtotime($l['dibuat_at']) + (int) config('waktu.batas_laporan_jam') * 3600 < time();
    }

    /** Path file lampiran bila akun boleh melihatnya. */
    public static function fileLampiran(int $idLampiran, array $akun): ?string
    {
        $f = Database::satu(
            'SELECT f.*, l.sumber, l.pelapor_id, l.terlapor_id FROM laporan_lampiran f JOIN laporan l ON l.id = f.laporan_id WHERE f.id = ?',
            [$idLampiran]
        );
        if ($f === null) {
            return null;
        }
        $idSaya = (int) $akun['id'];
        $boleh = $akun['peran'] === 'admin'
            || (int) $f['pengunggah_id'] === $idSaya
            || (!$f['akses_dibatasi'] && self::peranPengguna($f, $idSaya) !== null);
        if (!$boleh) {
            return null;
        }
        $akar = realpath(config('path.storage_lampiran'));
        $path = realpath(config('path.storage_lampiran') . '/' . $f['path']);
        return ($akar !== false && $path !== false && str_starts_with($path, $akar . DIRECTORY_SEPARATOR)) ? $path : null;
    }

    /* ===================== Konflik kepentingan (BRL-24) ===================== */

    /** Apakah akun pribadi Admin ini terlibat dalam laporan (pelapor, terlapor, pihak pesanan, atau Seller produk). */
    public static function adaKonflikUntuk(array $admin, array $laporan, ?array $pesanan = null): bool
    {
        $pribadi = (int) ($admin['akun_pribadi_id'] ?? 0);
        if ($pribadi === 0) {
            return false;
        }
        $terlibat = [(int) $laporan['terlapor_id']];
        if ($laporan['sumber'] === 'pengguna') {
            $terlibat[] = (int) $laporan['pelapor_id'];
        }
        if ($laporan['pesanan_id'] !== null) {
            $pesanan ??= Database::satu('SELECT buyer_id, seller_id FROM pesanan WHERE id = ?', [(int) $laporan['pesanan_id']]);
            $terlibat[] = (int) $pesanan['buyer_id'];
            $terlibat[] = (int) $pesanan['seller_id'];
        }
        if ($laporan['produk_id'] !== null) {
            $terlibat[] = (int) Database::nilai('SELECT seller_id FROM produk WHERE id = ?', [(int) $laporan['produk_id']]);
        }
        return in_array($pribadi, $terlibat, true);
    }

    private static function adaAdminTerlibat(PDO $db, array $idAkun): bool
    {
        $idAkun = array_values(array_unique(array_map('intval', array_filter($idAkun))));
        if ($idAkun === []) {
            return false;
        }
        $tanda = implode(',', array_fill(0, count($idAkun), '?'));
        $s = $db->prepare("SELECT COUNT(*) FROM akun WHERE peran = 'admin' AND akun_pribadi_id IN ($tanda)");
        $s->execute($idAkun);
        return (int) $s->fetchColumn() > 0;
    }

    /* ===================== Pemeriksaan Admin (SKS 8.5, 9.1) ===================== */

    /** Antrean laporan Admin (FR-ADM-09, FR-ADM-10). */
    public static function antrean(array $f, int $halaman, int $perHalaman): array
    {
        $where = ['1 = 1'];
        $param = [];
        if (!empty($f['status']) && array_key_exists($f['status'], daftar('status_laporan'))) {
            $where[] = 'l.status = ?';
            $param[] = $f['status'];
        } elseif (empty($f['semua'])) {
            $where[] = "l.status IN ('menunggu_pemeriksaan','sedang_ditinjau','menunggu_informasi')";
        }
        if (!empty($f['kategori']) && array_key_exists($f['kategori'], daftar('kategori_laporan'))) {
            $where[] = 'l.kategori = ?';
            $param[] = $f['kategori'];
        }
        if (!empty($f['terlapor'])) {
            $where[] = 'l.terlapor_id = ?';
            $param[] = (int) $f['terlapor'];
        }
        $sql = implode(' AND ', $where);
        $total = (int) Database::nilai("SELECT COUNT(*) FROM laporan l WHERE $sql", $param);
        $batas = max(1, $perHalaman);
        $lewati = max(0, ($halaman - 1) * $batas);
        $baris = Database::semua(
            "SELECT l.*, pl.nama AS pelapor_nama, tl.nama AS terlapor_nama
               FROM laporan l JOIN akun pl ON pl.id = l.pelapor_id LEFT JOIN akun tl ON tl.id = l.terlapor_id
              WHERE $sql
              ORDER BY FIELD(l.status, 'menunggu_pemeriksaan', 'menunggu_informasi', 'sedang_ditinjau', 'tuntas', 'ditutup'), l.dibuat_at ASC
              LIMIT $batas OFFSET $lewati",
            $param
        );
        foreach ($baris as &$b) {
            $b['lewat_batas'] = self::lewatBatas($b);
        }
        return ['baris' => $baris, 'total' => $total];
    }

    public static function jumlahPerStatus(): array
    {
        $hasil = array_fill_keys(array_keys(daftar('status_laporan')), 0);
        foreach (Database::semua('SELECT status, COUNT(*) AS jumlah FROM laporan GROUP BY status') as $r) {
            $hasil[$r['status']] = (int) $r['jumlah'];
        }
        return $hasil;
    }

    public static function jumlahLewatBatas(): int
    {
        return (int) Database::nilai(
            "SELECT COUNT(*) FROM laporan WHERE status = 'menunggu_pemeriksaan' AND dibuat_at < (NOW() - INTERVAL ? HOUR)",
            [(int) config('waktu.batas_laporan_jam')]
        );
    }

    /**
     * Mengunci laporan untuk tindakan Admin. Memastikan tidak ada konflik kepentingan.
     * Dipakai juga oleh tindakan Admin lain yang wajib berdasar laporan.
     */
    public static function kunciUntukAdmin(PDO $db, int $id, array $admin, bool $harusAktif = true, bool $harusDitinjau = false): array
    {
        $l = self::kunci($db, $id);
        if ($l === null) {
            throw new GagalException('Laporan tidak ditemukan.', 404);
        }
        if (self::adaKonflikUntuk($admin, $l)) {
            throw new GagalException('Kasus ini melibatkan akun pribadi Anda. Penanganannya harus oleh Admin lain.', 403);
        }
        if ($harusAktif && !in_array($l['status'], self::STATUS_AKTIF, true)) {
            throw new GagalException('Laporan ini sudah selesai. Buka kembali laporannya bila perlu tindakan lagi.', 409);
        }
        if ($harusDitinjau && $l['status'] !== 'sedang_ditinjau') {
            throw new GagalException('Ubah status laporan #' . $id . ' menjadi Sedang Ditinjau terlebih dahulu.', 409);
        }
        return $l;
    }

    public static function mulaiTinjau(array $admin, int $id): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $id): void {
            $l = self::kunciUntukAdmin($db, $id, $admin);
            if (!in_array($l['status'], ['menunggu_pemeriksaan', 'menunggu_informasi'], true)) {
                throw new GagalException('Laporan ini sudah sedang ditinjau.', 409);
            }
            $db->prepare("UPDATE laporan SET status = 'sedang_ditinjau', ditinjau_at = COALESCE(ditinjau_at, NOW()) WHERE id = ?")->execute([$id]);
            $tindakan = $l['status'] === 'menunggu_pemeriksaan' ? 'mulai_tinjau_laporan' : 'lanjut_tinjau_laporan';
            AktivitasAdminModel::catat($db, (int) $admin['id'], $tindakan, 'laporan', $id,
                ['status' => $l['status']], ['status' => 'sedang_ditinjau'], null, $id);
        });
    }

    /** Permintaan informasi tambahan (FR-LAP-10, SKS 8.4). */
    public static function mintaInfo(array $admin, int $id, string $ditujukan, string $isi): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $id, $ditujukan, $isi): void {
            $l = self::kunciUntukAdmin($db, $id, $admin, true, true);
            $boleh = [];
            if ($l['sumber'] === 'pengguna') {
                $boleh[] = 'pelapor';
            }
            if ($l['terlapor_id'] !== null) {
                $boleh[] = 'terlapor';
            }
            if (count($boleh) === 2) {
                $boleh[] = 'keduanya';
            }
            if (!in_array($ditujukan, $boleh, true)) {
                throw new GagalException('Pihak yang dimintai informasi tidak ada pada laporan ini.', 422, ['ditujukan_ke' => 'Pilih pihak yang tersedia.']);
            }
            $db->prepare("INSERT INTO laporan_tanggapan (laporan_id, pengirim_id, peran, jenis, ditujukan_ke, isi) VALUES (?, ?, 'admin', 'permintaan_informasi', ?, ?)")
               ->execute([$id, $admin['id'], $ditujukan, $isi]);
            $db->prepare("UPDATE laporan SET status = 'menunggu_informasi', ditinjau_at = COALESCE(ditinjau_at, NOW()) WHERE id = ?")->execute([$id]);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'minta_informasi', 'laporan', $id,
                ['status' => $l['status']], ['status' => 'menunggu_informasi', 'ditujukan_ke' => $ditujukan], null, $id);
        });
    }

    /** Catatan pemeriksaan, hanya terlihat oleh Admin. */
    public static function catatan(array $admin, int $id, string $isi): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $id, $isi): void {
            self::kunciUntukAdmin($db, $id, $admin, false);
            $db->prepare("INSERT INTO laporan_tanggapan (laporan_id, pengirim_id, peran, jenis, isi) VALUES (?, ?, 'admin', 'catatan_pemeriksaan', ?)")
               ->execute([$id, $admin['id'], $isi]);
        });
    }

    /**
     * Menuntaskan atau menutup laporan (FR-LAP-11). Laporan verifikasi penerimaan yang pesanannya
     * masih menunggu keputusan hanya bisa diselesaikan lewat transisi 14, 15, atau 16.
     */
    public static function selesaikan(array $admin, int $id, string $status, string $hasil): void
    {
        if (!in_array($status, ['tuntas', 'ditutup'], true)) {
            throw new GagalException('Pilih Tuntas atau Ditutup.', 422);
        }
        Database::transaksi(static function (PDO $db) use ($admin, $id, $status, $hasil): void {
            $l = self::kunciUntukAdmin($db, $id, $admin, true, true);
            if ($l['kategori'] === 'penerimaan_belum_dikonfirmasi') {
                $statusPesanan = Database::nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $l['pesanan_id']]);
                if ($statusPesanan === 'menunggu_verifikasi_admin') {
                    throw new GagalException('Pesanan masih menunggu verifikasi. Pilih salah satu keputusan verifikasi di bawah, bukan menutup laporan.', 409);
                }
            }
            $db->prepare('UPDATE laporan SET status = ?, hasil_catatan = ?, ditinjau_at = COALESCE(ditinjau_at, NOW()) WHERE id = ?')
               ->execute([$status, $hasil, $id]);
            $db->prepare("INSERT INTO laporan_tanggapan (laporan_id, pengirim_id, peran, jenis, isi) VALUES (?, ?, 'admin', 'hasil', ?)")
               ->execute([$id, $admin['id'], $hasil]);
            AktivitasAdminModel::catat($db, (int) $admin['id'], $status === 'tuntas' ? 'tuntaskan_laporan' : 'tutup_laporan', 'laporan', $id,
                ['status' => $l['status']], ['status' => $status], $hasil, $id);
        });
    }

    /** Membuka kembali laporan Tuntas/Ditutup (SKS 8.5). Hasil verifikasi penerimaan bersifat final. */
    public static function bukaKembali(array $admin, int $id, string $alasan): void
    {
        Database::transaksi(static function (PDO $db) use ($admin, $id, $alasan): void {
            $l = self::kunciUntukAdmin($db, $id, $admin, false);
            if (in_array($l['status'], self::STATUS_AKTIF, true)) {
                throw new GagalException('Laporan ini masih aktif.', 409);
            }
            if ($l['hasil_kode'] !== null) {
                throw new GagalException('Laporan verifikasi penerimaan yang sudah diputuskan tidak bisa dibuka kembali karena status pesanannya sudah final.', 409);
            }
            try {
                $db->prepare("UPDATE laporan SET status = 'sedang_ditinjau' WHERE id = ?")->execute([$id]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw new GagalException('Sudah ada laporan aktif lain dengan kategori yang sama untuk pesanan ini. Tangani laporan itu.', 409);
                }
                throw $e;
            }
            $db->prepare("INSERT INTO laporan_tanggapan (laporan_id, pengirim_id, peran, jenis, isi) VALUES (?, ?, 'admin', 'hasil', ?)")
               ->execute([$id, $admin['id'], 'Laporan dibuka kembali: ' . $alasan]);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'buka_kembali_laporan', 'laporan', $id,
                ['status' => $l['status']], ['status' => 'sedang_ditinjau'], $alasan, $id);
        });
    }

    /** Penanda lampiran (SKS 8.6): tidak_relevan atau akses_dibatasi. File tidak pernah dihapus. */
    public static function tandaiLampiran(array $admin, int $idLampiran, string $penanda, bool $nilai): void
    {
        if (!in_array($penanda, ['tidak_relevan', 'akses_dibatasi'], true)) {
            throw new GagalException('Penanda tidak dikenal.', 422);
        }
        Database::transaksi(static function (PDO $db) use ($admin, $idLampiran, $penanda, $nilai): void {
            $s = $db->prepare('SELECT * FROM laporan_lampiran WHERE id = ? FOR UPDATE');
            $s->execute([$idLampiran]);
            $f = $s->fetch();
            if ($f === false) {
                throw new GagalException('Lampiran tidak ditemukan.', 404);
            }
            self::kunciUntukAdmin($db, (int) $f['laporan_id'], $admin, false);
            // $penanda sudah dibatasi ke dua nama kolom di atas.
            $db->prepare("UPDATE laporan_lampiran SET $penanda = ? WHERE id = ?")->execute([(int) $nilai, $idLampiran]);
            AktivitasAdminModel::catat($db, (int) $admin['id'], 'tandai_lampiran', 'lampiran', $idLampiran,
                [$penanda => (bool) $f[$penanda]], [$penanda => $nilai], null, (int) $f['laporan_id']);
        });
    }

    /**
     * Laporan Sedang Ditinjau yang bisa dijadikan dasar tindakan Admin terhadap sebuah objek.
     *
     * @param string $objek 'akun' | 'produk' | 'pesanan'
     */
    public static function dasarTindakan(string $objek, int $id, array $admin): array
    {
        [$syarat, $param] = match ($objek) {
            'akun' => ['l.terlapor_id = ?', [$id]],
            'produk' => ['(l.produk_id = ? OR l.pesanan_id IN (SELECT p.id FROM pesanan p WHERE p.produk_id = ?))', [$id, $id]],
            'pesanan' => ['l.pesanan_id = ?', [$id]],
        };
        $baris = Database::semua(
            "SELECT l.* FROM laporan l WHERE $syarat AND l.status = 'sedang_ditinjau' ORDER BY l.id DESC",
            $param
        );
        return array_values(array_filter($baris, static fn (array $l) => !self::adaKonflikUntuk($admin, $l)));
    }

    /** Memastikan laporan sah sebagai dasar tindakan pada objek tertentu (dipakai AdminModel). */
    public static function wajibDasar(PDO $db, int $laporanId, array $admin, string $objek, int $idObjek): array
    {
        $l = self::kunciUntukAdmin($db, $laporanId, $admin, true, true);
        $cocok = match ($objek) {
            'akun' => (int) $l['terlapor_id'] === $idObjek,
            'produk' => (int) $l['produk_id'] === $idObjek
                || ($l['pesanan_id'] !== null && (int) Database::nilai('SELECT produk_id FROM pesanan WHERE id = ?', [(int) $l['pesanan_id']]) === $idObjek),
            'pesanan' => (int) $l['pesanan_id'] === $idObjek,
        };
        if (!$cocok) {
            throw new GagalException('Laporan #' . $laporanId . ' tidak merujuk data ini, jadi tidak bisa dijadikan dasar tindakan.', 403);
        }
        return $l;
    }

    /* ===================== Bantuan ===================== */

    private static function kunci(PDO $db, int $id): ?array
    {
        $s = $db->prepare('SELECT * FROM laporan WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        $l = $s->fetch();
        return $l === false ? null : $l;
    }

    /** Menyimpan foto lampiran ke folder privat storage/lampiran/{id laporan}. */
    private static function simpanLampiran(PDO $db, int $laporanId, ?int $tanggapanId, int $pengunggahId, array $foto, array &$tersimpan): void
    {
        $folder = config('path.storage_lampiran') . '/' . $laporanId;
        $s = $db->prepare('INSERT INTO laporan_lampiran (laporan_id, tanggapan_id, pengunggah_id, path) VALUES (?, ?, ?, ?)');
        foreach ($foto as $f) {
            $nama = Upload::simpan($f, $folder);
            $tersimpan[] = $folder . '/' . $nama;
            $s->execute([$laporanId, $tanggapanId, $pengunggahId, $laporanId . '/' . $nama]);
        }
    }

    private static function hapusFile(array $daftar): void
    {
        foreach ($daftar as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
