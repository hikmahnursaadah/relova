<?php
/**
 * Halaman toko publik milik Seller (fitur tambahan).
 * Menampilkan produk yang tampil di katalog, ringkasan penjualan, dan ulasan.
 */

declare(strict_types=1);

final class TokoController
{
    public function halaman(int $sellerId): void
    {
        $seller = TokoModel::profil($sellerId);
        if ($seller === null) {
            throw new GagalException('Toko tidak ditemukan.', 404);
        }
        $akun = Auth::akun();
        View::tampil('toko/toko', [
            'judul'      => 'Toko ' . $seller['nama'],
            'menuAktif'  => 'jelajahi',
            'seller'     => $seller,
            'produk'     => TokoModel::produk($sellerId),
            'ringkas'    => TokoModel::ringkasan($sellerId),
            'ulasan'     => UlasanModel::daftarSeller($sellerId),
            'akun'       => $akun,
        ]);
    }
}
