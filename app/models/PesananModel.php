<?php
/**
 * Pesanan dan state machine 19 transisi (SKS 6).
 *
 * ATURAN UTAMA: status pesanan hanya boleh diubah lewat jalankanTransisi().
 * Tabel TRANSISI di bawah adalah satu-satunya definisi transisi (SKS 6.2).
 */

declare(strict_types=1);

final class PesananModel
{
    /**
     * dari     : status asal yang diizinkan (null = pesanan baru)
     * ke       : status tujuan ('*sebelumnya' = kembali ke status sebelum pengajuan pembatalan)
     * aktor    : buyer | seller | pihak (buyer/seller) | diminta | diminta_atau_pengaju | sistem | admin
     * alasan   : alasan wajib diisi
     * laporan  : wajib dari laporan; null = kategori apa pun yang merujuk pesanan ini
     * siklus   : siklus hidup produk setelah transisi (null = tetap)
     * sembunyi : produk disembunyikan dengan sumber "pembatalan oleh Admin"
     * hasil    : hasil laporan Penerimaan Belum Dikonfirmasi
     */
    public const TRANSISI = [
        1  => ['dari' => [null], 'ke' => 'menunggu_konfirmasi', 'aktor' => 'buyer', 'siklus' => 'menunggu_konfirmasi'],
        2  => ['dari' => ['menunggu_konfirmasi'], 'ke' => 'diterima', 'aktor' => 'seller', 'siklus' => 'dipesan'],
        3  => ['dari' => ['menunggu_konfirmasi'], 'ke' => 'ditolak', 'aktor' => 'seller', 'siklus' => 'tersedia'],
        4  => ['dari' => ['menunggu_konfirmasi'], 'ke' => 'dibatalkan', 'aktor' => 'buyer', 'siklus' => 'tersedia'],
        5  => ['dari' => ['menunggu_konfirmasi'], 'ke' => 'dibatalkan', 'aktor' => 'admin', 'alasan' => true, 'laporan' => null, 'siklus' => 'tersedia'],
        6  => ['dari' => ['diterima'], 'ke' => 'diproses', 'aktor' => 'seller'],
        7  => ['dari' => ['diproses'], 'ke' => 'dikirim', 'aktor' => 'seller'],
        8  => ['dari' => ['diterima', 'diproses'], 'ke' => 'menunggu_persetujuan_pembatalan', 'aktor' => 'pihak', 'alasan' => true],
        9  => ['dari' => ['menunggu_persetujuan_pembatalan'], 'ke' => 'dibatalkan', 'aktor' => 'diminta', 'siklus' => 'tersedia'],
        10 => ['dari' => ['menunggu_persetujuan_pembatalan'], 'ke' => '*sebelumnya', 'aktor' => 'diminta_atau_pengaju'],
        11 => ['dari' => ['dikirim'], 'ke' => 'selesai', 'aktor' => 'buyer', 'siklus' => 'terjual'],
        12 => ['dari' => ['dikirim'], 'ke' => 'menunggu_verifikasi_admin', 'aktor' => 'sistem', 'laporan' => ['penerimaan_belum_dikonfirmasi']],
        13 => ['dari' => ['menunggu_verifikasi_admin'], 'ke' => 'selesai', 'aktor' => 'buyer', 'siklus' => 'terjual', 'hasil' => 'dikonfirmasi_buyer'],
        14 => ['dari' => ['menunggu_verifikasi_admin'], 'ke' => 'selesai', 'aktor' => 'admin', 'alasan' => true,
               'laporan' => ['penerimaan_belum_dikonfirmasi'], 'siklus' => 'terjual', 'hasil' => 'terbukti_diterima'],
        15 => ['dari' => ['menunggu_verifikasi_admin'], 'ke' => 'dibatalkan', 'aktor' => 'admin', 'alasan' => true,
               'laporan' => ['penerimaan_belum_dikonfirmasi'], 'siklus' => 'tersedia', 'sembunyi' => true, 'hasil' => 'dibatalkan'],
        16 => ['dari' => ['menunggu_verifikasi_admin'], 'ke' => 'tidak_dapat_diverifikasi', 'aktor' => 'admin', 'alasan' => true,
               'laporan' => ['penerimaan_belum_dikonfirmasi'], 'siklus' => 'dihapus', 'hasil' => 'tidak_dapat_diverifikasi'],
        17 => ['dari' => ['diterima', 'diproses', 'menunggu_persetujuan_pembatalan', 'dikirim'], 'ke' => 'dibatalkan', 'aktor' => 'admin',
               'alasan' => true, 'laporan' => null, 'siklus' => 'tersedia', 'sembunyi' => true],
        18 => ['dari' => ['dikirim'], 'ke' => 'diproses', 'aktor' => 'admin', 'alasan' => true, 'laporan' => ['koreksi_pesanan']],
        19 => ['dari' => ['diproses'], 'ke' => 'diterima', 'aktor' => 'admin', 'alasan' => true, 'laporan' => ['koreksi_pesanan']],
    ];

    /** Transisi yang boleh dijalankan Admin dari halaman laporan (SKS 9.1). */
    public const TRANSISI_ADMIN = [5, 14, 15, 16, 17, 18, 19];

