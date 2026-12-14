<?php
/**
 * Pusat notifikasi akun (fitur tambahan). Hanya menampilkan notifikasi milik sendiri.
 */

declare(strict_types=1);

final class NotifikasiController
{
    public function halaman(): void
    {
        $akun = Auth::wajibLogin();
        View::tampil('notifikasi/daftar', [
            'judul'     => 'Notifikasi',
            'menuAktif' => 'notifikasi',
            'akun'      => $akun,
            'notifikasi' => NotifikasiModel::milik((int) $akun['id']),
            'belumDibaca' => NotifikasiModel::jumlahBelumDibaca((int) $akun['id']),
        ]);
    }

    public function apiBaca(int $id): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibLogin();
        $n = Database::satu('SELECT tautan FROM notifikasi WHERE id = ? AND akun_id = ?', [$id, (int) $akun['id']]);
        if ($n === null) {
            throw new GagalException('Notifikasi tidak ditemukan.', 404);
        }
        NotifikasiModel::tandai($id, (int) $akun['id']);
        $tautan = $n['tautan'] !== null && str_starts_with((string) $n['tautan'], '/') ? $n['tautan'] : null;
        Response::sukses($tautan !== null ? ['alihkan' => url($tautan)] : null, 'Notifikasi ditandai sudah dibaca.');
    }

    public function apiBacaSemua(): void
    {
        Auth::wajibPost();
        $akun = Auth::wajibLogin();
        NotifikasiModel::tandaiSemua((int) $akun['id']);
        Response::sukses(null, 'Semua notifikasi ditandai sudah dibaca.');
    }
}
