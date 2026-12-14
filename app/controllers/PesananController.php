<?php
/**
 * Modul Pesanan (FR-PSN-01 s.d. FR-PSN-20, SKS 6).
 * Semua perubahan status lewat PesananModel::jalankanTransisi().
 */

declare(strict_types=1);

final class PesananController
{
    /** Pilihan Filter Tanggal di riwayat (jumlah hari => label). */
    private const PERIODE = [30 => '30 hari terakhir', 90 => '3 bulan terakhir', 365 => '1 tahun terakhir'];

    /* ===================== Halaman ===================== */

    /** Form pesan + ringkasan produk (FR-PSN-01, FR-PSN-02). */
    public function formPesan(int $produkId): void
    {
        $akun = Auth::wajibPengguna();
        Auth::aturMode(Auth::MODE_BELI);
        if (!Auth::teleponLengkap($akun)) {
            alihkan('/profil?lengkapi=telepon&kembali=' . rawurlencode('/pesan/' . $produkId));
        }
        $p = ProdukModel::detail($produkId);
        if ($p === null || !ProdukModel::bolehDilihat($p, $akun)) {
            throw new GagalException('Produk ini tidak ditemukan atau tidak lagi ditampilkan.', 404);
        }
        if ((int) $p['seller_id'] === (int) $akun['id']) {
            throw new GagalException('Anda tidak bisa memesan produk milik sendiri.', 403);
        }
        if ($p['siklus'] !== 'tersedia' || $p['visibilitas'] !== 'publik') {
            throw new GagalException('Produk ini sedang dipesan orang lain atau sudah terjual.', 409);
        }
        View::tampil('pesanan/checkout', [
            'judul'     => 'Checkout',
            'menuAktif' => 'jelajahi',
            'p'         => $p,
            'akun'      => $akun,
            'gaya'      => ['priloved'],
        ]);
    }

    public function pesananSaya(): void
    {
        $this->daftar('buyer', true);
    }

    public function riwayatPesanan(): void
    {
        $this->daftar('buyer', false);
    }

    public function pesananMasuk(): void
    {
        $this->daftar('seller', true);
    }

    public function riwayatPenjualan(): void
    {
        $this->daftar('seller', false);
    }

    private function daftar(string $peran, bool $aktif): void
    {
        $akun = Auth::wajibPengguna();
        Auth::aturMode($peran === 'seller' ? Auth::MODE_JUAL : Auth::MODE_BELI);
        $judul = [
            'buyer'  => [true => 'Pesanan Saya', false => 'Riwayat Pesanan'],
            'seller' => [true => 'Pesanan Masuk', false => 'Riwayat Penjualan'],
        ][$peran][$aktif];
        $menu = [
            'buyer'  => [true => 'pesanan', false => 'riwayat-pesanan'],
            'seller' => [true => 'pesanan-masuk', false => 'riwayat-penjualan'],
        ][$peran][$aktif];
        $alamat = $peran === 'seller' ? [true => '/jual/pesanan', false => '/jual/riwayat'] : [true => '/pesanan', false => '/pesanan/riwayat'];

        $daftar = PesananModel::daftarUntuk((int) $akun['id'], $peran, $aktif);
        $dipilih = kueri('status');
        $kelompok = is_string($dipilih) && isset(PesananModel::KELOMPOK[$dipilih]) && PesananModel::KELOMPOK[$dipilih]['aktif'] === $aktif ? $dipilih : null;
        $dalamKelompok = static fn (string $k): array => array_values(array_filter($daftar, static fn ($x) => PesananModel::kelompokStatus($x['status']) === $k));

        // Tab halaman ini saja: halaman aktif (Berjalan + kelompok aktif) atau riwayat (Semua + kelompok akhir).
        $tab = [[
            'label' => $aktif ? 'Berjalan' : 'Semua pesanan', 'url' => $alamat[$aktif],
            'jumlah' => count($daftar), 'pilih' => $kelompok === null,
        ]];
        foreach (PesananModel::KELOMPOK as $kunci => $k) {
            if ($k['aktif'] !== $aktif) {
                continue;
            }
            $tab[] = [
                'label' => $k['label'], 'url' => $alamat[$aktif] . '?status=' . $kunci,
                'jumlah' => count($dalamKelompok($kunci)), 'pilih' => $kelompok === $kunci,
            ];
        }

        $pesanan = $kelompok === null ? $daftar : $dalamKelompok($kelompok);

        // Filter tanggal untuk riwayat: hanya pesanan yang dibuat dalam N hari terakhir.
        $periode = (int) (kueri('periode') ?? 0);
        if (!$aktif && isset(self::PERIODE[$periode])) {
            $sejak = strtotime('-' . $periode . ' days');
            $pesanan = array_values(array_filter($pesanan, static fn ($x) => strtotime($x['dibuat_at']) >= $sejak));
        } else {
            $periode = 0;
        }

        $data = [
            'judul'     => $judul,
            'menuAktif' => $menu,
            'peran'     => $peran,
            'aktif'     => $aktif,
            'tab'       => $tab,
            'pesanan'   => $pesanan,
            'akun'      => $akun,
            'kelompok'  => $kelompok,
            'periode'   => $periode,
            'pilihanPeriode' => self::PERIODE,
        ];

        // Halaman penjual memakai tata letak tabel; halaman pembeli tetap kartu.
        if ($peran === 'seller' && $aktif) {
            View::tampil('pesanan/masuk', $data + ['skrip' => ['tabel']]);
            return;
        }
        if ($peran === 'seller') {
            View::tampil('pesanan/penjualan', $data + ['ringkas' => self::ringkasPenjualan($daftar), 'skrip' => ['tabel', 'grafik']]);
            return;
        }
        View::tampil('pesanan/daftar', $data);
    }

