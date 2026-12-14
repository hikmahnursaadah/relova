<?php
/**
 * Wishlist akun (fitur tambahan). Satu produk hanya tersimpan sekali.
 */

declare(strict_types=1);

final class WishlistController
{
    public function halaman(): void
    {
        $akun = Auth::wajibModeBeli();
        View::tampil('wishlist/daftar', [
            'judul'     => 'Wishlist',
            'menuAktif' => 'wishlist',
            'akun'      => $akun,
            'item'      => WishlistModel::item((int) $akun['id']),
        ]);
    }

    public function apiToggle(int $produkId): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibModeBeli();
        $tersimpan = WishlistModel::toggle((int) $akun['id'], $produkId);
        Response::sukses(
            ['tersimpan' => $tersimpan],
            $tersimpan ? 'Produk disimpan ke wishlist.' : 'Produk dihapus dari wishlist.'
        );
    }
}
