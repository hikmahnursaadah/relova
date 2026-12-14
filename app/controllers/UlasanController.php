<?php
/**
 * Ulasan pembeli (fitur tambahan).
 * Hanya pesanan Selesai milik pembeli yang belum diulas yang bisa diberi ulasan.
 */

declare(strict_types=1);

final class UlasanController
{
    public function form(int $pesananId): void
    {
        $akun = Auth::wajibPengguna();
        Auth::aturMode(Auth::MODE_BELI);
        $p = UlasanModel::bisaUlas($pesananId, (int) $akun['id']);
        if ($p === null) {
            alihkan('/pesanan/' . $pesananId);
        }
        View::tampil('ulasan/form', [
            'judul'     => 'Beri Ulasan',
            'menuAktif' => 'riwayat-pesanan',
            'p'         => $p,
        ]);
    }

    public function apiBuat(int $pesananId): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibPengguna();
        $v = new Validasi();
        $rating = $v->bulat('rating', masukan('rating'), 'Nilai ulasan', 1, 5);
        $b = config('batas.komentar_ulasan');
        $komentar = $v->teks('komentar', masukan('komentar'), 'Komentar', $b['min'], $b['maks'], false);
        $v->hentikanJikaGagal();

        UlasanModel::buat($akun, $pesananId, (int) $rating, $komentar);
        Response::sukses(
            ['alihkan' => url('/pesanan/' . $pesananId)],
            'Terima kasih, ulasan Anda tersimpan.'
        );
    }
}