    /**
     * Angka dan grafik Riwayat Penjualan, dihitung dari seluruh riwayat (tanpa filter tab/tanggal).
     * Bulan penjualan = waktu status terakhir berubah (saat pesanan selesai).
     *
     * @return array{selesai:int, batal:int, pendapatan:int, tingkat:?int, bulan:list<array{label:string, nilai:int, jumlah:int}>}
     */
    private static function ringkasPenjualan(array $riwayat): array
    {
        $NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $JUMLAH_BULAN = 12;
        $bulan = [];
        $awal = new DateTimeImmutable('first day of this month 00:00');
        for ($i = $JUMLAH_BULAN - 1; $i >= 0; $i--) {
            $b = $awal->modify("-$i month");
            $bulan[$b->format('Y-m')] = ['label' => $NAMA_BULAN[(int) $b->format('n') - 1] . ' ' . $b->format('y'), 'nilai' => 0, 'jumlah' => 0];
        }
        $selesai = $batal = $pendapatan = 0;
        foreach ($riwayat as $x) {
            if ($x['status'] !== 'selesai') {
                $batal++;
                continue;
            }
            $selesai++;
            $pendapatan += (int) $x['harga'];
            $kunci = substr((string) $x['diubah_at'], 0, 7);
            if (isset($bulan[$kunci])) {
                $bulan[$kunci]['nilai'] += (int) $x['harga'];
                $bulan[$kunci]['jumlah']++;
            }
        }
        $total = $selesai + $batal;
        return [
            'selesai'    => $selesai,
            'batal'      => $batal,
            'pendapatan' => $pendapatan,
            'tingkat'    => $total > 0 ? (int) round($selesai / $total * 100) : null,
            'bulan'      => array_values($bulan),
        ];
    }

    /** Detail pesanan untuk Buyer atau Seller (FR-PSN-06, FR-PSN-16, FR-PSN-17). */
    public function detail(int $id): void
    {
        $akun = Auth::wajibLogin();
        if ($akun['peran'] === 'admin') {
            alihkan('/admin/pesanan/' . $id);
        }
        $p = PesananModel::detailUntuk($id, $akun);
        if ($p === null) {
            throw new GagalException('Pesanan tidak ditemukan.', 404);
        }
        $sebagaiSeller = $p['peran_saya'] === 'seller';
        Auth::aturMode($sebagaiSeller ? Auth::MODE_JUAL : Auth::MODE_BELI);
        $aktif = in_array($p['status'], daftar('status_pesanan_aktif'), true);
        $tambahan = PesananTambahanModel::untuk($id);
        View::tampil('pesanan/detail', [
            'judul'     => 'Pesanan #' . $p['id'],
            'menuAktif' => $sebagaiSeller ? ($aktif ? 'pesanan-masuk' : 'riwayat-penjualan') : ($aktif ? 'pesanan' : 'riwayat-pesanan'),
            'p'         => $p,
            'akun'      => $akun,
            'laporan'   => LaporanModel::untukPesanan($id, $akun),
            'tambahan'  => $tambahan,
            'bisaUlas'  => $p['peran_saya'] === 'buyer' && $p['status'] === 'selesai' && $tambahan['ulasan'] === null,
        ]);
    }

    /** Foto snapshot disajikan lewat PHP karena disimpan di folder privat. */
    public function foto(int $idFoto): void
    {
        $path = PesananModel::fotoSnapshot($idFoto, Auth::wajibLogin());
        if ($path === null) {
            throw new GagalException('Foto tidak ditemukan.', 404);
        }
        Upload::kirimFile($path);
    }

