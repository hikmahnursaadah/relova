<?php
/**
 * Halaman dan API Admin (FR-ADM-01 s.d. FR-ADM-15, FR-LAP-10 s.d. FR-LAP-13, SKS 9).
 * Semua method diawali Auth::wajibAdmin().
 */

declare(strict_types=1);

final class AdminController
{
    /* ===================== Halaman ===================== */

    public function dasbor(): void
    {
        Auth::wajibAdmin();
        $this->tampil('admin/dasbor', 'Dasbor Admin', 'a-dasbor', [
            'r'          => AdminModel::ringkasan(),
            'mendesak'   => LaporanModel::antrean(['status' => 'menunggu_pemeriksaan'], 1, 8)['baris'],
            'grafik'     => AdminModel::grafikSelesai(),
            'aktivitas'  => AktivitasAdminModel::daftar(['tindakan' => '', 'admin' => 0], 1, 5)['baris'],
            'skrip'      => ['grafik'],
        ]);
    }

    public function pengguna(): void
    {
        Auth::wajibAdmin();
        $f = ['q' => mb_substr((string) kueri('q'), 0, 100), 'status' => (string) kueri('status')];
        $this->tampil('admin/pengguna', 'Pengguna', 'a-pengguna', [
            'f' => $f, 'halaman' => self::halaman(), 'per' => self::per(),
            'hasil' => AdminModel::daftarPengguna($f, self::halaman(), self::per()),
        ]);
    }

    public function detailPengguna(int $id): void
    {
        $admin = Auth::wajibAdmin();
        $a = AdminModel::detailPengguna($id);
        if ($a === null) {
            throw new GagalException('Pengguna tidak ditemukan.', 404);
        }
        $this->tampil('admin/pengguna_detail', $a['nama'], 'a-pengguna', [
            'a'       => $a,
            'pesananAktif' => PesananModel::aktifMilikAkun($id),
            'dasar'   => LaporanModel::dasarTindakan('akun', $id, $admin),
            'konflik' => (int) ($admin['akun_pribadi_id'] ?? 0) === $id,
        ]);
    }

    public function produk(): void
    {
        Auth::wajibAdmin();
        $f = [
            'q' => mb_substr((string) kueri('q'), 0, 100), 'siklus' => (string) kueri('siklus'),
            'visibilitas' => (string) kueri('visibilitas'), 'seller' => (int) (kueri('seller') ?? 0),
        ];
        $this->tampil('admin/produk', 'Produk', 'a-produk', [
            'f' => $f, 'halaman' => self::halaman(), 'per' => self::per(),
            'hasil' => AdminModel::daftarProduk($f, self::halaman(), self::per()),
        ]);
    }

    public function detailProduk(int $id): void
    {
        $admin = Auth::wajibAdmin();
        $p = ProdukModel::detail($id);
        if ($p === null) {
            throw new GagalException('Produk tidak ditemukan.', 404);
        }
        $this->tampil('admin/produk_detail', $p['nama'], 'a-produk', [
            'p'        => $p,
            'riwayat'  => AdminModel::riwayatVisibilitas($id),
            'dasar'    => LaporanModel::dasarTindakan('produk', $id, $admin),
            'laporan'  => Database::semua(
                'SELECT id, kategori, status, dibuat_at FROM laporan
                  WHERE produk_id = ? OR pesanan_id IN (SELECT id FROM pesanan WHERE produk_id = ?) ORDER BY id DESC',
                [$id, $id]
            ),
            'pesanan'  => Database::semua('SELECT p.id, p.status, p.dibuat_at, s.buyer_nama FROM pesanan p JOIN pesanan_snapshot s ON s.pesanan_id = p.id WHERE p.produk_id = ? ORDER BY p.id DESC', [$id]),
            'konflik'  => (int) ($admin['akun_pribadi_id'] ?? 0) === (int) $p['seller_id'],
            'skrip'    => ['galeri'],
        ]);
    }

    public function kategori(): void
    {
        Auth::wajibAdmin();
        $this->tampil('admin/kategori', 'Struktur produk', 'a-kategori', [
            'struktur' => KategoriModel::struktur(false),
            'tersedia' => KategoriModel::jumlahProdukTersediaPerTipe(),
        ]);
    }

    public function pesanan(): void
    {
        Auth::wajibAdmin();
        $status = kueri('status');
        $this->tampil('admin/pesanan', 'Pesanan', 'a-pesanan', [
            'status' => $status, 'halaman' => self::halaman(), 'per' => self::per(),
            'hasil' => PesananModel::daftarAdmin($status, self::halaman(), self::per()),
        ]);
    }

