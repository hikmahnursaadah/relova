<?php
/**
 * Checkout multi-barang, pembayaran SIMULASI, dan data pengiriman (fitur tambahan).
 *
 * Checkout membuat satu pesanan per barang di dalam satu grup `checkout`.
 * Status pesanan tetap hanya berubah lewat PesananModel::jalankanTransisi().
 * Pembayaran di sini adalah simulasi dan tidak memproses uang sungguhan.
 */

declare(strict_types=1);

final class CheckoutController
{
    public function form(): void
    {
        $akun = Auth::wajibModeBeli();
        if (!Auth::teleponLengkap($akun)) {
            alihkan('/profil?lengkapi=telepon&kembali=' . rawurlencode('/checkout'));
        }
        $item = KeranjangModel::item((int) $akun['id']);
        if (KeranjangModel::siapCheckout((int) $akun['id']) === []) {
            alihkan('/keranjang');
        }
        View::tampil('checkout/form', [
            'judul'     => 'Checkout',
            'menuAktif' => 'keranjang',
            'akun'      => $akun,
            'item'      => $item,
            'kunci'     => bin2hex(random_bytes(16)),
        ]);
    }

    public function hasil(int $id): void
    {
        $akun = Auth::wajibPengguna();
        $c = CheckoutModel::detail($id, (int) $akun['id']);
        if ($c === null) {
            throw new GagalException('Checkout tidak ditemukan.', 404);
        }
        View::tampil('checkout/hasil', [
            'judul'     => 'Checkout ' . $c['kode'],
            'menuAktif' => 'pesanan',
            'c'         => $c,
        ]);
    }

    public function apiBuat(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibModeBeli();
        if (!Auth::teleponLengkap($akun)) {
            throw new GagalException('Lengkapi nomor telepon dan persetujuannya di Profil sebelum checkout.', 403);
        }

        $b = config('batas');
        $v = new Validasi();
        $kunci = $v->teks('idempotency_key', masukan('idempotency_key'), 'Kunci checkout', 16, 64);
        if ($kunci !== null && !preg_match('/^[a-f0-9]+$/i', $kunci)) {
            $v->tambah('idempotency_key', 'Kunci checkout tidak dikenal. Muat ulang halaman, lalu coba lagi.');
        }
        $data = [
            'nama_penerima'    => $v->teks('nama_penerima', masukan('nama_penerima'), 'Nama penerima', $b['nama_penerima']['min'], $b['nama_penerima']['maks']),
            'telepon_penerima' => $v->telepon('telepon_penerima', masukan('telepon_penerima')),
            'alamat'           => $v->teks('alamat', masukan('alamat'), 'Alamat', $b['alamat']['min'], $b['alamat']['maks']),
            'kota'             => $v->teks('kota', masukan('kota'), 'Kota', $b['kota']['min'], $b['kota']['maks']),
            'kode_pos'         => $v->teks('kode_pos', masukan('kode_pos'), 'Kode pos', $b['kode_pos']['min'], $b['kode_pos']['maks']),
            'metode_penyerahan' => $v->pilihan('metode_penyerahan', masukan('metode_penyerahan'), 'metode penyerahan', array_keys(daftar('metode_penyerahan'))),
            'metode_pembayaran' => $v->pilihan('metode_pembayaran', masukan('metode_pembayaran'), 'metode pembayaran', array_keys(daftar('metode_pembayaran'))),
            'catatan'          => $v->teks('catatan', masukan('catatan'), 'Catatan', 1, (int) config('batas.catatan_buyer_maks'), false),
            'idempotency_key'  => $kunci,
        ];
        $v->centang('setuju', masukan('setuju'), 'Centang pernyataan ini untuk melanjutkan.');
        $v->hentikanJikaGagal();

        $hasil = CheckoutModel::buat($akun, $data);
        Response::sukses(
            ['alihkan' => url('/checkout/' . $hasil['checkout_id'])],
            $hasil['baru']
                ? 'Checkout berhasil. Pesanan Anda sudah dikirim ke penjual.'
                : 'Checkout ini sudah pernah dibuat. Berikut ringkasannya.',
            201
        );
    }

    public function apiBayarSimulasi(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $tambahan = PesananTambahanModel::untuk($id);
        if ($tambahan['pembayaran'] === null) {
            throw new GagalException('Pesanan ini tidak memiliki pembayaran simulasi.', 404);
        }
        if ($tambahan['pembayaran']['metode'] === 'cod') {
            throw new GagalException('Pesanan ini memakai COD, jadi dibayar langsung saat barang diterima.', 409);
        }

        PesananTambahanModel::simulasiBayar($id, (int) $akun['id']);
        Response::sukses(null, 'Pembayaran SIMULASI ditandai sudah dibayar. Ini bukan pembayaran uang sungguhan.');
    }

    public function apiPengiriman(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $tambahan = PesananTambahanModel::untuk($id);
        if ($tambahan['checkout'] === null) {
            throw new GagalException('Pesanan ini tidak memiliki data pengiriman tambahan.', 409);
        }

        $b = config('batas');
        $v = new Validasi();
        $kurir = $v->teks('kurir', masukan('kurir'), 'Kurir', $b['kurir']['min'], $b['kurir']['maks']);
        $resi = $v->teks('nomor_resi', masukan('nomor_resi'), 'Nomor resi', $b['nomor_resi']['min'], $b['nomor_resi']['maks'], false);
        $v->hentikanJikaGagal();

        PesananTambahanModel::simpanPengiriman($id, (int) $akun['id'], (string) $kurir, $resi);
        Response::sukses(null, 'Data pengiriman tersimpan.');
    }
}
