<?php
/**
 * Daftar route Relova: [metode, pola alamat, [Controller::class, 'method']].
 *
 * Aturan:
 * - Alamat halaman tanpa awalan, misalnya '/produk/{id}'.
 * - Alamat API berawalan '/api/', misalnya '/api/pesanan/{id}/terima'.
 * - GET hanya untuk membaca data. Semua aksi yang mengubah data memakai POST.
 *
 * Alamat yang tidak ada di daftar mendapat jawaban 404.
 */

declare(strict_types=1);

return [
    // ---------- Halaman umum dan katalog ----------
    ['GET',  '/',                         [ProdukController::class, 'beranda']],
    ['GET',  '/jelajahi',                 [ProdukController::class, 'jelajahi']],
    ['GET',  '/produk/{id}',              [ProdukController::class, 'detail']],
    ['GET',  '/tentang',                  [HalamanController::class, 'tentang']],
    ['GET',  '/aturan',                   [HalamanController::class, 'aturan']],
    ['GET',  '/bantuan',                  [HalamanController::class, 'bantuan']],

    // ---------- Akun ----------
    ['GET',  '/masuk',                    [AkunController::class, 'masuk']],
    ['GET',  '/daftar',                   [AkunController::class, 'daftar']],
    ['GET',  '/profil',                   [AkunController::class, 'profil']],
    ['POST', '/api/akun/daftar',          [AkunController::class, 'apiDaftar']],
    ['POST', '/api/akun/masuk',           [AkunController::class, 'apiMasuk']],
    ['POST', '/api/akun/keluar',          [AkunController::class, 'apiKeluar']],
    ['POST', '/api/akun/mode',            [AkunController::class, 'apiMode']],
    ['POST', '/api/akun/profil',          [AkunController::class, 'apiProfil']],
    ['POST', '/api/akun/telepon',         [AkunController::class, 'apiTelepon']],
    ['POST', '/api/akun/password',        [AkunController::class, 'apiPassword']],

    // ---------- Mode Jual: produk ----------
    ['GET',  '/jual',                     [ProdukController::class, 'dasbor']],
    ['GET',  '/jual/produk',              [ProdukController::class, 'produkSaya']],
    ['GET',  '/jual/produk/baru',         [ProdukController::class, 'formTambah']],
    ['GET',  '/jual/produk/{id}/edit',    [ProdukController::class, 'formEdit']],
    ['POST', '/api/produk',               [ProdukController::class, 'apiTambah']],
    ['POST', '/api/produk/{id}/ubah',     [ProdukController::class, 'apiUbah']],
    ['POST', '/api/produk/{id}/sembunyikan', [ProdukController::class, 'apiSembunyikan']],
    ['POST', '/api/produk/{id}/tampilkan',   [ProdukController::class, 'apiTampilkan']],
    ['POST', '/api/produk/{id}/hapus',       [ProdukController::class, 'apiHapus']],

    // ---------- Pesanan ----------
    ['GET',  '/pesan/{id}',               [PesananController::class, 'formPesan']],
    ['GET',  '/pesanan',                  [PesananController::class, 'pesananSaya']],
    ['GET',  '/pesanan/riwayat',          [PesananController::class, 'riwayatPesanan']],
    ['GET',  '/pesanan/foto/{id}',        [PesananController::class, 'foto']],
    ['GET',  '/pesanan/{id}',             [PesananController::class, 'detail']],
    ['GET',  '/jual/pesanan',             [PesananController::class, 'pesananMasuk']],
    ['GET',  '/jual/riwayat',             [PesananController::class, 'riwayatPenjualan']],
    ['POST', '/api/pesanan',                          [PesananController::class, 'apiBuat']],
    ['POST', '/api/pesanan/{id}/terima',              [PesananController::class, 'apiTerima']],
    ['POST', '/api/pesanan/{id}/tolak',               [PesananController::class, 'apiTolak']],
    ['POST', '/api/pesanan/{id}/batal',               [PesananController::class, 'apiBatal']],
    ['POST', '/api/pesanan/{id}/proses',              [PesananController::class, 'apiProses']],
    ['POST', '/api/pesanan/{id}/kirim',               [PesananController::class, 'apiKirim']],
    ['POST', '/api/pesanan/{id}/ajukan-pembatalan',   [PesananController::class, 'apiAjukanPembatalan']],
    ['POST', '/api/pesanan/{id}/setujui-pembatalan',  [PesananController::class, 'apiSetujuiPembatalan']],
    ['POST', '/api/pesanan/{id}/tolak-pembatalan',    [PesananController::class, 'apiTolakPembatalan']],
    ['POST', '/api/pesanan/{id}/tarik-pembatalan',    [PesananController::class, 'apiTarikPembatalan']],
    ['POST', '/api/pesanan/{id}/konfirmasi-terima',   [PesananController::class, 'apiKonfirmasiTerima']],

    // ---------- Laporan ----------
    ['GET',  '/laporan',                  [LaporanController::class, 'daftar']],
    ['GET',  '/laporan/baru',             [LaporanController::class, 'formBaru']],
    ['GET',  '/laporan/lampiran/{id}',    [LaporanController::class, 'lampiran']],
    ['GET',  '/laporan/{id}',             [LaporanController::class, 'detail']],
    ['POST', '/api/laporan',              [LaporanController::class, 'apiBuat']],
    ['POST', '/api/laporan/{id}/tanggapan', [LaporanController::class, 'apiTanggapan']],

    // ---------- Admin: halaman ----------
    ['GET',  '/admin',                    [AdminController::class, 'dasbor']],
    ['GET',  '/admin/pengguna',           [AdminController::class, 'pengguna']],
    ['GET',  '/admin/pengguna/{id}',      [AdminController::class, 'detailPengguna']],
    ['GET',  '/admin/produk',             [AdminController::class, 'produk']],
    ['GET',  '/admin/produk/{id}',        [AdminController::class, 'detailProduk']],
    ['GET',  '/admin/kategori',           [AdminController::class, 'kategori']],
    ['GET',  '/admin/pesanan',            [AdminController::class, 'pesanan']],
    ['GET',  '/admin/pesanan/{id}',       [AdminController::class, 'detailPesanan']],
    ['GET',  '/admin/laporan',            [AdminController::class, 'laporan']],
    ['GET',  '/admin/laporan/baru',       [AdminController::class, 'formLaporan']],
    ['GET',  '/admin/laporan/{id}',       [AdminController::class, 'detailLaporan']],
    ['GET',  '/admin/aktivitas',          [AdminController::class, 'aktivitas']],

    // ---------- Admin: API ----------
    ['POST', '/api/admin/laporan',                    [AdminController::class, 'apiLaporanBuat']],
    ['POST', '/api/admin/laporan/{id}/tinjau',        [AdminController::class, 'apiLaporanTinjau']],
    ['POST', '/api/admin/laporan/{id}/minta-info',    [AdminController::class, 'apiLaporanMintaInfo']],
    ['POST', '/api/admin/laporan/{id}/catatan',       [AdminController::class, 'apiLaporanCatatan']],
    ['POST', '/api/admin/laporan/{id}/selesai',       [AdminController::class, 'apiLaporanSelesai']],
    ['POST', '/api/admin/laporan/{id}/buka-kembali',  [AdminController::class, 'apiLaporanBukaKembali']],
    ['POST', '/api/admin/lampiran/{id}/tandai',       [AdminController::class, 'apiTandaiLampiran']],
    ['POST', '/api/admin/pesanan/{id}/transisi',      [AdminController::class, 'apiTransisiPesanan']],
    ['POST', '/api/admin/pengguna/{id}/tangguhkan',   [AdminController::class, 'apiTangguhkan']],
    ['POST', '/api/admin/pengguna/{id}/pulihkan',     [AdminController::class, 'apiPulihkan']],
    ['POST', '/api/admin/produk/{id}/sembunyikan',    [AdminController::class, 'apiSembunyikanProduk']],
    ['POST', '/api/admin/produk/{id}/tampilkan',      [AdminController::class, 'apiTampilkanProduk']],
    ['POST', '/api/admin/produk/{id}/hapus',          [AdminController::class, 'apiHapusProduk']],
    ['POST', '/api/admin/struktur/aktif',             [AdminController::class, 'apiStrukturAktif']],
    ['POST', '/api/admin/struktur/urutan',            [AdminController::class, 'apiStrukturUrutan']],

    // ---------- Fitur tambahan: keranjang, checkout, wishlist, toko, ulasan, notifikasi ----------
    ['GET',  '/keranjang',                            [KeranjangController::class, 'halaman']],
    ['POST', '/api/keranjang',                        [KeranjangController::class, 'apiTambah']],
    ['POST', '/api/keranjang/{id}/hapus',             [KeranjangController::class, 'apiHapus']],

    ['GET',  '/checkout',                             [CheckoutController::class, 'form']],
    ['GET',  '/checkout/{id}',                        [CheckoutController::class, 'hasil']],
    ['POST', '/api/checkout',                         [CheckoutController::class, 'apiBuat']],
    ['POST', '/api/pesanan/{id}/bayar-simulasi',      [CheckoutController::class, 'apiBayarSimulasi']],
    ['POST', '/api/pesanan/{id}/pengiriman',          [CheckoutController::class, 'apiPengiriman']],

    ['GET',  '/wishlist',                             [WishlistController::class, 'halaman']],
    ['POST', '/api/wishlist/{id}/toggle',             [WishlistController::class, 'apiToggle']],

    ['GET',  '/pesanan/{id}/ulasan',                  [UlasanController::class, 'form']],
    ['POST', '/api/pesanan/{id}/ulasan',              [UlasanController::class, 'apiBuat']],

    ['GET',  '/toko/{id}',                            [TokoController::class, 'halaman']],

    ['GET',  '/notifikasi',                           [NotifikasiController::class, 'halaman']],
    ['POST', '/api/notifikasi/{id}/baca',             [NotifikasiController::class, 'apiBaca']],
    ['POST', '/api/notifikasi/baca-semua',            [NotifikasiController::class, 'apiBacaSemua']],
];