    public function detailPesanan(int $id): void
    {
        $admin = Auth::wajibAdmin();
        $p = PesananModel::detailUntuk($id, $admin);
        if ($p === null) {
            throw new GagalException('Pesanan tidak ditemukan.', 404);
        }
        $this->tampil('pesanan/detail', 'Pesanan #' . $id, 'a-pesanan', [
            'p' => $p, 'akun' => $admin, 'laporan' => LaporanModel::untukPesanan($id, $admin), 'skrip' => ['galeri'],
        ]);
    }

    public function laporan(): void
    {
        Auth::wajibAdmin();
        $f = [
            'status' => (string) kueri('status'), 'kategori' => (string) kueri('kategori'),
            'semua' => kueri('semua') === '1', 'terlapor' => (int) (kueri('terlapor') ?? 0),
        ];
        $this->tampil('admin/laporan', 'Laporan', 'a-laporan', [
            'f' => $f, 'halaman' => self::halaman(), 'per' => self::per(),
            'hasil' => LaporanModel::antrean($f, self::halaman(), self::per()),
            'jumlah' => LaporanModel::jumlahPerStatus(),
        ]);
    }

    public function detailLaporan(int $id): void
    {
        $admin = Auth::wajibAdmin();
        $l = LaporanModel::detailUntuk($id, $admin);
        if ($l === null) {
            throw new GagalException('Laporan tidak ditemukan.', 404);
        }
        $terlapor = $l['terlapor_id'] !== null ? Database::satu('SELECT id, nama, status FROM akun WHERE id = ?', [(int) $l['terlapor_id']]) : null;
        $produkId = $l['produk_id'] ?? null;
        if ($produkId === null && $l['pesanan_id'] !== null) {
            $produkId = (int) Database::nilai('SELECT produk_id FROM pesanan WHERE id = ?', [(int) $l['pesanan_id']]);
        }
        $this->tampil('admin/laporan_detail', 'Laporan #' . $id, 'a-laporan', [
            'l'         => $l,
            'transisi'  => $l['pesanan_id'] !== null ? AdminModel::transisiTersedia($l, $l['pesanan_status']) : [],
            'terlapor'  => $terlapor,
            'pesananTerlapor' => ($terlapor['status'] ?? null) === 'ditangguhkan' ? PesananModel::aktifMilikAkun((int) $terlapor['id']) : [],
            'produk'    => $produkId !== null ? Database::satu('SELECT id, nama, siklus, visibilitas, sumber_sembunyi, seller_id FROM produk WHERE id = ?', [$produkId]) : null,
        ]);
    }

    public function formLaporan(): void
    {
        Auth::wajibAdmin();
        $akunId = (int) (kueri('akun') ?? 0);
        $produkId = (int) (kueri('produk') ?? 0);
        $pesananId = (int) (kueri('pesanan') ?? 0);
        $rujukan = match (true) {
            $pesananId > 0 => ['jenis' => 'pesanan', 'data' => LaporanModel::pesananRujukan($pesananId)],
            $produkId > 0  => ['jenis' => 'produk', 'data' => Database::satu('SELECT p.id, p.nama, p.seller_id, a.nama AS seller_nama FROM produk p JOIN akun a ON a.id = p.seller_id WHERE p.id = ?', [$produkId])],
            $akunId > 0    => ['jenis' => 'akun', 'data' => Database::satu("SELECT id, nama FROM akun WHERE id = ? AND peran = 'pengguna'", [$akunId])],
            default        => null,
        };
        if ($rujukan === null || $rujukan['data'] === null) {
            throw new GagalException('Buat laporan Admin dari halaman Detail Pengguna, Produk, atau Pesanan.', 404);
        }
        $pihak = [];
        if ($rujukan['jenis'] === 'pesanan') {
            $snap = Database::satu('SELECT buyer_nama, seller_nama FROM pesanan_snapshot WHERE pesanan_id = ?', [$pesananId]);
            $pihak = [(int) $rujukan['data']['buyer_id'] => 'Buyer · ' . $snap['buyer_nama'], (int) $rujukan['data']['seller_id'] => 'Seller · ' . $snap['seller_nama']];
        }
        $this->tampil('admin/laporan_form', 'Buat laporan Admin', 'a-laporan', ['rujukan' => $rujukan, 'pihak' => $pihak]);
    }

