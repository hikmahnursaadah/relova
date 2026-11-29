<?php
/**
 * Menyusun menu navigasi sesuai role dan mode (SKS 11.1, keputusan navbar Tahap 0).
 *
 * Bilah resleting memuat menu utama; Profil, Bantuan, Tentang Relova, Aturan Platform,
 * dan Keluar ada di menu ikon Profil dan di footer.
 */

declare(strict_types=1);

final class Navigasi
{
    /**
     * Laporan dan tombol pindah mode tidak tampil di navbar (atas permintaan pemilik proyek);
     * keduanya ada di halaman Profil. Jumlah laporan yang perlu ditanggapi tetap ditandai
     * pada ikon profil di navbar lewat 'laporanPerlu'.
     *
     * @return array{jenis:string, item:list<array{kunci:string,label:string,url:string,angka?:int}>, laporanPerlu:int}
     */
    public static function menuUtama(): array
    {
        $akun = Auth::akun();

        if ($akun === null) {
            return [
                'jenis' => 'pengunjung',
                'item' => [
                    ['kunci' => 'beranda',  'label' => 'Beranda',         'url' => '/'],
                    ['kunci' => 'jelajahi', 'label' => 'Jelajahi',        'url' => '/jelajahi'],
                    ['kunci' => 'tentang',  'label' => 'Tentang Relova',  'url' => '/tentang'],
                    ['kunci' => 'aturan',   'label' => 'Aturan Platform', 'url' => '/aturan'],
                    ['kunci' => 'bantuan',  'label' => 'Bantuan',         'url' => '/bantuan'],
                ],
                'laporanPerlu' => 0,
            ];
        }

        $idAkun = (int) $akun['id'];
        $laporanPerlu = LaporanModel::jumlahPerluTanggapan($idAkun);

        if (Auth::mode() === Auth::MODE_JUAL) {
            return [
                'jenis' => 'jual',
                'item' => [
                    ['kunci' => 'dasbor-jual',       'label' => 'Dasbor Penjual',    'url' => '/jual'],
                    ['kunci' => 'produk-saya',       'label' => 'Produk Saya',       'url' => '/jual/produk'],
                    ['kunci' => 'tambah-produk',     'label' => 'Tambah Produk',     'url' => '/jual/produk/baru'],
                    ['kunci' => 'pesanan-masuk',     'label' => 'Pesanan Masuk',     'url' => '/jual/pesanan',
                     'angka' => PesananModel::jumlahPerluTanggapan($idAkun, 'seller')],
                    ['kunci' => 'riwayat-penjualan', 'label' => 'Riwayat Penjualan', 'url' => '/jual/riwayat'],
                ],
                'laporanPerlu' => $laporanPerlu,
            ];
        }

        return [
            'jenis' => 'beli',
            'item' => [
                ['kunci' => 'beranda',         'label' => 'Beranda',         'url' => '/'],
                ['kunci' => 'jelajahi',        'label' => 'Jelajahi',        'url' => '/jelajahi'],
                ['kunci' => 'pesanan',         'label' => 'Pesanan Saya',    'url' => '/pesanan',
                 'angka' => PesananModel::jumlahPerluTanggapan($idAkun, 'buyer')],
                ['kunci' => 'riwayat-pesanan', 'label' => 'Riwayat Pesanan', 'url' => '/pesanan/riwayat'],
            ],
            'laporanPerlu' => $laporanPerlu,
        ];
    }

    /** @return list<array{kunci:string,label:string,url:string}> */
    public static function menuAdmin(): array
    {
        return [
            ['kunci' => 'a-dasbor',    'label' => 'Dasbor Admin',      'url' => '/admin'],
            ['kunci' => 'a-pengguna',  'label' => 'Pengguna',          'url' => '/admin/pengguna'],
            ['kunci' => 'a-produk',    'label' => 'Produk',            'url' => '/admin/produk'],
            ['kunci' => 'a-kategori',  'label' => 'Kategori',          'url' => '/admin/kategori'],
            ['kunci' => 'a-pesanan',   'label' => 'Pesanan',           'url' => '/admin/pesanan'],
            ['kunci' => 'a-laporan',   'label' => 'Laporan',           'url' => '/admin/laporan'],
            ['kunci' => 'a-aktivitas', 'label' => 'Riwayat Aktivitas', 'url' => '/admin/aktivitas'],
        ];
    }
}
