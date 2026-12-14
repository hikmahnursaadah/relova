<?php
/**
 * Produk: katalog, detail, kelola produk Seller, dan visibilitas (SKS 4, 5).
 */

declare(strict_types=1);

final class ProdukModel
{
    public const URUTAN = ['terbaru', 'termurah', 'termahal'];

    /* ===================== Katalog ===================== */

    /**
     * Produk yang tampil di katalog: hanya Tersedia + Publik (SKS 5.5, BRL-08).
     *
     * @param array{q?:string,kategori?:int,jenis?:int,tipe?:int,kondisi?:list<string>,harga_min?:int,harga_maks?:int,
     *              label?:list<string>,ukuran?:array<int,array{min?:float,maks?:float}>,urut?:string} $f
     * @return array{baris:list<array>,total:int}
     */
    public static function katalog(array $f, int $halaman, int $perHalaman): array
    {
        [$where, $param] = self::syaratKatalog($f);

        $total = (int) Database::nilai(
            "SELECT COUNT(*) FROM produk p JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id WHERE $where",
            $param
        );

        $urut = match ($f['urut'] ?? 'terbaru') {
            'termurah' => 'p.harga ASC, p.id DESC',
            'termahal' => 'p.harga DESC, p.id DESC',
            default    => 'p.dibuat_at DESC, p.id DESC',
        };
        $batas  = max(1, $perHalaman);
        $lewati = max(0, ($halaman - 1) * $batas);

        $baris = Database::semua(
            "SELECT p.id, p.nama, p.harga, p.kondisi, p.ukuran_label, p.tanpa_label, p.ukuran_eu, p.dibuat_at,
                    t.nama AS tipe_nama, t.jenis_label,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id ORDER BY pf.urutan, pf.id LIMIT 1) AS sampul
               FROM produk p JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id
              WHERE $where
              ORDER BY $urut
              LIMIT $batas OFFSET $lewati",
            $param
        );
        return ['baris' => $baris, 'total' => $total];
    }

    /** @return array{0:string,1:list<mixed>} */
    private static function syaratKatalog(array $f): array
    {
        $where = ["p.siklus = 'tersedia'", "p.visibilitas = 'publik'"];
        $param = [];

        if (!empty($f['q'])) {
            $where[] = "p.nama LIKE ? ESCAPE '\\\\'";
            $param[] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        foreach (['tipe' => 'p.tipe_id', 'jenis' => 't.jenis_id', 'kategori' => 'j.kategori_id'] as $kunci => $kolom) {
            if (!empty($f[$kunci])) {
                $where[] = "$kolom = ?";
                $param[] = (int) $f[$kunci];
            }
        }
        if (!empty($f['kondisi'])) {
            $where[] = 'p.kondisi IN (' . implode(',', array_fill(0, count($f['kondisi']), '?')) . ')';
            array_push($param, ...$f['kondisi']);
        }
        if (isset($f['harga_min'])) {
            $where[] = 'p.harga >= ?';
            $param[] = (int) $f['harga_min'];
        }
        if (isset($f['harga_maks'])) {
            $where[] = 'p.harga <= ?';
            $param[] = (int) $f['harga_maks'];
        }

        // Ukuran label: "L:M" = label teks, "E:38.5" = ukuran EU, "T:1" = tanpa label.
        if (!empty($f['label'])) {
            $atau = [];
            $teks = [];
            $eu = [];
            foreach ($f['label'] as $nilai) {
                if (str_starts_with($nilai, 'L:')) {
                    $teks[] = mb_strtoupper(substr($nilai, 2));
                } elseif (str_starts_with($nilai, 'E:') && is_numeric(substr($nilai, 2))) {
                    $eu[] = (float) substr($nilai, 2);
                } elseif ($nilai === 'T:1') {
                    $atau[] = 'p.tanpa_label = 1';
                }
            }
            if ($teks) {
                $atau[] = 'UPPER(p.ukuran_label) IN (' . implode(',', array_fill(0, count($teks), '?')) . ')';
                array_push($param, ...$teks);
            }
            if ($eu) {
                $atau[] = 'p.ukuran_eu IN (' . implode(',', array_fill(0, count($eu), '?')) . ')';
                array_push($param, ...$eu);
            }
            if ($atau) {
                $where[] = '(' . implode(' OR ', $atau) . ')';
            }
        }

        // Rentang pengukuran aktual per kolom (hanya bila Tipe dipilih, SKS 15.6).
        if (!empty($f['tipe']) && !empty($f['ukuran'])) {
            $kolomTipe = array_column(KategoriModel::kolomTipe((int) $f['tipe']), 'id');
            foreach ($f['ukuran'] as $idKolom => $rentang) {
                if (!in_array((int) $idKolom, $kolomTipe, true)) {
                    continue;
                }
                $syarat = ['pu.produk_id = p.id', 'pu.kolom_ukuran_id = ?'];
                $paramKolom = [(int) $idKolom];
                if (isset($rentang['min'])) {
                    $syarat[] = 'pu.nilai >= ?';
                    $paramKolom[] = $rentang['min'];
                }
                if (isset($rentang['maks'])) {
                    $syarat[] = 'pu.nilai <= ?';
                    $paramKolom[] = $rentang['maks'];
                }
                if (count($paramKolom) > 1) {
                    $where[] = 'EXISTS (SELECT 1 FROM produk_ukuran pu WHERE ' . implode(' AND ', $syarat) . ')';
                    array_push($param, ...$paramKolom);
                }
            }
        }

        return [implode(' AND ', $where), $param];
    }

    /**
     * Pilihan centang ukuran label yang benar-benar ada di katalog (asumsi Tahap 0, B02).
     *
     * @return list<array{nilai:string,label:string}>
     */
    public static function opsiLabel(array $f): array
    {
        $cakupan = array_intersect_key($f, array_flip(['kategori', 'jenis', 'tipe']));
        [$where, $param] = self::syaratKatalog($cakupan);
        $opsi = [];
        foreach (Database::semua(
            "SELECT DISTINCT UPPER(p.ukuran_label) AS l FROM produk p JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id
              WHERE $where AND p.ukuran_label IS NOT NULL ORDER BY l",
            $param
        ) as $b) {
            $opsi[] = ['nilai' => 'L:' . $b['l'], 'label' => $b['l']];
        }
        foreach (Database::semua(
            "SELECT DISTINCT p.ukuran_eu AS e FROM produk p JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id
              WHERE $where AND p.ukuran_eu IS NOT NULL ORDER BY e",
            $param
        ) as $b) {
            $opsi[] = ['nilai' => 'E:' . (float) $b['e'], 'label' => 'EU ' . angkaUkuran($b['e'])];
        }
        if ((int) Database::nilai(
            "SELECT COUNT(*) FROM produk p JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id WHERE $where AND p.tanpa_label = 1",
            $param
        ) > 0) {
            $opsi[] = ['nilai' => 'T:1', 'label' => 'Tanpa label'];
        }
        return $opsi;
    }

    /* ===================== Detail ===================== */

    public static function detail(int $id): ?array
    {
        $p = Database::satu(
            'SELECT p.*, t.nama AS tipe_nama, t.jenis_label, t.aktif AS tipe_aktif, j.nama AS jenis_nama, j.id AS jenis_id,
                    k.nama AS kategori_nama, k.id AS kategori_id, a.nama AS seller_nama
               FROM produk p
               JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id JOIN kategori k ON k.id = j.kategori_id
               JOIN akun a ON a.id = p.seller_id
              WHERE p.id = ?',
            [$id]
        );
        if ($p === null) {
            return null;
        }
        $p['foto'] = Database::semua('SELECT id, path FROM produk_foto WHERE produk_id = ? ORDER BY urutan, id', [$id]);
        $p['ukuran'] = Database::semua(
            'SELECT ku.id, ku.kode, ku.nama, pu.nilai
               FROM tipe_kolom_ukuran tku
               JOIN kolom_ukuran ku ON ku.id = tku.kolom_ukuran_id
               LEFT JOIN produk_ukuran pu ON pu.kolom_ukuran_id = ku.id AND pu.produk_id = ?
              WHERE tku.tipe_id = ? ORDER BY tku.urutan',
            [$id, $p['tipe_id']]
        );
        return $p;
    }

    /** Siapa yang boleh membuka halaman produk (SKS 5.5). */
    public static function bolehDilihat(array $p, ?array $akun): bool
    {
        if ($p['siklus'] === 'tersedia' && $p['visibilitas'] === 'publik') {
            return true;
        }
        if ($akun === null) {
            return false;
        }
        if ($akun['peran'] === 'admin') {
            return true;
        }
        return (int) $p['seller_id'] === (int) $akun['id'] && $p['siklus'] !== 'dihapus';
    }

    public static function terbaru(int $jumlah): array
    {
        return self::katalog(['urut' => 'terbaru'], 1, $jumlah)['baris'];
    }

    /** Angka nyata untuk hero Beranda: barang yang tampil di katalog dan jumlah penjualnya. */
    public static function statistikKatalog(): array
    {
        [$where, $param] = self::syaratKatalog([]);
        $baris = Database::satu(
            'SELECT COUNT(*) AS barang, COUNT(DISTINCT p.seller_id) AS penjual
               FROM produk p JOIN tipe t ON t.id = p.tipe_id JOIN jenis j ON j.id = t.jenis_id
              WHERE ' . $where,
            $param
        );
        return ['barang' => (int) ($baris['barang'] ?? 0), 'penjual' => (int) ($baris['penjual'] ?? 0)];
    }

    /* ===================== Produk Saya (Seller) ===================== */

    public static function milikSeller(int $sellerId): array
    {
        return Database::semua(
            "SELECT p.id, p.nama, p.harga, p.siklus, p.visibilitas, p.sumber_sembunyi, p.kondisi, p.dibuat_at, t.nama AS tipe_nama,
                    (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id ORDER BY pf.urutan, pf.id LIMIT 1) AS sampul
               FROM produk p JOIN tipe t ON t.id = p.tipe_id
              WHERE p.seller_id = ? AND p.siklus <> 'dihapus'
              ORDER BY FIELD(p.siklus, 'menunggu_konfirmasi', 'dipesan', 'tersedia', 'terjual'), p.dibuat_at DESC",
            [$sellerId]
        );
    }

    /** Angka Dasbor Penjual (FR-NAV-03). */
    public static function ringkasanSeller(int $sellerId): array
    {
        $siklus = array_fill_keys(array_keys(daftar('siklus_produk')), 0);
        foreach (Database::semua('SELECT siklus, COUNT(*) AS n FROM produk WHERE seller_id = ? GROUP BY siklus', [$sellerId]) as $b) {
            $siklus[$b['siklus']] = (int) $b['n'];
        }
        $aktif = daftar('status_pesanan_aktif');
        $status = array_fill_keys($aktif, 0);
        $tanda = implode(',', array_fill(0, count($aktif), '?'));
        foreach (Database::semua(
            "SELECT status, COUNT(*) AS n FROM pesanan WHERE seller_id = ? AND status IN ($tanda) GROUP BY status",
            array_merge([$sellerId], $aktif)
        ) as $b) {
            $status[$b['status']] = (int) $b['n'];
        }
        // Ringkasan penjualan (fitur tambahan): pendapatan dari pesanan Selesai dan jumlahnya.
        $pendapatan = (int) Database::nilai(
            "SELECT COALESCE(SUM(s.harga), 0) FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id
              WHERE p.seller_id = ? AND p.status = 'selesai'",
            [$sellerId]
        );
        $selesai = (int) Database::nilai(
            "SELECT COUNT(*) FROM pesanan WHERE seller_id = ? AND status = 'selesai'",
            [$sellerId]
        );
        return [
            'siklus' => $siklus,
            'pesanan' => $status,
            'pendapatan' => $pendapatan,
            'pesanan_selesai' => $selesai,
        ];
    }

    /**
     * Membuat produk baru. Foto sudah lolos Upload::periksa().
     *
     * @param array<int,float> $ukuran id kolom => nilai cm
     */
    public static function buat(int $sellerId, array $data, array $ukuran, array $foto): int
    {
        $folder = config('path.upload_produk');
        $tersimpan = [];
        try {
            foreach ($foto as $f) {
                $tersimpan[] = Upload::simpan($f, $folder);
            }
            return Database::transaksi(static function (PDO $db) use ($sellerId, $data, $ukuran, $tersimpan): int {
                $db->prepare(
                    'INSERT INTO produk (seller_id, tipe_id, nama, harga, kondisi, deskripsi, ukuran_label, tanpa_label, ukuran_eu)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $sellerId, $data['tipe_id'], $data['nama'], $data['harga'], $data['kondisi'], $data['deskripsi'],
                    $data['ukuran_label'], $data['tanpa_label'], $data['ukuran_eu'],
                ]);
                $id = (int) $db->lastInsertId();
                self::simpanUkuran($db, $id, $ukuran);
                self::tambahFoto($db, $id, $tersimpan, 0);
                return $id;
            });
        } catch (Throwable $e) {
            foreach ($tersimpan as $nama) {
                @unlink($folder . '/' . $nama);
            }
            throw $e;
        }
    }

    /**
     * Mengubah produk milik Seller. Hanya boleh saat siklus Tersedia (SKS 4.4).
     *
     * @param list<int> $hapusFoto id foto lama yang dihapus
     */
    public static function ubah(int $id, int $sellerId, array $data, array $ukuran, array $fotoBaru, array $hapusFoto): void
    {
        $folder = config('path.upload_produk');
        $tersimpan = [];
        $fileDihapus = [];
        try {
            foreach ($fotoBaru as $f) {
                $tersimpan[] = Upload::simpan($f, $folder);
            }
            Database::transaksi(static function (PDO $db) use ($id, $sellerId, $data, $ukuran, $tersimpan, $hapusFoto, &$fileDihapus): void {
                $p = self::kunci($db, $id);
                if ($p === null || (int) $p['seller_id'] !== $sellerId || $p['siklus'] === 'dihapus') {
                    throw new GagalException('Produk tidak ditemukan.', 404);
                }
                if ($p['siklus'] !== 'tersedia') {
                    throw new GagalException('Produk yang sedang dipesan atau sudah terjual tidak bisa diubah.', 409);
                }

                $fotoLama = $db->prepare('SELECT id, path FROM produk_foto WHERE produk_id = ?');
                $fotoLama->execute([$id]);
                $lama = $fotoLama->fetchAll();
                $idLama = array_map('intval', array_column($lama, 'id'));
                $hapusFoto = array_values(array_intersect($idLama, $hapusFoto));
                $sisa = count($idLama) - count($hapusFoto) + count($tersimpan);
                $b = config('batas.foto_produk');
                if ($sisa < $b['min'] || $sisa > $b['maks']) {
                    throw new GagalException('Periksa kembali foto produk.', 422, ['foto' => "Produk harus punya {$b['min']}–{$b['maks']} foto (setelah diubah: $sisa)."]);
                }

                $db->prepare(
                    'UPDATE produk SET tipe_id = ?, nama = ?, harga = ?, kondisi = ?, deskripsi = ?, ukuran_label = ?, tanpa_label = ?, ukuran_eu = ?
                      WHERE id = ?'
                )->execute([
                    $data['tipe_id'], $data['nama'], $data['harga'], $data['kondisi'], $data['deskripsi'],
                    $data['ukuran_label'], $data['tanpa_label'], $data['ukuran_eu'], $id,
                ]);
                $db->prepare('DELETE FROM produk_ukuran WHERE produk_id = ?')->execute([$id]);
                self::simpanUkuran($db, $id, $ukuran);

                foreach ($lama as $f) {
                    if (in_array((int) $f['id'], $hapusFoto, true)) {
                        $db->prepare('DELETE FROM produk_foto WHERE id = ?')->execute([$f['id']]);
                        $fileDihapus[] = $f['path'];
                    }
                }
                $urutan = $db->prepare('SELECT COALESCE(MAX(urutan), -1) FROM produk_foto WHERE produk_id = ?');
                $urutan->execute([$id]);
                self::tambahFoto($db, $id, $tersimpan, (int) $urutan->fetchColumn() + 1);
            });
        } catch (Throwable $e) {
            foreach ($tersimpan as $nama) {
                @unlink($folder . '/' . $nama);
            }
            throw $e;
        }
        // File lama dihapus setelah transaksi berhasil; snapshot pesanan punya salinannya sendiri.
        foreach ($fileDihapus as $nama) {
            @unlink($folder . '/' . basename($nama));
        }
    }

    /** Seller menyembunyikan produk sendiri: hanya Tersedia + Publik (SKS 4.4). */
    public static function sembunyikanOlehSeller(int $id, int $sellerId): void
    {
        Database::transaksi(static function (PDO $db) use ($id, $sellerId): void {
            $p = self::milikSellerTerkunci($db, $id, $sellerId);
            if ($p['siklus'] !== 'tersedia' || $p['visibilitas'] !== 'publik') {
                throw new GagalException('Hanya produk Tersedia yang sedang tampil yang bisa disembunyikan.', 409);
            }
            self::aturVisibilitas($db, $p, 'disembunyikan', 'seller', 'seller', $sellerId, null, null);
        });
    }

    /** Seller memublikasikan kembali: hanya yang ia sembunyikan sendiri (SKS 5.3, BRL-09). */
    public static function tampilkanOlehSeller(int $id, int $sellerId): void
    {
        Database::transaksi(static function (PDO $db) use ($id, $sellerId): void {
            $p = self::milikSellerTerkunci($db, $id, $sellerId);
            if ($p['visibilitas'] !== 'disembunyikan') {
                throw new GagalException('Produk ini sudah tampil.', 409);
            }
            if ($p['sumber_sembunyi'] !== 'seller') {
                throw new GagalException('Produk ini disembunyikan oleh Admin. Hanya Admin yang bisa menampilkannya kembali setelah pemeriksaan.', 403);
            }
            self::aturVisibilitas($db, $p, 'publik', null, 'seller', $sellerId, null, null);
        });
    }

    /** Seller menghapus produk: hanya saat Tersedia (SKS 4.4, K17). */
    public static function hapusOlehSeller(int $id, int $sellerId): void
    {
        Database::transaksi(static function (PDO $db) use ($id, $sellerId): void {
            $p = self::milikSellerTerkunci($db, $id, $sellerId);
            if ($p['siklus'] !== 'tersedia') {
                throw new GagalException('Produk yang sedang dipesan atau sudah terjual tidak bisa dihapus.', 409);
            }
            $db->prepare("UPDATE produk SET siklus = 'dihapus' WHERE id = ?")->execute([$id]);
        });
    }

    /* ===================== Bantuan bersama ===================== */

    /** Mengunci baris produk sampai transaksi selesai. */
    public static function kunci(PDO $db, int $id): ?array
    {
        $s = $db->prepare('SELECT * FROM produk WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        $p = $s->fetch();
        return $p === false ? null : $p;
    }

    private static function milikSellerTerkunci(PDO $db, int $id, int $sellerId): array
    {
        $p = self::kunci($db, $id);
        if ($p === null || (int) $p['seller_id'] !== $sellerId || $p['siklus'] === 'dihapus') {
            throw new GagalException('Produk tidak ditemukan.', 404);
        }
        return $p;
    }

    /**
     * Satu-satunya tempat visibilitas produk diubah. Setiap perubahan dicatat (SKS 5.3).
     * Sumber Admin tidak pernah ditimpa sumber Seller.
     */
    public static function aturVisibilitas(
        PDO $db, array $p, string $sesudah, ?string $sumber, string $pelakuPeran, ?int $pelakuId, ?string $alasan, ?int $laporanId
    ): void {
        $sumberBaru = $sesudah === 'publik' ? null : $sumber;
        if ($p['visibilitas'] === $sesudah && $p['sumber_sembunyi'] === $sumberBaru) {
            return;
        }
        $db->prepare('UPDATE produk SET visibilitas = ?, sumber_sembunyi = ? WHERE id = ?')->execute([$sesudah, $sumberBaru, $p['id']]);
        $db->prepare(
            'INSERT INTO riwayat_visibilitas (produk_id, visibilitas_sebelum, visibilitas_sesudah, sumber, pelaku_peran, pelaku_id, alasan, laporan_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$p['id'], $p['visibilitas'], $sesudah, $sumberBaru, $pelakuPeran, $pelakuId, $alasan, $laporanId]);
    }

    /** @param array<int,float> $ukuran */
    private static function simpanUkuran(PDO $db, int $produkId, array $ukuran): void
    {
        $s = $db->prepare('INSERT INTO produk_ukuran (produk_id, kolom_ukuran_id, nilai) VALUES (?, ?, ?)');
        foreach ($ukuran as $idKolom => $nilai) {
            $s->execute([$produkId, $idKolom, $nilai]);
        }
    }

    private static function tambahFoto(PDO $db, int $produkId, array $namaFile, int $mulaiUrutan): void
    {
        $s = $db->prepare('INSERT INTO produk_foto (produk_id, path, urutan) VALUES (?, ?, ?)');
        foreach (array_values($namaFile) as $i => $nama) {
            $s->execute([$produkId, $nama, $mulaiUrutan + $i]);
        }
    }

    /** URL publik sebuah foto produk. */
    public static function urlFoto(?string $nama): string
    {
        return $nama === null ? '' : url(config('url.upload_produk') . '/' . rawurlencode($nama));
    }

    /** Teks ukuran label singkat untuk kartu katalog, misalnya "M", "EU 38,5", "Tanpa label". */
    public static function teksLabel(array $p): string
    {
        if (!empty($p['ukuran_eu'])) {
            return 'EU ' . angkaUkuran($p['ukuran_eu']);
        }
        if (!empty($p['ukuran_label'])) {
            return mb_strtoupper($p['ukuran_label']);
        }
        if (!empty($p['tanpa_label'])) {
            return 'Tanpa label';
        }
        return '';
    }
}