    /** Penjelasan transisi Admin untuk form keputusan di halaman laporan. */
    public const LABEL_ADMIN = [
        5  => 'Batalkan pesanan yang belum diterima Seller. Produk kembali Tersedia.',
        14 => 'Barang terbukti diterima. Pesanan Selesai, produk Terjual.',
        15 => 'Batalkan pesanan. Produk kembali Tersedia tetapi disembunyikan sampai diperiksa.',
        16 => 'Tidak dapat diverifikasi. Pesanan berakhir dan produk dihapus.',
        17 => 'Batalkan pesanan yang sedang berjalan. Produk kembali Tersedia tetapi disembunyikan.',
        18 => 'Koreksi: kembalikan status dari Dikirim ke Diproses.',
        19 => 'Koreksi: kembalikan status dari Diproses ke Diterima.',
    ];

    /** Kelompok tab di daftar pesanan. Kelompok aktif dan akhir mengikuti pembagian menu SKS 11.2. */
    public const KELOMPOK = [
        'menunggu' => ['aktif' => true,  'label' => 'Menunggu',   'status' => ['menunggu_konfirmasi']],
        'diproses' => ['aktif' => true,  'label' => 'Diproses',   'status' => ['diterima', 'diproses', 'menunggu_persetujuan_pembatalan']],
        'dikirim'  => ['aktif' => true,  'label' => 'Dikirim',    'status' => ['dikirim', 'menunggu_verifikasi_admin']],
        'selesai'  => ['aktif' => false, 'label' => 'Selesai',    'status' => ['selesai']],
        'batal'    => ['aktif' => false, 'label' => 'Dibatalkan', 'status' => ['ditolak', 'dibatalkan', 'tidak_dapat_diverifikasi']],
    ];

    /** Tahapan peta pesanan (jalur normal transisi 1 → 2 → 6 → 7 → 11). */
    public const TAHAP = [
        'menunggu_konfirmasi' => ['judul' => 'Pesanan dibuat',            'ket' => 'Pesanan terkirim ke penjual.'],
        'diterima'            => ['judul' => 'Diterima penjual',          'ket' => 'Nomor telepon saling terlihat.'],
        'diproses'            => ['judul' => 'Diproses',                  'ket' => 'Pembayaran dan penyerahan disepakati.'],
        'dikirim'             => ['judul' => 'Dikirim / siap diserahkan', 'ket' => 'Menunggu pembeli menerima barang.'],
        'selesai'             => ['judul' => 'Selesai',                   'ket' => 'Pembeli sudah menerima barang.'],
    ];

    /** Posisi status pada tahapan; status sampingan menumpang pada tahap terdekat. */
    private const POSISI_TAHAP = [
        'menunggu_konfirmasi' => 0, 'diterima' => 1, 'diproses' => 2, 'dikirim' => 3,
        'menunggu_verifikasi_admin' => 3, 'selesai' => 4,
    ];

    /* ===================== Membuat pesanan (transisi 1) ===================== */

    /**
     * Membuat pesanan baru dengan penguncian baris produk (FR-PSN-01 s.d. FR-PSN-05, BRL-12).
     * Dua Buyer yang memesan bersamaan akan antre di SELECT ... FOR UPDATE; yang kedua
     * melihat produk sudah tidak Tersedia. UNIQUE produk_aktif menjadi pengaman terakhir.
     */
    public static function buat(
        array $buyer, int $produkId, string $metode, ?string $catatan, ?PDO $dbLuar = null
    ): int {
        $folderSnapshot = config('path.storage_snapshot');
        $salinan = [];

        // $dbLuar dipakai CheckoutModel agar beberapa pesanan dibuat dalam satu transaksi.
        $kerja = static function (PDO $db) use ($buyer, $produkId, $metode, $catatan, $folderSnapshot, &$salinan): int {
                $produk = ProdukModel::kunci($db, $produkId);
                if ($produk === null || $produk['siklus'] !== 'tersedia' || $produk['visibilitas'] !== 'publik') {
                    throw new GagalException('Produk ini baru saja dipesan orang lain atau tidak lagi tersedia. Silakan pilih produk lain.', 409);
                }
                if ((int) $produk['seller_id'] === (int) $buyer['id']) {
                    // BRL-13: pesanan tidak pernah terbentuk.
                    throw new GagalException('Anda tidak bisa memesan produk milik sendiri.', 403);
                }
                $s = $db->prepare('SELECT id, nama, telepon, telepon_setuju_at, status FROM akun WHERE id IN (?, ?) FOR UPDATE');
                $s->execute([$buyer['id'], $produk['seller_id']]);
                $pihak = array_column($s->fetchAll(), null, 'id');
                $dataBuyer = $pihak[(int) $buyer['id']] ?? null;
                $dataSeller = $pihak[(int) $produk['seller_id']] ?? null;
                if ($dataBuyer === null || $dataBuyer['status'] !== 'aktif' || $dataSeller === null || $dataSeller['status'] !== 'aktif') {
                    throw new GagalException('Pesanan tidak bisa dibuat untuk produk ini saat ini.', 409);
                }
                if (!Auth::teleponLengkap($dataBuyer)) {
                    throw new GagalException('Lengkapi nomor telepon dan persetujuannya di Profil sebelum memesan.', 403);
                }

                try {
                    $db->prepare('INSERT INTO pesanan (produk_id, buyer_id, seller_id) VALUES (?, ?, ?)')
                       ->execute([$produkId, $buyer['id'], $produk['seller_id']]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        throw new GagalException('Produk ini baru saja dipesan orang lain. Silakan pilih produk lain.', 409);
                    }
                    throw $e;
                }
                $id = (int) $db->lastInsertId();

                self::catatRiwayat($db, $id, 1, null, 'menunggu_konfirmasi', 'buyer', (int) $buyer['id'], null, null);
                $db->prepare("UPDATE produk SET siklus = 'menunggu_konfirmasi' WHERE id = ?")->execute([$produkId]);

                // Snapshot (SKS 6.7): data tidak pernah berubah setelah ini.
                $info = $db->prepare(
                    'SELECT t.nama AS tipe, j.nama AS jenis, k.nama AS kategori FROM tipe t JOIN jenis j ON j.id = t.jenis_id
                       JOIN kategori k ON k.id = j.kategori_id WHERE t.id = ?'
                );
                $info->execute([$produk['tipe_id']]);
                $struktur = $info->fetch();

                $db->prepare(
                    'INSERT INTO pesanan_snapshot (pesanan_id, buyer_nama, buyer_telepon, seller_nama, seller_telepon, produk_nama,
                       kategori_nama, jenis_nama, tipe_nama, ukuran_label, tanpa_label, ukuran_eu, kondisi, harga, metode_penyerahan, catatan_buyer)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $id, $dataBuyer['nama'], $dataBuyer['telepon'], $dataSeller['nama'], (string) $dataSeller['telepon'],
                    $produk['nama'], $struktur['kategori'], $struktur['jenis'], $struktur['tipe'],
                    $produk['ukuran_label'], $produk['tanpa_label'], $produk['ukuran_eu'], $produk['kondisi'], $produk['harga'],
                    $metode, $catatan,
                ]);

