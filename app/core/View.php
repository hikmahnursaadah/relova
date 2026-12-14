<?php
/**
 * Menampilkan view di dalam layout, dan menyediakan ikon SVG yang konsisten.
 *
 * Setiap view berada di views/<modul>/<nama>_view.php (BRD 10.1).
 * Semua data dari pengguna wajib dicetak lewat e() di dalam view.
 */

declare(strict_types=1);

final class View
{
    /**
     * @param string $view   Contoh: 'produk/produk' → views/produk/produk_view.php
     * @param string $layout 'utama' (Pengunjung dan Pengguna) atau 'admin'
     */
    public static function tampil(string $view, array $data = [], string $layout = 'utama', int $kodeHttp = 200): never
    {
        http_response_code($kodeHttp);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');

        $data['judul'] ??= 'Relova';
        $data['menuAktif'] ??= '';
        $data['skrip'] ??= [];

        $konten = self::render($view, $data);
        echo self::render('layout/' . $layout, $data + ['konten' => $konten]);
        exit;
    }

    /** Merender satu view menjadi teks tanpa layout. */
    public static function render(string $view, array $data = []): string
    {
        $file = config('path.views') . '/' . $view . '_view.php';
        if (!is_file($file)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    /** Warna pendukung untuk setiap status. Label teks selalu ikut tampil. */
    private const NADA = [
        'status_pesanan' => [
            'menunggu_konfirmasi' => 'perhatian', 'diterima' => 'proses', 'menunggu_persetujuan_pembatalan' => 'perhatian',
            'diproses' => 'proses', 'dikirim' => 'proses', 'menunggu_verifikasi_admin' => 'perhatian',
            'selesai' => 'berhasil', 'ditolak' => 'netral', 'dibatalkan' => 'netral', 'tidak_dapat_diverifikasi' => 'gagal',
        ],
        'siklus_produk' => [
            'tersedia' => 'berhasil', 'menunggu_konfirmasi' => 'perhatian', 'dipesan' => 'proses', 'terjual' => 'netral', 'dihapus' => 'netral',
        ],
        'visibilitas' => ['publik' => 'netral', 'disembunyikan' => 'perhatian'],
        'status_laporan' => [
            'menunggu_pemeriksaan' => 'perhatian', 'sedang_ditinjau' => 'proses', 'menunggu_informasi' => 'perhatian',
            'tuntas' => 'berhasil', 'ditutup' => 'netral',
        ],
        'status_akun' => ['aktif' => 'berhasil', 'ditangguhkan' => 'gagal'],
    ];

    /** Label status: teks + warna pendukung, misalnya View::status('status_pesanan', 'diproses'). */
    public static function status(string $daftar, string $nilai, ?string $teks = null): string
    {
        $nada = self::NADA[$daftar][$nilai] ?? 'netral';
        $teks ??= $daftar === 'status_akun' ? ucfirst($nilai) : label($daftar, $nilai);
        return '<span class="status status--' . $nada . '">' . e($teks) . '</span>';
    }

    /** Satu set ikon garis sederhana (24×24, stroke 1.6). */
    private const IKON = [
        'gantungan' => '<path d="M12 7.5a2 2 0 1 1 2-2"/><path d="M12 7.5v1.2L3.6 15a1.3 1.3 0 0 0 .8 2.4h15.2a1.3 1.3 0 0 0 .8-2.4L12 8.7"/>',
        'cari'      => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
        'profil'    => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20c1.2-3.6 4.1-5.4 7.5-5.4s6.3 1.8 7.5 5.4"/>',
        'panah'     => '<path d="m9 6 6 6-6 6"/>',
        'kembali'   => '<path d="m15 6-6 6 6 6"/>',
        'tambah'    => '<path d="M12 5v14M5 12h14"/>',
        'tutup'     => '<path d="M6 6l12 12M18 6 6 18"/>',
        'truk'      => '<path d="M3 6.5h10.5v9H3zM13.5 9.5h3.8l2.7 3v3h-6.5"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="16.5" cy="17.5" r="1.7"/>',
        'rumah'     => '<path d="M4 11.5 12 5l8 6.5M6.5 10v9.5h11V10"/><path d="M10 19.5v-5h4v5"/>',
        'kalender'  => '<rect x="4" y="5.5" width="16" height="14" rx="1.8"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
        'kunci'     => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8.5 10.5V7.5a3.5 3.5 0 0 1 7 0v3"/>',
        'garis-tiga'=> '<path d="M4 7h16M4 12h16M4 17h10"/>',
        'baju'      => '<path d="M9 4.5 4 7l1.8 4 2.2-1V20h8V10l2.2 1L20 7l-5-2.5a3 3 0 0 1-6 0Z"/>',
        'sepatu'    => '<path d="M3 16.5V9.8l4.2-1.3 2.2 2.3 4.6 2 5.2 1.2a2 2 0 0 1 1.8 2v.5ZM3 19h18"/>',
        'tas'       => '<path d="M5 8.5h14l-1.2 11.5H6.2Z"/><path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/>',
        'centang'   => '<path d="m5 12.5 4.2 4.2L19 7"/>',
        'info'      => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>',
        'peringatan'=> '<path d="M12 4 3 19.5h18L12 4z"/><path d="M12 10v4.5M12 17h.01"/>',
        'telepon'   => '<path d="M6.5 4h3l1.5 4-2 1.3a11 11 0 0 0 5.7 5.7L16 13l4 1.5v3A2.5 2.5 0 0 1 17.5 20 13.5 13.5 0 0 1 4 6.5 2.5 2.5 0 0 1 6.5 4z"/>',
        'bendera'   => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
        'mata'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
        'mata-tutup'=> '<path d="M3 3l18 18"/><path d="M10.6 6.1A9.7 9.7 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-3 3.6M6.4 7.6A15.7 15.7 0 0 0 2.5 12S6 18 12 18a9.5 9.5 0 0 0 4-.9"/>',
        'sampah'    => '<path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>',
        'foto'      => '<rect x="3.5" y="5.5" width="17" height="13" rx="1.5"/><circle cx="9" cy="10.5" r="1.8"/><path d="m4 17 5-4.5 4 3.5 3-2.5 4 3.5"/>',
        'label'     => '<path d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1 1 0 0 1 0 1.4l-6.9 6.9a1 1 0 0 1-1.4 0z"/><circle cx="8" cy="8" r="1.4"/>',
        'keluar'    => '<path d="M14 4.5H6a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h8"/><path d="M10 12h10m-3.5-3.5L20 12l-3.5 3.5"/>',
        'pensil'    => '<path d="M4.5 19.5h4L19 9a2.1 2.1 0 0 0-3-3L5.5 16.5z"/><path d="m14.5 7.5 3 3"/>',
        'grafik'    => '<path d="M4 4.5v15h16"/><path d="m7.5 14.5 3.5-4 3 2.5 4.5-6"/>',
        'jam'       => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'keranjang' => '<path d="M4 5h2l2.2 10.2a1.5 1.5 0 0 0 1.5 1.2h7.8a1.5 1.5 0 0 0 1.5-1.2L20.5 8H7"/><circle cx="10" cy="19.5" r="1.3"/><circle cx="17.5" cy="19.5" r="1.3"/>',
        'hati'      => '<path d="M12 20s-7.5-4.6-7.5-10A4.2 4.2 0 0 1 12 6.6 4.2 4.2 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z"/>',
        'lonceng'   => '<path d="M6 10a6 6 0 0 1 12 0c0 4 1.5 5.5 1.5 5.5h-15S6 14 6 10z"/><path d="M10 18.5a2 2 0 0 0 4 0"/>',
        'bintang'   => '<path d="m12 4 2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8z"/>',
        'uang'      => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.8"/><path d="M6.5 9.5h.01M17.5 14.5h.01"/>',
        'lokasi'    => '<path d="M12 21s-6.5-5.4-6.5-10.2A6.5 6.5 0 0 1 18.5 10.8C18.5 15.6 12 21 12 21z"/><circle cx="12" cy="10.5" r="2.3"/>',
    ];

    /**
     * @param string $label Teks untuk pembaca layar. Kosong = ikon dekoratif.
     */
    public static function ikon(string $nama, string $label = '', string $kelas = 'ikon'): string
    {
        $isi  = self::IKON[$nama] ?? self::IKON['info'];
        $aria = $label === '' ? 'aria-hidden="true"' : 'role="img" aria-label="' . e($label) . '"';
        return '<svg class="' . e($kelas) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" '
             . 'stroke-linecap="round" stroke-linejoin="round" focusable="false" ' . $aria . '>' . $isi . '</svg>';
    }
}
