<?php
/**
 * Modul Akun (FR-AKN-01 s.d. FR-AKN-11).
 */

declare(strict_types=1);

final class AkunController
{
    /* ===================== Halaman ===================== */

    public function masuk(): void
    {
        if (Auth::akun() !== null) {
            alihkan(Auth::adalahAdmin() ? '/admin' : '/');
        }
        View::tampil('akun/masuk', [
            'judul'   => 'Masuk',
            'kembali' => self::tujuanAman(kueri('kembali')),
            'kelasBody' => 'halaman-auth pl-auth',
            'gaya'      => ['priloved'],
        ]);
    }

    public function daftar(): void
    {
        if (Auth::akun() !== null) {
            alihkan('/');
        }
        View::tampil('akun/daftar', [
            'judul'     => 'Daftar',
            'kelasBody' => 'halaman-auth pl-auth',
            'gaya'      => ['priloved'],
        ]);
    }

    public function profil(): void
    {
        $akun = Auth::wajibLogin();
        $pengguna = $akun['peran'] === 'pengguna';
        // Ringkasan laporan di Profil (menu Laporan diakses dari sini dan dari navbar).
        $laporan = ['saya' => [], 'melibatkan' => []];
        if ($pengguna) {
            $laporan['saya'] = LaporanModel::daftarUntuk((int) $akun['id'], 'saya');
            $laporan['melibatkan'] = LaporanModel::daftarUntuk((int) $akun['id'], 'melibatkan');
        }
        View::tampil('akun/profil', [
            'judul'         => 'Profil Saya',
            'menuAktif'     => 'profil',
            'akun'          => $akun,
            'laporan'       => $laporan,
            'pesananAktif'  => $akun['peran'] === 'pengguna' ? AkunModel::jumlahPesananAktif((int) $akun['id']) : 0,
            'perluTelepon'  => kueri('lengkapi') === 'telepon',
            'kembali'       => self::tujuanAman(kueri('kembali')),
            'skrip'         => ['profil'],
        ], $akun['peran'] === 'admin' ? 'admin' : 'utama');
    }

    /* ===================== API ===================== */

    /** FR-AKN-01, FR-AKN-02 */
    public function apiDaftar(): void
    {
        Auth::wajibPost();
        $v = new Validasi();
        $b = config('batas');
        $nama  = $v->teks('nama', masukan('nama'), 'Nama', $b['nama_akun']['min'], $b['nama_akun']['maks']);
        $email = $v->email('email', masukan('email'));
        $password = (string) masukan('password');
        self::periksaPassword($v, 'password', $password);
        if ($password !== (string) masukan('ulangi_password')) {
            $v->tambah('ulangi_password', 'Kedua password tidak sama.');
        }
        if ($email !== null && !$v->adaGalat() && AkunModel::emailTerpakai($email)) {
            $v->tambah('email', 'Email ini sudah terdaftar. Silakan masuk, atau gunakan email lain.');
        }
        $v->hentikanJikaGagal();

        $id = AkunModel::buat($nama, $email, $password);
        Auth::masuk(['id' => $id]);
        Response::sukses(['alihkan' => url('/')], 'Akun berhasil dibuat. Selamat datang di Relova.');
    }

    /** FR-AKN-03, FR-AKN-04 */
    public function apiMasuk(): void
    {
        Auth::wajibPost();
        $v = new Validasi();
        $email = $v->email('email', masukan('email'));
        $password = (string) masukan('password');
        if ($password === '') {
            $v->tambah('password', 'Password wajib diisi.');
        }
        $v->hentikanJikaGagal();

        $akun = AkunModel::cariEmail($email);
        // Pesan sama untuk email salah dan password salah, supaya tidak membocorkan email terdaftar.
        if ($akun === null || !password_verify($password, $akun['password_hash'])) {
            throw new GagalException('Email atau password tidak cocok. Periksa kembali, lalu coba lagi.', 422);
        }
        if ($akun['status'] === 'ditangguhkan') {
            $tangguh = AkunModel::penangguhanAktif((int) $akun['id']);
            $alasan = $tangguh ? label('alasan_penangguhan', $tangguh['alasan']) : 'Pelanggaran aturan platform';
            throw new GagalException(
                "Akun ini sedang ditangguhkan sejak " . tanggal($tangguh['ditangguhkan_at'] ?? null, false)
                . ". Alasan: $alasan. Jika menurut Anda ini keliru, hubungi pengelola Relova.",
                403
            );
        }

        AkunModel::perbaruiHashJikaPerlu((int) $akun['id'], $password, $akun['password_hash']);
        Auth::masuk($akun);

        $tujuan = $akun['peran'] === 'admin' ? '/admin' : self::tujuanAman(masukan('kembali'));
        Response::sukses(['alihkan' => url($tujuan)], 'Anda berhasil masuk.');
    }

