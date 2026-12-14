<?php
/**
 * Daftar nilai tetap dan label bahasa Indonesianya.
 *
 * Kunci (kiri) sama persis dengan nilai ENUM di database.
 * Label (kanan) adalah teks yang tampil di layar.
 * Mengubah label cukup di sini; jangan mengubah kunci tanpa mengubah database.
 */

declare(strict_types=1);

return [
    // SKS 6.1 — urutan mengikuti alur normal.
    'status_pesanan' => [
        'menunggu_konfirmasi'             => 'Menunggu Konfirmasi',
        'diterima'                        => 'Diterima',
        'menunggu_persetujuan_pembatalan' => 'Menunggu Persetujuan Pembatalan',
        'diproses'                        => 'Diproses',
        'dikirim'                         => 'Dikirim / Siap Diserahkan',
        'menunggu_verifikasi_admin'       => 'Menunggu Verifikasi Admin',
        'selesai'                         => 'Selesai',
        'ditolak'                         => 'Ditolak',
        'dibatalkan'                      => 'Dibatalkan',
        'tidak_dapat_diverifikasi'        => 'Tidak Dapat Diverifikasi',
    ],

    // SKS 6.1 — pesanan aktif dan status akhir.
    'status_pesanan_aktif' => [
        'menunggu_konfirmasi',
        'diterima',
        'menunggu_persetujuan_pembatalan',
        'diproses',
        'dikirim',
        'menunggu_verifikasi_admin',
    ],
    'status_pesanan_akhir' => [
        'selesai',
        'ditolak',
        'dibatalkan',
        'tidak_dapat_diverifikasi',
    ],

    // SKS 6.6 — status saat nomor telepon pihak lawan boleh terlihat.
    'status_kontak_terbuka' => [
        'diterima',
        'menunggu_persetujuan_pembatalan',
        'diproses',
        'dikirim',
        'menunggu_verifikasi_admin',
    ],

    // SKS 5.1
    'siklus_produk' => [
        'tersedia'            => 'Tersedia',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'dipesan'             => 'Dipesan',
        'terjual'             => 'Terjual',
        'dihapus'             => 'Dihapus',
    ],

    // SKS 5.2
    'visibilitas' => [
        'publik'        => 'Publik',
        'disembunyikan' => 'Disembunyikan',
    ],

    // SKS 5.3
    'sumber_sembunyi' => [
        'seller'           => 'Disembunyikan oleh Seller',
        'moderasi_admin'   => 'Moderasi Admin',
        'pembatalan_admin' => 'Pembatalan oleh Admin',
        'penangguhan'      => 'Penangguhan akun',
    ],

    // SKS 4.3
    'kondisi' => [
        'seperti_baru' => 'Seperti Baru',
        'sangat_baik'  => 'Sangat Baik',
        'baik'         => 'Baik',
        'cukup_baik'   => 'Cukup Baik',
    ],
    'kondisi_arti' => [
        'seperti_baru' => 'Hampir tidak ada tanda pemakaian',
        'sangat_baik'  => 'Pernah dipakai, masih terawat',
        'baik'         => 'Ada tanda pemakaian ringan, dijelaskan Seller',
        'cukup_baik'   => 'Ada kekurangan ringan, dijelaskan secara jujur',
    ],

    // SKS 6.3
    'metode_penyerahan' => [
        'pengiriman'            => 'Pengiriman',
        'serah_terima_langsung' => 'Serah Terima Langsung',
    ],

    // Fitur tambahan: pembayaran SIMULASI (tidak memproses uang sungguhan).
    'metode_pembayaran' => [
        'transfer_bank' => 'Transfer Bank (Simulasi)',
        'e_wallet'      => 'E-Wallet (Simulasi)',
        'cod'           => 'Bayar di Tempat (COD)',
    ],
    'status_pembayaran' => [
        'menunggu' => 'Menunggu Pembayaran',
        'dibayar'  => 'Sudah Dibayar (Simulasi)',
        'batal'    => 'Dibatalkan',
    ],
    'status_pengiriman' => [
        'menunggu' => 'Menunggu',
        'dikirim'  => 'Dikirim',
        'diterima' => 'Diterima',
    ],
    'jenis_notifikasi' => [
        'pesanan_baru'    => 'Pesanan Baru',
        'status_pesanan'  => 'Status Pesanan',
        'pembayaran'      => 'Pembayaran',
        'pengiriman'      => 'Pengiriman',
        'ulasan'          => 'Ulasan',
    ],

    // SKS 15.3
    'alasan_pembatalan' => [
        'tidak_sepakat_pembayaran' => 'Tidak sepakat metode pembayaran',
        'tidak_sepakat_penyerahan' => 'Tidak sepakat metode atau lokasi penyerahan',
        'tidak_sepakat_ongkir'     => 'Tidak sepakat ongkos kirim',
        'buyer_berubah_pikiran'    => 'Buyer berubah pikiran',
        'barang_rusak_hilang'      => 'Barang rusak atau hilang sebelum diserahkan',
        'lainnya'                  => 'Lainnya',
    ],

    'hasil_pengajuan' => [
        'menunggu'       => 'Menunggu jawaban',
        'disetujui'      => 'Disetujui',
        'ditolak'        => 'Ditolak',
        'ditarik'        => 'Ditarik pengaju',
        'diakhiri_admin' => 'Diakhiri karena keputusan Admin',
    ],

    // SKS 15.4
    'alasan_penangguhan' => [
        'penipuan'                  => 'Penipuan atau dugaan kuat penipuan',
        'barang_palsu'              => 'Menjual barang palsu atau tiruan',
        'di_luar_kategori'          => 'Berulang kali menjual barang di luar kategori Relova',
        'informasi_menyesatkan'     => 'Berulang kali memberi informasi produk yang menyesatkan',
        'tidak_menjalankan_pesanan' => 'Berulang kali menerima pesanan tetapi tidak menjalankannya',
        'perilaku_kasar'            => 'Perilaku kasar atau pelecehan terhadap pengguna lain',
        'data_palsu'                => 'Data akun palsu',
        'lainnya'                   => 'Lainnya',
    ],

    // SKS 8.2
    'kategori_laporan' => [
        'masalah_pesanan'               => 'Masalah Pesanan',
        'penerimaan_belum_dikonfirmasi' => 'Penerimaan Belum Dikonfirmasi',
        'koreksi_pesanan'               => 'Koreksi Data atau Status Pesanan',
        'masalah_produk'                => 'Masalah Produk',
        'masalah_seller'                => 'Masalah Seller',
        'masalah_buyer'                 => 'Masalah Buyer',
        'dugaan_penipuan'               => 'Dugaan Penipuan',
        'pelanggaran_aturan'            => 'Pelanggaran Aturan',
        'lainnya'                       => 'Lainnya',
    ],

    // SKS 8.5
    'status_laporan' => [
        'menunggu_pemeriksaan' => 'Menunggu Pemeriksaan',
        'sedang_ditinjau'      => 'Sedang Ditinjau',
        'menunggu_informasi'   => 'Menunggu Informasi',
        'tuntas'               => 'Tuntas',
        'ditutup'              => 'Ditutup',
    ],

    'hasil_laporan' => [
        'dikonfirmasi_buyer'       => 'Dikonfirmasi Buyer',
        'terbukti_diterima'        => 'Terbukti diterima',
        'dibatalkan'               => 'Dibatalkan',
        'tidak_dapat_diverifikasi' => 'Tidak dapat diverifikasi',
    ],

    // SKS 4.1 — aturan ukuran label per tipe.
    'jenis_label' => [
        'label'     => 'Ukuran label atau "Tanpa Label Ukuran"',
        'eu'        => 'Ukuran sepatu EU',
        'tidak_ada' => 'Tidak ada ukuran label',
    ],
];
