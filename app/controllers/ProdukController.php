<?php
/**
 * Modul Katalog dan Produk (FR-KAT-01 s.d. FR-KAT-10, FR-PRD-01 s.d. FR-PRD-11, FR-NAV-03).
 */

declare(strict_types=1);

final class ProdukController
{
    /* ===================== Katalog (semua orang) ===================== */

    public function beranda(): void
    {
        if (Auth::adalahAdmin()) {
            alihkan('/admin');
        }
        if (Auth::akun() !== null) {
            Auth::aturMode(Auth::MODE_BELI);
        }
        View::tampil('produk/beranda', [
            'judul'     => 'Beranda',
            'menuAktif' => 'beranda',
            'produk'    => ProdukModel::terbaru((int) config('paginasi.beranda')),
            'kategori'  => KategoriModel::struktur(true),
            'statistik' => ProdukModel::statistikKatalog(),
        ]);
    }

    public function jelajahi(): void
    {
        if (Auth::akun() !== null && !Auth::adalahAdmin()) {
            Auth::aturMode(Auth::MODE_BELI);
        }
        $struktur = KategoriModel::struktur(true);
        $filter = self::filterDariKueri($struktur);
        $perHalaman = (int) config('paginasi.jelajahi');
        $halaman = max(1, (int) (kueri('halaman') ?? 1));
        $hasil = ProdukModel::katalog($filter, $halaman, $perHalaman);

        View::tampil('produk/jelajahi', [
            'judul'      => 'Jelajahi',
            'menuAktif'  => 'jelajahi',
            'struktur'   => $struktur,
            'filter'     => $filter,
            'hasil'      => $hasil,
            'halaman'    => $halaman,
            'jumlahHalaman' => max(1, (int) ceil($hasil['total'] / $perHalaman)),
            'opsiLabel'  => ProdukModel::opsiLabel($filter),
            'kolomTipe'  => !empty($filter['tipe']) ? KategoriModel::kolomTipe($filter['tipe']) : [],
            'skrip'      => ['jelajahi'],
        ]);
    }

    public function detail(int $id): void
    {
        $akun = Auth::akun();
        $p = ProdukModel::detail($id);
        if ($p === null || !ProdukModel::bolehDilihat($p, $akun)) {
            throw new GagalException('Produk ini tidak ditemukan, sudah terjual, atau sedang tidak ditampilkan.', 404);
        }
        // Kepemilikan hanya ditentukan oleh ID akun yang sedang login vs seller_id produk.
        // Nama, email, atau mode (Beli/Jual) tidak pernah dipakai sebagai identitas.
        $milikSendiri = $akun !== null && (int) $akun['id'] === (int) $p['seller_id'];
        $bolehInteraksi = $akun !== null && $akun['peran'] === 'pengguna' && !$milikSendiri;
        View::tampil('produk/produk', [
            'judul'        => $p['nama'],
            'menuAktif'    => 'jelajahi',
            'p'            => $p,
            'akun'         => $akun,
            'milikSendiri' => $milikSendiri,
            'diWishlist'   => $bolehInteraksi && WishlistModel::punya((int) $akun['id'], $id),
            'ringkasToko'  => TokoModel::ringkasan((int) $p['seller_id']),
            'bisaDipesan'  => $p['siklus'] === 'tersedia' && $p['visibilitas'] === 'publik' && !$milikSendiri
                              && ($akun === null || $akun['peran'] === 'pengguna'),
            'skrip'        => ['galeri'],
        ], $akun !== null && $akun['peran'] === 'admin' ? 'admin' : 'utama');
    }

    /* ===================== Mode Jual ===================== */

    public function dasbor(): void
    {
        $akun = self::masukModeJual();
        View::tampil('produk/dasbor', [
            'judul'     => 'Dasbor Penjual',
            'menuAktif' => 'dasbor-jual',
            'akun'      => $akun,
            'ringkas'   => ProdukModel::ringkasanSeller((int) $akun['id']),
            'perlu'     => PesananModel::jumlahPerluTanggapan((int) $akun['id'], 'seller'),
        ]);
    }

