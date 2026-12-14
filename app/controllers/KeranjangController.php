<?php
/**
 * Keranjang belanja akun (fitur tambahan).
 * Keranjang disimpan di database, sehingga tetap ada saat pengguna masuk lagi.
 */

declare(strict_types=1);

final class KeranjangController
{
    public function halaman(): void
    {
        $akun = Auth::wajibModeBeli();
        View::tampil('keranjang/daftar', [
            'judul'     => 'Keranjang',
            'menuAktif' => 'keranjang',
            'akun'      => $akun,
            'item'      => KeranjangModel::item((int) $akun['id']),
        ]);
    }

    public function apiTambah(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibModeBeli();
        $v = new Validasi();
        $produkId = $v->bulat('produk_id', masukan('produk_id'), 'Produk', 1, PHP_INT_MAX);
        $v->hentikanJikaGagal();

        KeranjangModel::tambah((int) $akun['id'], $produkId);
        Response::sukses(null, 'Barang ditambahkan ke keranjang.');
    }

    public function apiHapus(int $produkId): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibModeBeli();
        KeranjangModel::hapus((int) $akun['id'], $produkId);
        Response::sukses(null, 'Barang dihapus dari keranjang.');
    }
}
