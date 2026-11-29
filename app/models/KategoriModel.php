<?php
/**
 * Struktur Kategori → Jenis → Tipe dan aturan ukuran per Tipe (SKS 4.1, 5.6).
 * Data ini hanya ditambah developer; Admin hanya mengubah aktif dan urutan.
 */

declare(strict_types=1);

final class KategoriModel
{
    public const TINGKAT = ['kategori', 'jenis', 'tipe'];

    /**
     * Struktur bertingkat. $hanyaAktif = true untuk form Seller dan filter Jelajahi:
     * sebuah Tipe hanya muncul jika Tipe, Jenis, dan Kategorinya aktif.
     *
     * @return list<array{id:int,nama:string,aktif:int,jenis:list<array>}>
     */
    public static function struktur(bool $hanyaAktif): array
    {
        $baris = Database::semua(
            'SELECT k.id AS k_id, k.nama AS k_nama, k.aktif AS k_aktif, k.urutan AS k_urutan,
                    j.id AS j_id, j.nama AS j_nama, j.aktif AS j_aktif, j.urutan AS j_urutan,
                    t.id AS t_id, t.nama AS t_nama, t.aktif AS t_aktif, t.urutan AS t_urutan, t.jenis_label
               FROM kategori k
               JOIN jenis j ON j.kategori_id = k.id
               JOIN tipe t  ON t.jenis_id = j.id
              ORDER BY k.urutan, k.id, j.urutan, j.id, t.urutan, t.id'
        );
        $kolom = self::semuaKolomPerTipe();

        $hasil = [];
        foreach ($baris as $b) {
            if ($hanyaAktif && (!$b['k_aktif'] || !$b['j_aktif'] || !$b['t_aktif'])) {
                continue;
            }
            $k = (int) $b['k_id'];
            $j = (int) $b['j_id'];
            $hasil[$k] ??= ['id' => $k, 'nama' => $b['k_nama'], 'aktif' => (int) $b['k_aktif'], 'urutan' => (int) $b['k_urutan'], 'jenis' => []];
            $hasil[$k]['jenis'][$j] ??= ['id' => $j, 'nama' => $b['j_nama'], 'aktif' => (int) $b['j_aktif'], 'urutan' => (int) $b['j_urutan'], 'tipe' => []];
            $hasil[$k]['jenis'][$j]['tipe'][] = [
                'id' => (int) $b['t_id'], 'nama' => $b['t_nama'], 'aktif' => (int) $b['t_aktif'], 'urutan' => (int) $b['t_urutan'],
                'jenis_label' => $b['jenis_label'], 'kolom' => $kolom[(int) $b['t_id']] ?? [],
            ];
        }
        foreach ($hasil as &$k) {
            $k['jenis'] = array_values($k['jenis']);
        }
        return array_values($hasil);
    }

    /** @return array<int, list<array{id:int,kode:string,nama:string}>> */
    private static function semuaKolomPerTipe(): array
    {
        $hasil = [];
        foreach (Database::semua(
            'SELECT tku.tipe_id, ku.id, ku.kode, ku.nama
               FROM tipe_kolom_ukuran tku JOIN kolom_ukuran ku ON ku.id = tku.kolom_ukuran_id
              ORDER BY tku.tipe_id, tku.urutan'
        ) as $b) {
            $hasil[(int) $b['tipe_id']][] = ['id' => (int) $b['id'], 'kode' => $b['kode'], 'nama' => $b['nama']];
        }
        return $hasil;
    }

    /** Satu Tipe lengkap dengan nama jenis, kategori, status aktif berjenjang, dan kolom ukurannya. */
    public static function tipe(int $id): ?array
    {
        $t = Database::satu(
            'SELECT t.id, t.nama, t.jenis_label, t.aktif AS tipe_aktif, j.id AS jenis_id, j.nama AS jenis_nama, j.aktif AS jenis_aktif,
                    k.id AS kategori_id, k.nama AS kategori_nama, k.aktif AS kategori_aktif
               FROM tipe t JOIN jenis j ON j.id = t.jenis_id JOIN kategori k ON k.id = j.kategori_id
              WHERE t.id = ?',
            [$id]
        );
        if ($t === null) {
            return null;
        }
        $t['aktif_penuh'] = $t['tipe_aktif'] && $t['jenis_aktif'] && $t['kategori_aktif'];
        $t['kolom'] = self::kolomTipe($id);
        return $t;
    }

    /** @return list<array{id:int,kode:string,nama:string}> */
    public static function kolomTipe(int $tipeId): array
    {
        return array_map(
            static fn (array $b) => ['id' => (int) $b['id'], 'kode' => $b['kode'], 'nama' => $b['nama']],
            Database::semua(
                'SELECT ku.id, ku.kode, ku.nama FROM tipe_kolom_ukuran tku JOIN kolom_ukuran ku ON ku.id = tku.kolom_ukuran_id
                  WHERE tku.tipe_id = ? ORDER BY tku.urutan',
                [$tipeId]
            )
        );
    }

    /** Jumlah produk Tersedia per Tipe, untuk peringatan saat Admin menonaktifkan (FR-ADM-06). */
    public static function jumlahProdukTersediaPerTipe(): array
    {
        $hasil = [];
        foreach (Database::semua("SELECT tipe_id, COUNT(*) AS n FROM produk WHERE siklus = 'tersedia' GROUP BY tipe_id") as $b) {
            $hasil[(int) $b['tipe_id']] = (int) $b['n'];
        }
        return $hasil;
    }

    /** Mengubah status aktif satu tingkat. Mengembalikan nilai sebelumnya. */
    public static function aturAktif(string $tingkat, int $id, bool $aktif): ?array
    {
        if (!in_array($tingkat, self::TINGKAT, true)) {
            throw new GagalException('Tingkat kategori tidak dikenal.', 400);
        }
        $lama = Database::satu("SELECT id, nama, aktif, urutan FROM $tingkat WHERE id = ?", [$id]);
        if ($lama === null) {
            return null;
        }
        Database::jalankan("UPDATE $tingkat SET aktif = ? WHERE id = ?", [$aktif ? 1 : 0, $id]);
        return $lama;
    }

    public static function aturUrutan(string $tingkat, int $id, int $urutan): ?array
    {
        if (!in_array($tingkat, self::TINGKAT, true)) {
            throw new GagalException('Tingkat kategori tidak dikenal.', 400);
        }
        $lama = Database::satu("SELECT id, nama, aktif, urutan FROM $tingkat WHERE id = ?", [$id]);
        if ($lama === null) {
            return null;
        }
        Database::jalankan("UPDATE $tingkat SET urutan = ? WHERE id = ?", [$urutan, $id]);
        return $lama;
    }
}