    public function produkSaya(): void
    {
        $akun = self::masukModeJual();
        $semua = ProdukModel::milikSeller((int) $akun['id']);

        // Kelompok tampilan untuk kartu angka dan tab (hanya menyaring, tidak mengubah data).
        $kelompok = [
            'tersedia'     => static fn ($p) => $p['siklus'] === 'tersedia' && $p['visibilitas'] === 'publik',
            'pesanan'      => static fn ($p) => in_array($p['siklus'], ['menunggu_konfirmasi', 'dipesan'], true),
            'terjual'      => static fn ($p) => $p['siklus'] === 'terjual',
            'disembunyikan' => static fn ($p) => $p['siklus'] === 'tersedia' && $p['visibilitas'] === 'disembunyikan',
        ];
        $jumlah = ['semua' => count($semua)];
        foreach ($kelompok as $kunci => $uji) {
            $jumlah[$kunci] = count(array_filter($semua, $uji));
        }
        $dipilih = kueri('status');
        $dipilih = is_string($dipilih) && isset($kelompok[$dipilih]) ? $dipilih : 'semua';
        $produk = $dipilih === 'semua' ? $semua : array_values(array_filter($semua, $kelompok[$dipilih]));

        View::tampil('produk/produk_saya', [
            'judul'     => 'Produk Saya',
            'menuAktif' => 'produk-saya',
            'produk'    => $produk,
            'jumlah'    => $jumlah,
            'dipilih'   => $dipilih,
            'skrip'     => ['tabel'],
            'gaya'      => ['produk-saya'],
        ]);
    }

    public function formTambah(): void
    {
        $akun = self::masukModeJual();
        if (!Auth::teleponLengkap($akun)) {
            alihkan('/profil?lengkapi=telepon&kembali=' . rawurlencode('/jual/produk/baru'));
        }
        View::tampil('produk/form', [
            'judul'     => 'Tambah Produk',
            'menuAktif' => 'tambah-produk',
            'p'         => null,
            'struktur'  => KategoriModel::struktur(true),
            'skrip'     => ['produk-form'],
        ]);
    }

    public function formEdit(int $id): void
    {
        $akun = self::masukModeJual();
        $p = ProdukModel::detail($id);
        if ($p === null || (int) $p['seller_id'] !== (int) $akun['id'] || $p['siklus'] === 'dihapus') {
            throw new GagalException('Produk tidak ditemukan.', 404);
        }
        if ($p['siklus'] !== 'tersedia') {
            throw new GagalException('Produk ini sedang dipesan atau sudah terjual, jadi datanya tidak bisa diubah.', 409);
        }
        $struktur = KategoriModel::struktur(true);
        // Tipe lama tetap bisa dipakai walaupun sudah dinonaktifkan Admin (asumsi Tahap 0, B06).
        $tipeLama = KategoriModel::tipe((int) $p['tipe_id']);
        View::tampil('produk/form', [
            'judul'     => 'Ubah Produk',
            'menuAktif' => 'produk-saya',
            'p'         => $p,
            'struktur'  => $struktur,
            'tipeLama'  => $tipeLama['aktif_penuh'] ? null : $tipeLama,
            'skrip'     => ['produk-form'],
        ]);
    }

    /* ===================== API Produk ===================== */

    /** FR-PRD-01 s.d. FR-PRD-06 */
    public function apiTambah(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        if (!Auth::teleponLengkap($akun)) {
            throw new GagalException('Lengkapi nomor telepon dan persetujuannya di Profil sebelum mengunggah produk.', 403);
        }
        $v = new Validasi();
        [$data, $ukuran] = self::ambilInput($v, null);

        $foto = Upload::daftar('foto');
        $b = config('batas.foto_produk');
        if (count($foto) < $b['min']) {
            $v->tambah('foto', 'Unggah minimal 1 foto asli barang.');
        } elseif (count($foto) > $b['maks']) {
            $v->tambah('foto', "Maksimal {$b['maks']} foto. Anda memilih " . count($foto) . ' foto.');
        }
        foreach ($foto as $f) {
            if (($galat = Upload::periksa($f)) !== null) {
                $v->tambah('foto', $galat);
                break;
            }
        }
        $v->hentikanJikaGagal();

        $id = ProdukModel::buat((int) $akun['id'], $data, $ukuran, $foto);
        Response::sukses(['alihkan' => url('/produk/' . $id)], 'Produk sudah tampil di katalog.');
    }