    public function aktivitas(): void
    {
        Auth::wajibAdmin();
        $f = ['tindakan' => (string) kueri('tindakan'), 'admin' => (int) (kueri('admin') ?? 0)];
        $this->tampil('admin/aktivitas', 'Riwayat Aktivitas', 'a-aktivitas', [
            'f' => $f, 'halaman' => self::halaman(), 'per' => self::per(),
            'hasil' => AktivitasAdminModel::daftar($f, self::halaman(), self::per()),
            'daftarAdmin' => AktivitasAdminModel::daftarAdmin(),
        ]);
    }

    /* ===================== API Laporan ===================== */

    public function apiLaporanBuat(): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $b = config('batas.deskripsi_laporan');
        $v = new Validasi();
        $kategori = $v->pilihan('kategori', masukan('kategori'), 'kategori laporan', array_keys(daftar('kategori_laporan')));
        $deskripsi = $v->teks('deskripsi', masukan('deskripsi'), 'Deskripsi', $b['min'], $b['maks']);
        $v->hentikanJikaGagal();
        $angka = static fn (string $k): ?int => ($n = (int) (masukan($k) ?? 0)) > 0 ? $n : null;
        $id = LaporanModel::buatOlehAdmin($admin, $kategori, $angka('pesanan_id'), $angka('produk_id'), $angka('terlapor_id'), $deskripsi);
        Response::sukses(['alihkan' => url('/admin/laporan/' . $id)], 'Laporan Admin dibuat dan langsung berstatus Sedang Ditinjau.', 201);
    }

    public function apiLaporanTinjau(int $id): void
    {
        Auth::wajibPost();
        LaporanModel::mulaiTinjau(Auth::wajibAdmin(), $id);
        Response::sukses(null, 'Status laporan menjadi Sedang Ditinjau.');
    }

    public function apiLaporanMintaInfo(int $id): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $b = config('batas.tanggapan_laporan');
        $v = new Validasi();
        $tujuan = $v->pilihan('ditujukan_ke', masukan('ditujukan_ke'), 'pihak yang dimintai informasi', ['pelapor', 'terlapor', 'keduanya']);
        $isi = $v->teks('isi', masukan('isi'), 'Permintaan', $b['min'], $b['maks']);
        $v->hentikanJikaGagal();
        LaporanModel::mintaInfo($admin, $id, $tujuan, $isi);
        Response::sukses(null, 'Permintaan informasi terkirim. Status laporan menjadi Menunggu Informasi.');
    }

    public function apiLaporanCatatan(int $id): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $b = config('batas.tanggapan_laporan');
        $v = new Validasi();
        $isi = $v->teks('isi', masukan('isi'), 'Catatan', $b['min'], $b['maks']);
        $v->hentikanJikaGagal();
        LaporanModel::catatan($admin, $id, $isi);
        Response::sukses(null, 'Catatan pemeriksaan tersimpan.');
    }

    public function apiLaporanSelesai(int $id): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $b = config('batas.tanggapan_laporan');
        $v = new Validasi();
        $status = $v->pilihan('status', masukan('status'), 'hasil akhir', ['tuntas', 'ditutup']);
        $hasil = $v->teks('hasil', masukan('hasil'), 'Penjelasan hasil', (int) config('batas.keterangan_alasan.min'), $b['maks']);
        $v->hentikanJikaGagal();
        LaporanModel::selesaikan($admin, $id, $status, $hasil);
        Response::sukses(null, $status === 'tuntas' ? 'Laporan dituntaskan.' : 'Laporan ditutup.');
    }

    public function apiLaporanBukaKembali(int $id): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $v = new Validasi();
        $alasan = self::alasan($v);
        $v->hentikanJikaGagal();
        LaporanModel::bukaKembali($admin, $id, $alasan);
        Response::sukses(null, 'Laporan dibuka kembali dan berstatus Sedang Ditinjau.');
    }

    public function apiTandaiLampiran(int $id): void
    {
        Auth::wajibPost();
        LaporanModel::tandaiLampiran(Auth::wajibAdmin(), $id, (string) masukan('penanda'), masukan('nilai') === '1');
        Response::sukses(null, 'Penanda lampiran diperbarui.');
    }

    /* ===================== API Tindakan berdasar laporan ===================== */

    public function apiTransisiPesanan(int $id): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $v = new Validasi();
        $nomor = $v->bulat('transisi', masukan('transisi'), 'Perubahan status', 1, count(PesananModel::TRANSISI));
        $laporanId = $v->bulat('laporan_id', masukan('laporan_id'), 'Laporan dasar', 1, PHP_INT_MAX);
        $alasan = self::alasan($v);
        $v->hentikanJikaGagal();
        AdminModel::transisiPesanan($admin, $id, $nomor, $laporanId, $alasan);
        Response::sukses(null, 'Status pesanan diperbarui.');
    }

    public function apiTangguhkan(int $id): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $v = new Validasi();
        $laporanId = $v->bulat('laporan_id', masukan('laporan_id'), 'Laporan dasar', 1, PHP_INT_MAX);
        $kode = $v->pilihan('alasan_kode', masukan('alasan_kode'), 'alasan penangguhan', array_keys(daftar('alasan_penangguhan')));
        $keterangan = self::alasan($v, 'keterangan', 'Keterangan');
        $v->hentikanJikaGagal();
        AdminModel::tangguhkan($admin, $id, $laporanId, $kode, $keterangan);
        Response::sukses(null, 'Akun ditangguhkan. Produknya disembunyikan dari katalog.');
    }

    public function apiPulihkan(int $id): void
    {
        $this->tindakanBerdasar($id, [AdminModel::class, 'pulihkan'], 'Akun dipulihkan. Produk yang disembunyikan karena penangguhan tampil kembali.');
    }

    public function apiSembunyikanProduk(int $id): void
    {
        $this->tindakanBerdasar($id, [AdminModel::class, 'sembunyikanProduk'], 'Produk disembunyikan dari katalog.', false);
    }

    public function apiTampilkanProduk(int $id): void
    {
        $this->tindakanBerdasar($id, [AdminModel::class, 'tampilkanProduk'], 'Produk dipublikasikan kembali.', false);
    }

    public function apiHapusProduk(int $id): void
    {
        $this->tindakanBerdasar($id, [AdminModel::class, 'hapusProduk'], 'Produk dihapus.');
    }

    /* ===================== API Struktur produk ===================== */

    public function apiStrukturAktif(): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $tingkat = (string) masukan('tingkat');
        if (!in_array($tingkat, KategoriModel::TINGKAT, true)) {
            throw new GagalException('Tingkat tidak dikenal.', 422);
        }
        AdminModel::aturAktifStruktur($admin, $tingkat, (int) masukan('id'), masukan('aktif') === '1');
        Response::sukses(null, masukan('aktif') === '1' ? 'Diaktifkan.' : 'Dinonaktifkan. Produk lama tetap tampil; yang baru tidak bisa memakai pilihan ini.');
    }

    public function apiStrukturUrutan(): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $tingkat = (string) masukan('tingkat');
        if (!in_array($tingkat, KategoriModel::TINGKAT, true)) {
            throw new GagalException('Tingkat tidak dikenal.', 422);
        }
        $v = new Validasi();
        $urutan = $v->bulat('urutan', masukan('urutan'), 'Urutan', 0, 999);
        $v->hentikanJikaGagal();
        AdminModel::aturUrutanStruktur($admin, $tingkat, (int) masukan('id'), $urutan);
        Response::sukses(null, 'Urutan disimpan.');
    }

    /* ===================== Bantuan ===================== */

    /** @param bool $wajibLaporan false hanya untuk sembunyikan/publikasikan produk (SKS 8.1). */
    private function tindakanBerdasar(int $id, callable $aksi, string $pesan, bool $wajibLaporan = true): void
    {
        Auth::wajibPost();
        $admin = Auth::wajibAdmin();
        $v = new Validasi();
        $laporanId = $v->bulat('laporan_id', masukan('laporan_id'), 'Laporan dasar', 1, PHP_INT_MAX, $wajibLaporan);
        $alasan = self::alasan($v);
        $v->hentikanJikaGagal();
        $aksi($admin, $id, $laporanId, $alasan);
        Response::sukses(null, $pesan);
    }

    /** Alasan tindakan Admin: 10–300 karakter (SKS 15.3). */
    private static function alasan(Validasi $v, string $kolom = 'alasan', string $label = 'Alasan'): ?string
    {
        $b = config('batas.keterangan_alasan');
        return $v->teks($kolom, masukan($kolom), $label, $b['min'], $b['maks']);
    }

    private function tampil(string $view, string $judul, string $menu, array $data): never
    {
        View::tampil($view, ['judul' => $judul, 'menuAktif' => $menu] + $data, 'admin');
    }

    private static function halaman(): int
    {
        return max(1, (int) (kueri('halaman') ?? 1));
    }

    private static function per(): int
    {
        return (int) config('paginasi.admin');
    }
}