                $ukuran = $db->prepare(
                    'SELECT ku.nama, pu.nilai, tku.urutan FROM produk_ukuran pu
                       JOIN kolom_ukuran ku ON ku.id = pu.kolom_ukuran_id
                       JOIN tipe_kolom_ukuran tku ON tku.kolom_ukuran_id = pu.kolom_ukuran_id AND tku.tipe_id = ?
                      WHERE pu.produk_id = ? ORDER BY tku.urutan'
                );
                $ukuran->execute([$produk['tipe_id'], $produkId]);
                $simpanUkuran = $db->prepare('INSERT INTO pesanan_snapshot_ukuran (pesanan_id, nama_kolom, nilai, urutan) VALUES (?, ?, ?, ?)');
                foreach ($ukuran->fetchAll() as $u) {
                    $simpanUkuran->execute([$id, $u['nama'], $u['nilai'], $u['urutan']]);
                }

                // Salinan permanen semua foto (keputusan Tahap 0, pertanyaan 1).
                $foto = $db->prepare('SELECT path, urutan FROM produk_foto WHERE produk_id = ? ORDER BY urutan, id');
                $foto->execute([$produkId]);
                $simpanFoto = $db->prepare('INSERT INTO pesanan_snapshot_foto (pesanan_id, path, urutan) VALUES (?, ?, ?)');
                $folderPesanan = $folderSnapshot . '/' . $id;
                if (!is_dir($folderPesanan) && !mkdir($folderPesanan, 0775, true) && !is_dir($folderPesanan)) {
                    throw new RuntimeException('Folder snapshot tidak bisa dibuat.');
                }
                foreach ($foto->fetchAll() as $f) {
                    $asal = config('path.upload_produk') . '/' . basename($f['path']);
                    $namaBaru = bin2hex(random_bytes(16)) . '.' . pathinfo($f['path'], PATHINFO_EXTENSION);
                    if (!is_file($asal) || !copy($asal, $folderPesanan . '/' . $namaBaru)) {
                        throw new RuntimeException('Foto produk gagal disalin ke snapshot: ' . $f['path']);
                    }
                    $salinan[] = $folderPesanan . '/' . $namaBaru;
                    $simpanFoto->execute([$id, $id . '/' . $namaBaru, $f['urutan']]);
                }
                return $id;
        };

        if ($dbLuar !== null) {
            // Saat dipakai CheckoutModel, transaksi induk yang membatalkan perubahan.
            // Salinan snapshot milik percobaan ini tetap dibersihkan bila gagal.
            try {
                return $kerja($dbLuar);
            } catch (Throwable $e) {
                foreach ($salinan as $file) {
                    @unlink($file);
                }
                throw $e;
            }
        }
        try {
            return Database::transaksi($kerja);
        } catch (Throwable $e) {
            foreach ($salinan as $file) {
                @unlink($file);
            }
            throw $e;
        }
    }

    /* ===================== State machine ===================== */

    /**
     * Satu-satunya fungsi pengubah status pesanan (BRL-15, SKS 6.2).
     * Wajib dipanggil di dalam Database::transaksi().
     *
     * @param array|null $akun  Akun pelaku; null berarti Sistem (transisi 12).
     * @param array      $ekstra Untuk transisi 8: ['alasan_kode' => ..., 'keterangan' => ...];
     *                           untuk transisi 10: ['hasil' => 'ditolak'|'ditarik'].
     */
    public static function jalankanTransisi(
        PDO $db, int $pesananId, int $nomor, ?array $akun, ?string $alasan = null, ?int $laporanId = null, array $ekstra = []
    ): array {
        $def = self::TRANSISI[$nomor] ?? null;
        if ($def === null || $nomor === 1) {
            throw new GagalException('Perubahan status ini tidak dikenal.', 400);
        }

        $s = $db->prepare('SELECT * FROM pesanan WHERE id = ? FOR UPDATE');
        $s->execute([$pesananId]);
        $pesanan = $s->fetch();
        if ($pesanan === false) {
            throw new GagalException('Pesanan tidak ditemukan.', 404);
        }

        // Status harus masih sama dengan saat tombol ditekan (SKS 6.2, aturan pelaksanaan 1).
        if (!in_array($pesanan['status'], $def['dari'], true)) {
            throw new GagalException(
                'Status pesanan sudah berubah menjadi "' . label('status_pesanan', $pesanan['status'])
                . '", jadi tindakan ini tidak bisa dijalankan. Muat ulang halaman untuk melihat keadaan terbaru.',
                409
            );
        }

        $pengajuan = $pesanan['status'] === 'menunggu_persetujuan_pembatalan' ? self::pengajuanMenunggu($db, $pesananId) : null;
        $peran = self::periksaAktor($db, $def, $pesanan, $akun, $pengajuan, $laporanId, $ekstra);

        $alasan = $alasan !== null ? trim($alasan) : null;
        if (!empty($def['alasan']) && $nomor !== 8 && ($alasan === null || $alasan === '')) {
            throw new GagalException('Alasan wajib diisi untuk tindakan ini.', 422, ['alasan' => 'Tulis alasan perubahan status.']);
        }

        $statusBaru = $def['ke'] === '*sebelumnya' ? $pengajuan['status_sebelum'] : $def['ke'];
        $idPelaku = $akun === null ? null : (int) $akun['id'];

        // 1. Status pesanan.
        $dikirimAt = match (true) {
            $statusBaru === 'dikirim' => date('Y-m-d H:i:s'),
            $nomor === 18 => null,                        // koreksi mundur dari Dikirim
            default => $pesanan['dikirim_at'],
        };
        $db->prepare('UPDATE pesanan SET status = ?, dikirim_at = ? WHERE id = ?')->execute([$statusBaru, $dikirimAt, $pesananId]);

        // 2. Pembatalan bersama (riwayat hanya-tambah).
        $alasanRiwayat = $alasan;
        if ($nomor === 8) {
            $kode = $ekstra['alasan_kode'] ?? '';
            $keterangan = $ekstra['keterangan'] ?? null;
            if (!array_key_exists($kode, daftar('alasan_pembatalan')) || ($kode === 'lainnya' && $keterangan === null)) {
                throw new GagalException('Pilih alasan pembatalan. Untuk "Lainnya", keterangan wajib diisi.', 422);
            }
            $diminta = $peran === 'buyer' ? (int) $pesanan['seller_id'] : (int) $pesanan['buyer_id'];
            $db->prepare(
                'INSERT INTO pengajuan_pembatalan (pesanan_id, pengaju_id, diminta_id, alasan, keterangan, status_sebelum) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$pesananId, $idPelaku, $diminta, $kode, $keterangan, $pesanan['status']]);
            $alasanRiwayat = label('alasan_pembatalan', $kode) . ($keterangan ? ': ' . $keterangan : '');
        } elseif ($pengajuan !== null) {
            $hasil = match ($nomor) {
                9 => 'disetujui',
                10 => $ekstra['hasil'],
                17 => 'diakhiri_admin',
            };
            $db->prepare('INSERT INTO pengajuan_pembatalan_jawaban (pengajuan_id, hasil, pelaku_peran, pelaku_id) VALUES (?, ?, ?, ?)')
               ->execute([$pengajuan['id'], $hasil, $peran, $idPelaku]);
            if ($nomor === 9 || $nomor === 10) {
                $alasanRiwayat = 'Pengajuan pembatalan ' . label('hasil_pengajuan', $hasil);
            }
        }

        // 3. Riwayat status.
        self::catatRiwayat($db, $pesananId, $nomor, $pesanan['status'], $statusBaru, $peran, $idPelaku, $alasanRiwayat, $laporanId);

        // 4. Efek ke produk (SKS 6.2, kolom terakhir).
        if (!empty($def['siklus']) || !empty($def['sembunyi'])) {
            $produk = ProdukModel::kunci($db, (int) $pesanan['produk_id']);
            if (!empty($def['siklus'])) {
                $db->prepare('UPDATE produk SET siklus = ? WHERE id = ?')->execute([$def['siklus'], $produk['id']]);
            }
            $sumberAdmin = in_array($produk['sumber_sembunyi'], ['moderasi_admin', 'pembatalan_admin', 'penangguhan'], true);
            if (!empty($def['sembunyi']) && !$sumberAdmin) {
                ProdukModel::aturVisibilitas($db, $produk, 'disembunyikan', 'pembatalan_admin', 'admin', $idPelaku, $alasan, $laporanId);
            }
        }

        // 5. Efek ke laporan verifikasi penerimaan (SKS 6.5, 8.5).
        if (!empty($def['hasil'])) {
            $idLaporan = $laporanId ?? self::laporanVerifikasiAktif($db, $pesananId);
            if ($idLaporan !== null) {
                $db->prepare(
                    "UPDATE laporan SET status = 'tuntas', hasil_kode = ?, hasil_catatan = COALESCE(?, hasil_catatan),
                            ditinjau_at = COALESCE(ditinjau_at, NOW()) WHERE id = ?"
                )->execute([$def['hasil'], $nomor === 13 ? 'Buyer mengonfirmasi penerimaan barang.' : $alasan, $idLaporan]);
            }
        }

        // 6. Notifikasi dalam aplikasi untuk pihak lain (fitur tambahan).
        $penerima = [];
        if (!empty($pesanan['buyer_id'])) {
            $penerima[(int) $pesanan['buyer_id']] = true;
        }
        if (!empty($pesanan['seller_id'])) {
            $penerima[(int) $pesanan['seller_id']] = true;
        }
        foreach (array_keys($penerima) as $idPenerima) {
            if ($idPelaku !== null && $idPenerima === $idPelaku) {
                continue;
            }
            NotifikasiModel::kirimDalam(
                $db, $idPenerima, 'status_pesanan',
                'Status pesanan #' . $pesananId . ' diperbarui',
                'Pesanan #' . $pesananId . ' kini berstatus "' . label('status_pesanan', $statusBaru) . '".',
                '/pesanan/' . $pesananId
            );
        }

        $pesanan['status'] = $statusBaru;
        return $pesanan;
    }

    /**
     * Memastikan akun boleh menjalankan transisi. Mengembalikan peran untuk riwayat.
     */
    private static function periksaAktor(PDO $db, array $def, array $pesanan, ?array $akun, ?array $pengajuan, ?int $laporanId, array $ekstra): string
    {
        $tolak = static function (string $pesan = 'Anda tidak berhak melakukan tindakan ini pada pesanan ini.'): never {
            throw new GagalException($pesan, 403);
        };

        if ($def['aktor'] === 'sistem') {
            if ($akun !== null) {
                $tolak();
            }
            if ($laporanId === null) {
                throw new RuntimeException('Transisi sistem wajib berasal dari laporan.');
            }
            return 'sistem';
        }
        if ($akun === null) {
            $tolak();
        }

        $id = (int) $akun['id'];
        $adalahBuyer = $akun['peran'] === 'pengguna' && $id === (int) $pesanan['buyer_id'];
        $adalahSeller = $akun['peran'] === 'pengguna' && $id === (int) $pesanan['seller_id'];

        switch ($def['aktor']) {
            case 'buyer':
                return $adalahBuyer ? 'buyer' : $tolak();
            case 'seller':
                return $adalahSeller ? 'seller' : $tolak();
            case 'pihak':
                return $adalahBuyer ? 'buyer' : ($adalahSeller ? 'seller' : $tolak());
            case 'diminta':
                if ($pengajuan === null || (int) $pengajuan['diminta_id'] !== $id) {
                    $tolak('Hanya pihak yang dimintai persetujuan yang bisa menjawab pengajuan ini.');
                }
                return $adalahBuyer ? 'buyer' : 'seller';
            case 'diminta_atau_pengaju':
                $hasil = $ekstra['hasil'] ?? '';
                if ($pengajuan === null
                    || ($hasil === 'ditolak' && (int) $pengajuan['diminta_id'] !== $id)
                    || ($hasil === 'ditarik' && (int) $pengajuan['pengaju_id'] !== $id)
                    || !in_array($hasil, ['ditolak', 'ditarik'], true)) {
                    $tolak();
                }
                return $adalahBuyer ? 'buyer' : 'seller';
            case 'admin':
                if ($akun['peran'] !== 'admin') {
                    $tolak();
                }
                self::periksaLaporanAdmin($db, $def, $pesanan, $akun, $laporanId);
                return 'admin';
        }
        $tolak();
    }

    /**
     * Admin hanya bertindak lewat laporan Sedang Ditinjau, tanpa konflik kepentingan (BRL-21, BRL-24).
     * Laporan harus merujuk pesanan ini. Pengecualian SKS 3.6: laporan penangguhan boleh dipakai untuk
     * pesanan aktif milik akun terlapor yang ditangguhkan, khusus transisi yang tidak mensyaratkan kategori.
     */
    private static function periksaLaporanAdmin(PDO $db, array $def, array $pesanan, array $admin, ?int $laporanId): void
    {
        if ($laporanId === null) {
            throw new GagalException('Perubahan status oleh Admin wajib dilakukan dari sebuah laporan.', 403);
        }
        $s = $db->prepare('SELECT * FROM laporan WHERE id = ? FOR UPDATE');
        $s->execute([$laporanId]);
        $laporan = $s->fetch();
        if ($laporan === false) {
            throw new GagalException('Laporan tidak ditemukan.', 404);
        }
        $merujuk = (int) $laporan['pesanan_id'] === (int) $pesanan['id'];
        if (!$merujuk && !($def['laporan'] === null && self::terlaporDitangguhkan($db, $laporan, $pesanan))) {
            throw new GagalException('Laporan ini tidak merujuk pesanan tersebut.', 403);
        }
        if ($laporan['status'] !== 'sedang_ditinjau') {
            throw new GagalException('Ubah status laporan #' . $laporanId . ' menjadi Sedang Ditinjau sebelum mengubah status pesanan.', 409);
        }
        if ($def['laporan'] !== null && !in_array($laporan['kategori'], $def['laporan'], true)) {
            throw new GagalException('Perubahan status ini hanya boleh dari laporan kategori "'
                . label('kategori_laporan', $def['laporan'][0]) . '".', 403);
        }
        $pihakPesanan = [(int) $pesanan['buyer_id'], (int) $pesanan['seller_id']];
        if (LaporanModel::adaKonflikUntuk($admin, $laporan) || in_array((int) ($admin['akun_pribadi_id'] ?? 0), $pihakPesanan, true)) {
            throw new GagalException('Kasus ini melibatkan akun pribadi Anda. Penanganannya harus oleh Admin lain.', 403);
        }
    }

    /** Terlapor laporan adalah pihak pesanan dan akunnya sedang ditangguhkan. */
    private static function terlaporDitangguhkan(PDO $db, array $laporan, array $pesanan): bool
    {
        $terlapor = (int) $laporan['terlapor_id'];
        if ($terlapor === 0 || !in_array($terlapor, [(int) $pesanan['buyer_id'], (int) $pesanan['seller_id']], true)) {
            return false;
        }
        $s = $db->prepare("SELECT status FROM akun WHERE id = ?");
        $s->execute([$terlapor]);
        return $s->fetchColumn() === 'ditangguhkan';
    }

    private static function catatRiwayat(
        PDO $db, int $pesananId, int $nomor, ?string $dari, string $ke, string $peran, ?int $idPelaku, ?string $alasan, ?int $laporanId
    ): void {
        $maks = (int) config('batas.keterangan_alasan.maks');
        $db->prepare(
            'INSERT INTO riwayat_status_pesanan (pesanan_id, transisi_no, status_sebelum, status_sesudah, pelaku_peran, pelaku_id, alasan, laporan_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $pesananId, $nomor, $dari, $ke, $peran, $peran === 'sistem' ? null : $idPelaku,
            $alasan === null ? null : mb_substr($alasan, 0, $maks), $laporanId,
        ]);
    }

    public static function pengajuanMenunggu(PDO $db, int $pesananId): ?array
    {
        $s = $db->prepare(
            'SELECT pp.* FROM pengajuan_pembatalan pp
              WHERE pp.pesanan_id = ? AND NOT EXISTS (SELECT 1 FROM pengajuan_pembatalan_jawaban j WHERE j.pengajuan_id = pp.id)
              ORDER BY pp.id DESC LIMIT 1'
        );
        $s->execute([$pesananId]);
        $p = $s->fetch();
        return $p === false ? null : $p;
    }

    private static function laporanVerifikasiAktif(PDO $db, int $pesananId): ?int
    {
        $s = $db->prepare(
            "SELECT id FROM laporan WHERE pesanan_id = ? AND kategori = 'penerimaan_belum_dikonfirmasi'
               AND status NOT IN ('tuntas','ditutup') ORDER BY id DESC LIMIT 1"
        );
        $s->execute([$pesananId]);
        $id = $s->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /* ===================== Aturan tampilan ===================== */

    /** Kapan Seller boleh mengajukan verifikasi penerimaan (SKS 6.5, BRL-17). */
    public static function waktuBolehVerifikasi(array $pesanan, string $metode): ?int
    {
        if ($pesanan['status'] !== 'dikirim' || empty($pesanan['dikirim_at'])) {
            return null;
        }
        $jam = $metode === 'serah_terima_langsung'
            ? (int) config('waktu.verifikasi_serah_terima_jam')
            : (int) config('waktu.verifikasi_pengiriman_jam');
        return strtotime($pesanan['dikirim_at']) + $jam * 3600;
    }

    /** Apakah pesanan ini menunggu tindakan dari akun tertentu (FR-PSN-18). */
    public static function perluTanggapan(array $pesanan, int $idAkun, ?array $pengajuan): bool
    {
        $status = $pesanan['status'];
        if ($status === 'menunggu_persetujuan_pembatalan') {
            return $pengajuan !== null && (int) $pengajuan['diminta_id'] === $idAkun;
        }
        if ((int) $pesanan['seller_id'] === $idAkun) {
            return in_array($status, ['menunggu_konfirmasi', 'diterima', 'diproses'], true);
        }
        if ((int) $pesanan['buyer_id'] === $idAkun) {
            return in_array($status, ['dikirim', 'menunggu_verifikasi_admin'], true);
        }
        return false;
    }

    public static function jumlahPerluTanggapan(int $idAkun, string $peran): int
    {
        $kolom = $peran === 'seller' ? 'seller_id' : 'buyer_id';
        $statusSendiri = $peran === 'seller'
            ? "'menunggu_konfirmasi','diterima','diproses'"
            : "'dikirim','menunggu_verifikasi_admin'";
        return (int) Database::nilai(
            "SELECT COUNT(*) FROM pesanan p
              WHERE p.$kolom = ? AND (
                    p.status IN ($statusSendiri)
                 OR (p.status = 'menunggu_persetujuan_pembatalan' AND EXISTS (
                        SELECT 1 FROM pengajuan_pembatalan pp
                         WHERE pp.pesanan_id = p.id AND pp.diminta_id = ?
                           AND NOT EXISTS (SELECT 1 FROM pengajuan_pembatalan_jawaban j WHERE j.pengajuan_id = pp.id)))
              )",
            [$idAkun, $idAkun]
        );
    }

    /* ===================== Daftar dan detail ===================== */

    /**
     * Daftar pesanan untuk menu Pesanan Saya / Riwayat Pesanan / Pesanan Masuk / Riwayat Penjualan (SKS 11.2).
     *
     * @param string $peran 'buyer' | 'seller'
     * @param bool   $aktif true = pesanan aktif, false = status akhir
     */
    public static function daftarUntuk(int $idAkun, string $peran, bool $aktif): array
    {
        $kolom = $peran === 'seller' ? 'p.seller_id' : 'p.buyer_id';
        $status = $aktif ? daftar('status_pesanan_aktif') : daftar('status_pesanan_akhir');
        $tanda = implode(',', array_fill(0, count($status), '?'));
        $baris = Database::semua(
            "SELECT p.id, p.status, p.buyer_id, p.seller_id, p.dibuat_at, p.diubah_at,
                    s.produk_nama, s.harga, s.buyer_nama, s.seller_nama, s.tipe_nama, s.kondisi,
                    s.ukuran_label, s.tanpa_label, s.ukuran_eu, s.metode_penyerahan,
                    (SELECT f.id FROM pesanan_snapshot_foto f WHERE f.pesanan_id = p.id ORDER BY f.urutan, f.id LIMIT 1) AS foto_id
               FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id
              WHERE $kolom = ? AND p.status IN ($tanda)
              ORDER BY p.diubah_at DESC, p.id DESC",
            array_merge([$idAkun], $status)
        );
        $db = Database::pdo();
        foreach ($baris as &$b) {
            $pengajuan = $b['status'] === 'menunggu_persetujuan_pembatalan' ? self::pengajuanMenunggu($db, (int) $b['id']) : null;
            $b['perlu_tanggapan'] = self::perluTanggapan($b, $idAkun, $pengajuan);
            $b['posisi_tahap'] = self::posisiTahap($b['status'], $pengajuan);
        }
        return $baris;
    }

    /** Kelompok tab untuk sebuah status. */
    public static function kelompokStatus(string $status): ?string
    {
        foreach (self::KELOMPOK as $kunci => $k) {
            if (in_array($status, $k['status'], true)) {
                return $kunci;
            }
        }
        return null;
    }

    /** Indeks tahap untuk status aktif; null untuk status akhir selain Selesai. */
    private static function posisiTahap(string $status, ?array $pengajuan): ?int
    {
        if ($status === 'menunggu_persetujuan_pembatalan') {
            return self::POSISI_TAHAP[$pengajuan['status_sebelum'] ?? 'diterima'];
        }
        return self::POSISI_TAHAP[$status] ?? null;
    }

    /**
     * Peta pesanan untuk Detail Pesanan: setiap tahap berisi keadaan (selesai, sekarang, nanti, gagal)
     * dan waktu dari riwayat status. Pesanan yang berakhir di luar jalur normal ditutup dengan tahap gagal.
     *
     * @param array $p Hasil detailUntuk() (butuh status, riwayat, pengajuan).
     */
    public static function peta(array $p): array
    {
        $waktu = [];
        $tertinggi = 0;
        foreach (array_reverse($p['riwayat']) as $r) {           // riwayat urut terbaru dulu
            if (isset(self::POSISI_TAHAP[$r['status_sesudah']]) && isset(self::TAHAP[$r['status_sesudah']])) {
                $waktu[$r['status_sesudah']] = $r['dibuat_at'];
                $tertinggi = max($tertinggi, self::POSISI_TAHAP[$r['status_sesudah']]);
            }
        }

        $gagal = in_array($p['status'], ['ditolak', 'dibatalkan', 'tidak_dapat_diverifikasi'], true);
        $sekarang = $gagal ? $tertinggi : self::posisiTahap($p['status'], $p['pengajuan']);
        $tahap = [];
        $i = 0;
        foreach (self::TAHAP as $status => $t) {
            if ($gagal && $i > $sekarang) {
                break;
            }
            $keadaan = match (true) {
                $p['status'] === 'selesai', $i < $sekarang, $gagal => 'selesai',
                $i === $sekarang => 'sekarang',
                default => 'nanti',
            };
            $tahap[] = ['status' => $status, 'keadaan' => $keadaan, 'waktu' => $waktu[$status] ?? null] + $t;
            $i++;
        }
        if ($gagal) {
            $akhir = $p['riwayat'][0] ?? null;
            $tahap[] = [
                'status' => $p['status'], 'keadaan' => 'gagal', 'waktu' => $akhir['dibuat_at'] ?? null,
                'judul' => label('status_pesanan', $p['status']), 'ket' => $akhir['alasan'] ?? 'Pesanan berakhir.',
            ];
        }

        // Catatan pada tahap yang sedang berjalan untuk status sampingan.
        $catatan = match ($p['status']) {
            'menunggu_persetujuan_pembatalan' => 'Menunggu persetujuan pembatalan',
            'menunggu_verifikasi_admin' => 'Menunggu verifikasi Admin',
            default => null,
        };
        return ['tahap' => $tahap, 'catatan' => $catatan, 'gagal' => $gagal];
    }

    /**
     * Detail pesanan untuk Buyer, Seller, atau Admin. Nomor telepon hanya diisi pada status yang
     * diizinkan (BRL-18); untuk Admin hanya bila ada laporan aktif yang merujuk pesanan ini.
     */
    public static function detailUntuk(int $id, array $akun): ?array
    {
        $p = Database::satu(
            'SELECT p.*, s.* FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id WHERE p.id = ?',
            [$id]
        );
        if ($p === null) {
            return null;
        }
        $idAkun = (int) $akun['id'];
        $adalahAdmin = $akun['peran'] === 'admin';
        $p['peran_saya'] = match (true) {
            $adalahAdmin => 'admin',
            $idAkun === (int) $p['buyer_id'] => 'buyer',
            $idAkun === (int) $p['seller_id'] => 'seller',
            default => null,
        };
        if ($p['peran_saya'] === null) {
            return null;
        }

        $kontakTerbuka = in_array($p['status'], daftar('status_kontak_terbuka'), true);
        if ($adalahAdmin) {
            $kontakTerbuka = (int) Database::nilai(
                "SELECT COUNT(*) FROM laporan WHERE pesanan_id = ? AND status NOT IN ('tuntas','ditutup')",
                [$id]
            ) > 0;
        }
        if (!$kontakTerbuka) {
            $p['buyer_telepon'] = null;
            $p['seller_telepon'] = null;
        } elseif (!$adalahAdmin) {
            // Pihak hanya perlu melihat nomor lawannya.
            if ($p['peran_saya'] === 'buyer') {
                $p['buyer_telepon'] = null;
            } else {
                $p['seller_telepon'] = null;
            }
        }

        $p['ukuran'] = Database::semua('SELECT nama_kolom, nilai FROM pesanan_snapshot_ukuran WHERE pesanan_id = ? ORDER BY urutan, id', [$id]);
        $p['foto'] = Database::semua('SELECT id FROM pesanan_snapshot_foto WHERE pesanan_id = ? ORDER BY urutan, id', [$id]);
        $p['riwayat'] = Database::semua(
            'SELECT r.*, a.nama AS pelaku_nama FROM riwayat_status_pesanan r LEFT JOIN akun a ON a.id = r.pelaku_id
              WHERE r.pesanan_id = ? ORDER BY r.id DESC',
            [$id]
        );
        $p['pengajuan'] = self::pengajuanMenunggu(Database::pdo(), $id);
        $p['perlu_tanggapan'] = !$adalahAdmin && self::perluTanggapan($p, $idAkun, $p['pengajuan']);
        $p['boleh_verifikasi_pada'] = self::waktuBolehVerifikasi($p, $p['metode_penyerahan']);
        return $p;
    }

    /** Foto snapshot: hanya Buyer, Seller pesanan itu, atau Admin (asumsi Tahap 0, B05). */
    public static function fotoSnapshot(int $idFoto, array $akun): ?string
    {
        $f = Database::satu(
            'SELECT f.path, p.buyer_id, p.seller_id FROM pesanan_snapshot_foto f JOIN pesanan p ON p.id = f.pesanan_id WHERE f.id = ?',
            [$idFoto]
        );
        if ($f === null) {
            return null;
        }
        $boleh = $akun['peran'] === 'admin' || in_array((int) $akun['id'], [(int) $f['buyer_id'], (int) $f['seller_id']], true);
        if (!$boleh) {
            return null;
        }
        $path = realpath(config('path.storage_snapshot') . '/' . $f['path']);
        $akar = realpath(config('path.storage_snapshot'));
        return ($path !== false && $akar !== false && str_starts_with($path, $akar . DIRECTORY_SEPARATOR)) ? $path : null;
    }

    /* ===================== Admin ===================== */

    public static function daftarAdmin(?string $status, int $halaman, int $perHalaman): array
    {
        $where = '1 = 1';
        $param = [];
        if ($status !== null && array_key_exists($status, daftar('status_pesanan'))) {
            $where = 'p.status = ?';
            $param[] = $status;
        }
        $total = (int) Database::nilai("SELECT COUNT(*) FROM pesanan p WHERE $where", $param);
        $batas = max(1, $perHalaman);
        $lewati = max(0, ($halaman - 1) * $batas);
        $baris = Database::semua(
            "SELECT p.id, p.status, p.dibuat_at, p.diubah_at, s.produk_nama, s.harga, s.buyer_nama, s.seller_nama
               FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id
              WHERE $where ORDER BY p.diubah_at DESC, p.id DESC LIMIT $batas OFFSET $lewati",
            $param
        );
        return ['baris' => $baris, 'total' => $total];
    }

    /** Pesanan aktif milik sebuah akun, sebagai Buyer atau Seller (untuk peninjauan penangguhan). */
    public static function aktifMilikAkun(int $idAkun): array
    {
        $aktif = daftar('status_pesanan_aktif');
        $tanda = implode(',', array_fill(0, count($aktif), '?'));
        return Database::semua(
            "SELECT p.id, p.status, p.buyer_id, p.seller_id, s.produk_nama, s.buyer_nama, s.seller_nama
               FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id
              WHERE (p.buyer_id = ? OR p.seller_id = ?) AND p.status IN ($tanda) ORDER BY p.id",
            array_merge([$idAkun, $idAkun], $aktif)
        );
    }
}