    /** FR-PRD-08 */
    public function apiUbah(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $lama = ProdukModel::detail($id);
        if ($lama === null || (int) $lama['seller_id'] !== (int) $akun['id'] || $lama['siklus'] === 'dihapus') {
            throw new GagalException('Produk tidak ditemukan.', 404);
        }
        $v = new Validasi();
        [$data, $ukuran] = self::ambilInput($v, $lama);

        $fotoBaru = Upload::daftar('foto');
        foreach ($fotoBaru as $f) {
            if (($galat = Upload::periksa($f)) !== null) {
                $v->tambah('foto', $galat);
                break;
            }
        }
        $v->hentikanJikaGagal();

        $hapus = array_map('intval', masukanDaftar('hapus_foto'));
        ProdukModel::ubah($id, (int) $akun['id'], $data, $ukuran, $fotoBaru, $hapus);
        Response::sukses(['alihkan' => url('/produk/' . $id)], 'Perubahan produk tersimpan.');
    }

    /** FR-PRD-09 */
    public function apiSembunyikan(int $id): void
    {
        Auth::wajibPost();
        ProdukModel::sembunyikanOlehSeller($id, (int) Auth::wajibPengguna()['id']);
        Response::sukses(null, 'Produk disembunyikan dari katalog.');
    }

    /** FR-PRD-09, FR-PRD-11 */
    public function apiTampilkan(int $id): void
    {
        Auth::wajibPost();
        ProdukModel::tampilkanOlehSeller($id, (int) Auth::wajibPengguna()['id']);
        Response::sukses(null, 'Produk tampil lagi di katalog.');
    }

    /** FR-PRD-10 */
    public function apiHapus(int $id): void
    {
        Auth::wajibPost();
        ProdukModel::hapusOlehSeller($id, (int) Auth::wajibPengguna()['id']);
        Response::sukses(['alihkan' => url('/jual/produk')], 'Produk dihapus dari katalog.');
    }

    /* ===================== Bantuan ===================== */

    private static function masukModeJual(): array
    {
        $akun = Auth::wajibPengguna();
        Auth::aturMode(Auth::MODE_JUAL);
        return $akun;
    }

    /**
     * Membaca dan memvalidasi isian produk (SKS 4.1, 4.2, 15.2).
     *
     * @return array{0:array,1:array<int,float>}
     */
    private static function ambilInput(Validasi $v, ?array $lama): array
    {
        $b = config('batas');
        $data = [
            'nama'      => $v->teks('nama', masukan('nama'), 'Nama produk', $b['nama_produk']['min'], $b['nama_produk']['maks']),
            'harga'     => $v->bulat('harga', masukan('harga'), 'Harga', $b['harga']['min'], $b['harga']['maks']),
            'kondisi'   => $v->pilihan('kondisi', masukan('kondisi'), 'kondisi barang', array_keys(daftar('kondisi'))),
            'deskripsi' => $v->teks('deskripsi', masukan('deskripsi'), 'Deskripsi', $b['deskripsi_produk']['min'], $b['deskripsi_produk']['maks']),
            'tipe_id'   => null, 'ukuran_label' => null, 'tanpa_label' => 0, 'ukuran_eu' => null,
        ];

        $idTipe = (int) (masukan('tipe_id') ?? 0);
        $tipe = $idTipe > 0 ? KategoriModel::tipe($idTipe) : null;
        if ($tipe === null) {
            $v->tambah('tipe_id', 'Pilih Tipe produk.');
            return [$data, []];
        }
        $tipeLamaDipertahankan = $lama !== null && (int) $lama['tipe_id'] === $idTipe;
        if (!$tipe['aktif_penuh'] && !$tipeLamaDipertahankan) {
            $v->tambah('tipe_id', 'Tipe ini sedang tidak dipakai untuk produk baru. Pilih Tipe lain.');
            return [$data, []];
        }
        $data['tipe_id'] = $idTipe;

        // Ukuran label sesuai aturan Tipe.
        if ($tipe['jenis_label'] === 'label') {
            if (masukan('tanpa_label') === '1') {
                $data['tanpa_label'] = 1;
            } else {
                $data['ukuran_label'] = $v->teks('ukuran_label', masukan('ukuran_label'), 'Ukuran label', 1, $b['ukuran_label_maks']);
                if ($data['ukuran_label'] === null && !$v->adaGalat()) {
                    $v->tambah('ukuran_label', 'Isi ukuran label, atau centang "Tanpa Label Ukuran".');
                }
            }
        } elseif ($tipe['jenis_label'] === 'eu') {
            $data['ukuran_eu'] = $v->desimal1('ukuran_eu', masukan('ukuran_eu'), 'Ukuran sepatu EU', $b['ukuran_eu']['min'], $b['ukuran_eu']['maks'], true);
        }

        // Semua pengukuran aktual Tipe ini wajib (SKS 4.1).
        $isian = masukanDaftar('ukuran');
        $ukuran = [];
        foreach ($tipe['kolom'] as $kolom) {
            $nilai = $v->desimal1('ukuran[' . $kolom['kode'] . ']', $isian[$kolom['kode']] ?? null, $kolom['nama'], $b['pengukuran']['min'], $b['pengukuran']['maks']);
            if ($nilai !== null) {
                $ukuran[$kolom['id']] = $nilai;
            }
        }
        return [$data, $ukuran];
    }

