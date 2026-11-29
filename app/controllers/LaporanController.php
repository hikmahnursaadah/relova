<?php
/**
 * Modul Laporan untuk Pengguna (FR-LAP-01 s.d. FR-LAP-09, SKS 8).
 * Pemeriksaan oleh Admin ada di AdminController.
 */

declare(strict_types=1);

final class LaporanController
{
    public function daftar(): void
    {
        $akun = Auth::wajibPengguna();
        $tab = kueri('tab') === 'melibatkan' ? 'melibatkan' : 'saya';
        View::tampil('laporan/daftar', [
            'judul'      => 'Laporan',
            'menuAktif'  => 'laporan',
            'tab'        => $tab,
            'laporan'    => LaporanModel::daftarUntuk((int) $akun['id'], $tab),
            'perluLain'  => LaporanModel::daftarUntuk((int) $akun['id'], $tab === 'saya' ? 'melibatkan' : 'saya'),
        ]);
    }

    public function formBaru(): void
    {
        $akun = Auth::wajibPengguna();
        $pesananId = (int) (kueri('pesanan') ?? 0);
        $produkId = (int) (kueri('produk') ?? 0);
        $pesanan = $pesananId > 0 ? LaporanModel::pesananRujukan($pesananId) : null;
        $produk = $pesanan === null && $produkId > 0 ? LaporanModel::produkRujukan($produkId) : null;
        if (($pesananId > 0 && $pesanan === null) || ($pesananId === 0 && $produkId > 0 && $produk === null)) {
            throw new GagalException('Data yang ingin dilaporkan tidak ditemukan.', 404);
        }
        $pilihan = LaporanModel::pilihanKategori($akun, $pesanan, $produk);
        $kategori = kueri('kategori');
        View::tampil('laporan/form', [
            'judul'     => 'Buat laporan',
            'menuAktif' => 'laporan',
            'pesanan'   => $pesanan,
            'produk'    => $produk,
            'pilihan'   => $pilihan,
            'terpilih'  => is_string($kategori) && array_key_exists($kategori, $pilihan) && $pilihan[$kategori] === null ? $kategori : null,
        ]);
    }

    public function detail(int $id): void
    {
        $akun = Auth::wajibLogin();
        if ($akun['peran'] === 'admin') {
            alihkan('/admin/laporan/' . $id);
        }
        $l = LaporanModel::detailUntuk($id, $akun);
        if ($l === null) {
            throw new GagalException('Laporan tidak ditemukan.', 404);
        }
        View::tampil('laporan/detail', [
            'judul'     => 'Laporan #' . $l['id'],
            'menuAktif' => 'laporan',
            'l'         => $l,
        ]);
    }

    public function lampiran(int $id): void
    {
        $path = LaporanModel::fileLampiran($id, Auth::wajibLogin());
        if ($path === null) {
            throw new GagalException('Lampiran tidak ditemukan.', 404);
        }
        Upload::kirimFile($path);
    }

    /* ===================== API ===================== */

    public function apiBuat(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $b = config('batas');
        $v = new Validasi();
        $kategori = $v->pilihan('kategori', masukan('kategori'), 'kategori laporan', array_keys(daftar('kategori_laporan')));
        $deskripsi = $v->teks('deskripsi', masukan('deskripsi'), 'Deskripsi', $b['deskripsi_laporan']['min'], $b['deskripsi_laporan']['maks']);
        $foto = self::periksaFoto($v);
        $v->hentikanJikaGagal();

        $pesananId = (int) (masukan('pesanan_id') ?? 0);
        $produkId = (int) (masukan('produk_id') ?? 0);
        $id = LaporanModel::buat($akun, $kategori, $pesananId > 0 ? $pesananId : null, $produkId > 0 ? $produkId : null, $deskripsi, $foto);
        $pesan = $kategori === 'penerimaan_belum_dikonfirmasi'
            ? 'Laporan terkirim. Status pesanan menjadi Menunggu Verifikasi Admin.'
            : 'Laporan terkirim. Admin akan memeriksanya.';
        Response::sukses(['alihkan' => url('/laporan/' . $id)], $pesan, 201);
    }

    public function apiTanggapan(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $b = config('batas.tanggapan_laporan');
        $v = new Validasi();
        $isi = $v->teks('isi', masukan('isi'), 'Tanggapan', $b['min'], $b['maks']);
        $foto = self::periksaFoto($v);
        $v->hentikanJikaGagal();

        LaporanModel::tanggapi($akun, $id, $isi, $foto);
        Response::sukses(null, 'Tanggapan terkirim.');
    }

    /** Maksimal 5 foto per kiriman, dan persetujuan aturan lampiran wajib dicentang (SKS 8.6, FR-LAP-05). */
    public static function periksaFoto(Validasi $v): array
    {
        $foto = Upload::daftar('foto');
        if ($foto !== []) {
            $v->centang('setuju_lampiran', masukan('setuju_lampiran'), 'Centang pernyataan ini sebelum mengirim foto.');
        }
        $maks = (int) config('batas.foto_lampiran_maks');
        if (count($foto) > $maks) {
            $v->tambah('foto', "Maksimal $maks foto per kiriman. Anda memilih " . count($foto) . ' foto.');
            return [];
        }
        foreach ($foto as $f) {
            if (($galat = Upload::periksa($f)) !== null) {
                $v->tambah('foto', $galat);
                break;
            }
        }
        return $foto;
    }
}