    /* ===================== API ===================== */

    /** Transisi 1 (FR-PSN-03 s.d. FR-PSN-05, BRL-12, BRL-13). */
    public function apiBuat(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $v = new Validasi();
        $produkId = $v->bulat('produk_id', masukan('produk_id'), 'Produk', 1, PHP_INT_MAX);
        $metode = $v->pilihan('metode_penyerahan', masukan('metode_penyerahan'), 'metode penyerahan', array_keys(daftar('metode_penyerahan')));
        $catatan = $v->teks('catatan', masukan('catatan'), 'Catatan untuk penjual', 1, (int) config('batas.catatan_buyer_maks'), false);
        $v->centang('setuju', masukan('setuju'), 'Centang pernyataan ini untuk melanjutkan.');
        $v->hentikanJikaGagal();

        $id = PesananModel::buat($akun, $produkId, $metode, $catatan);
        Response::sukses(['alihkan' => url('/pesanan/' . $id)], 'Pesanan terkirim. Tunggu penjual menerima pesanan Anda.', 201);
    }

    /** Transisi 2 */
    public function apiTerima(int $id): void
    {
        $this->transisi($id, 2, 'Pesanan diterima. Nomor telepon Buyer sekarang terlihat; hubungi untuk menyepakati pembayaran dan penyerahan.');
    }

    /** Transisi 3 */
    public function apiTolak(int $id): void
    {
        $this->transisi($id, 3, 'Pesanan ditolak. Produk kembali tersedia di katalog.');
    }

    /** Transisi 4 */
    public function apiBatal(int $id): void
    {
        $this->transisi($id, 4, 'Pesanan dibatalkan.');
    }

    /** Transisi 6 */
    public function apiProses(int $id): void
    {
        $this->transisi($id, 6, 'Status pesanan menjadi Diproses.');
    }

    /** Transisi 7 */
    public function apiKirim(int $id): void
    {
        $this->transisi($id, 7, 'Status pesanan menjadi Dikirim / Siap Diserahkan. Buyer akan diminta mengonfirmasi penerimaan.');
    }

    /** Transisi 8: pembatalan bersama (SKS 6.4). */
    public function apiAjukanPembatalan(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $v = new Validasi();
        $kode = $v->pilihan('alasan', masukan('alasan'), 'alasan pembatalan', array_keys(daftar('alasan_pembatalan')));
        $b = config('batas.keterangan_alasan');
        $keterangan = $v->teks('keterangan', masukan('keterangan'), 'Keterangan', $b['min'], $b['maks'], $kode === 'lainnya');
        $v->hentikanJikaGagal();

        Database::transaksi(static fn (PDO $db) => PesananModel::jalankanTransisi(
            $db, $id, 8, $akun, null, null, ['alasan_kode' => $kode, 'keterangan' => $keterangan]
        ));
        Response::sukses(null, 'Pengajuan pembatalan terkirim. Pesanan dibatalkan hanya jika pihak lain menyetujuinya.');
    }

    /** Transisi 9 */
    public function apiSetujuiPembatalan(int $id): void
    {
        $this->transisi($id, 9, 'Pembatalan disetujui. Pesanan dibatalkan dan produk kembali tersedia.');
    }

    /** Transisi 10 oleh pihak yang diminta. */
    public function apiTolakPembatalan(int $id): void
    {
        $this->transisi($id, 10, 'Pengajuan pembatalan ditolak. Pesanan kembali ke status sebelumnya.', ['hasil' => 'ditolak']);
    }

    /** Transisi 10 oleh pengaju. */
    public function apiTarikPembatalan(int $id): void
    {
        $this->transisi($id, 10, 'Pengajuan pembatalan ditarik. Pesanan kembali ke status sebelumnya.', ['hasil' => 'ditarik']);
    }

    /** Transisi 11 (Dikirim) atau 13 (Menunggu Verifikasi Admin). */
    public function apiKonfirmasiTerima(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        Database::transaksi(static function (PDO $db) use ($id, $akun): void {
            $status = Database::satu('SELECT status FROM pesanan WHERE id = ?', [$id])['status'] ?? null;
            $nomor = $status === 'menunggu_verifikasi_admin' ? 13 : 11;
            PesananModel::jalankanTransisi($db, $id, $nomor, $akun);
        });
        Response::sukses(null, 'Terima kasih. Pesanan selesai.');
    }

    private function transisi(int $id, int $nomor, string $pesan, array $ekstra = []): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        Database::transaksi(static fn (PDO $db) => PesananModel::jalankanTransisi($db, $id, $nomor, $akun, null, null, $ekstra));
        Response::sukses(null, $pesan);
    }
}