    /** Membaca filter Jelajahi dari alamat. Nilai yang tidak dikenal diabaikan. */
    private static function filterDariKueri(array $struktur): array
    {
        $f = ['urut' => in_array(kueri('urut'), ProdukModel::URUTAN, true) ? kueri('urut') : 'terbaru'];
        $q = mb_substr((string) kueri('q'), 0, 100);
        if ($q !== '') {
            $f['q'] = $q;
        }

        $idTipe = [];
        $idJenis = [];
        $idKategori = [];
        foreach ($struktur as $k) {
            $idKategori[] = $k['id'];
            foreach ($k['jenis'] as $j) {
                $idJenis[] = $j['id'];
                foreach ($j['tipe'] as $t) {
                    $idTipe[] = $t['id'];
                }
            }
        }
        // Satu pilihan "cakupan": k<id> = kategori, j<id> = jenis, t<id> = tipe.
        $peta = ['k' => ['kategori', $idKategori], 'j' => ['jenis', $idJenis], 't' => ['tipe', $idTipe]];
        if (preg_match('/^([kjt])(\d+)$/', (string) kueri('cakupan'), $m)) {
            [$kunci, $boleh] = $peta[$m[1]];
            if (in_array((int) $m[2], $boleh, true)) {
                $f[$kunci] = (int) $m[2];
                $f['cakupan'] = $m[0];
            }
        }

        $kondisi = array_values(array_intersect(array_map('strval', kueriDaftar('kondisi')), array_keys(daftar('kondisi'))));
        if ($kondisi) {
            $f['kondisi'] = $kondisi;
        }
        foreach (['harga_min', 'harga_maks'] as $kunci) {
            $nilai = str_replace('.', '', (string) kueri($kunci));
            if ($nilai !== '' && ctype_digit($nilai)) {
                $f[$kunci] = (int) $nilai;
            }
        }
        $label = array_values(array_filter(array_map('strval', kueriDaftar('label')), static fn ($x) => mb_strlen($x) <= 14));
        if ($label) {
            $f['label'] = $label;
        }
        if (isset($f['tipe'])) {
            $ukuran = [];
            foreach (kueriDaftar('ukuran') as $idKolom => $rentang) {
                if (!is_array($rentang)) {
                    continue;
                }
                foreach (['min', 'maks'] as $ujung) {
                    $nilai = str_replace(',', '.', trim((string) ($rentang[$ujung] ?? '')));
                    if ($nilai !== '' && is_numeric($nilai)) {
                        $ukuran[(int) $idKolom][$ujung] = (float) $nilai;
                    }
                }
            }
            if ($ukuran) {
                $f['ukuran'] = $ukuran;
            }
        }
        return $f;
    }
}