    /** FR-AKN-05 */
    public function apiKeluar(): void
    {
        Auth::wajibPost();
        Auth::keluar();
        Response::sukses(['alihkan' => url('/')], 'Anda sudah keluar.');
    }

    /** FR-AKN-06: pindah mode tanpa login ulang. */
    public function apiMode(): void
    {
        Auth::wajibPost();
        Auth::wajibPengguna();
        $v = new Validasi();
        $mode = $v->pilihan('mode', masukan('mode'), 'mode', [Auth::MODE_BELI, Auth::MODE_JUAL]);
        $v->hentikanJikaGagal();

        Auth::aturMode($mode);
        $pesan = $mode === Auth::MODE_JUAL ? 'Anda sekarang di Mode Jual.' : 'Anda sekarang di Mode Beli.';
        Response::sukses(['alihkan' => url($mode === Auth::MODE_JUAL ? '/jual' : '/')], $pesan);
    }

    /** FR-AKN-07: nama dan foto profil. */
    public function apiProfil(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibLogin();
        $v = new Validasi();
        $b = config('batas.nama_akun');
        $nama = $v->teks('nama', masukan('nama'), 'Nama', $b['min'], $b['maks']);

        $foto = Upload::daftar('foto_profil');
        if (count($foto) > 1) {
            $v->tambah('foto_profil', 'Pilih satu foto saja.');
        } elseif (count($foto) === 1 && ($galat = Upload::periksa($foto[0])) !== null) {
            $v->tambah('foto_profil', $galat);
        }
        $v->hentikanJikaGagal();

        AkunModel::ubahNama((int) $akun['id'], $nama);
        if (count($foto) === 1) {
            $folder = config('path.upload_profil');
            $baru = Upload::simpan($foto[0], $folder);
            $lama = AkunModel::ubahFoto((int) $akun['id'], $baru);
            if ($lama !== null && is_file($folder . '/' . basename($lama))) {
                unlink($folder . '/' . basename($lama));
            }
        }
        Response::sukses(null, 'Profil tersimpan.');
    }

    /** FR-AKN-08, FR-AKN-09, FR-AKN-10 */
    public function apiTelepon(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $v = new Validasi();
        $telepon = $v->telepon('telepon', masukan('telepon'));
        $v->centang('setuju', masukan('setuju'), 'Centang persetujuan berbagi nomor untuk menyimpan nomor ini.');
        $v->hentikanJikaGagal();

        AkunModel::aturTelepon((int) $akun['id'], $telepon);

        $pesan = 'Nomor telepon tersimpan.';
        if ($telepon !== $akun['telepon'] && AkunModel::jumlahPesananAktif((int) $akun['id']) > 0) {
            $pesan .= ' Pesanan yang sudah ada tetap memakai nomor lama, karena nomor dicatat saat pesanan dibuat.';
        }
        $kembali = self::tujuanAman(masukan('kembali'), '');
        Response::sukses($kembali !== '' ? ['alihkan' => url($kembali)] : null, $pesan);
    }

    /** FR-AKN-07: ganti password. */
    public function apiPassword(): void
    {
        Auth::wajibPost();
        $akun = AkunModel::cariId((int) Auth::wajibLogin()['id']);
        $v = new Validasi();
        $lama = (string) masukan('password_lama');
        $baru = (string) masukan('password_baru');
        if ($lama === '') {
            $v->tambah('password_lama', 'Password saat ini wajib diisi.');
        } elseif (!password_verify($lama, $akun['password_hash'])) {
            $v->tambah('password_lama', 'Password saat ini tidak cocok.');
        }
        self::periksaPassword($v, 'password_baru', $baru);
        if ($baru !== (string) masukan('ulangi_password')) {
            $v->tambah('ulangi_password', 'Kedua password baru tidak sama.');
        }
        $v->hentikanJikaGagal();

        AkunModel::ubahPassword((int) $akun['id'], $baru);
        session_regenerate_id(true);
        Response::sukses(null, 'Password berhasil diganti.');
    }

    /* ===================== Bantuan ===================== */

    private static function periksaPassword(Validasi $v, string $kolom, string $password): void
    {
        $b = config('batas.password');
        $panjang = strlen($password);
        if ($panjang === 0) {
            $v->tambah($kolom, 'Password wajib diisi.');
        } elseif ($panjang < $b['min'] || $panjang > $b['maks']) {
            $v->tambah($kolom, "Password harus {$b['min']}–{$b['maks']} karakter.");
        }
    }

    /** Hanya izinkan alamat di dalam situs ini sebagai tujuan setelah login. */
    private static function tujuanAman(?string $tujuan, string $bawaan = '/'): string
    {
        if ($tujuan === null || $tujuan === '' || !str_starts_with($tujuan, '/') || str_starts_with($tujuan, '//')
            || str_starts_with($tujuan, '/api/') || str_contains($tujuan, "\n") || str_contains($tujuan, '\\')) {
            return $bawaan;
        }
        return $tujuan;
    }
}
