# Laporan Status Kebutuhan Relova
Disusun dari BRD v1.1 (76 FR, 24 BRL, 10 NFR) dan SKS Final v1.

## Apa yang sudah dan belum dijalankan

**Sudah dijalankan di lingkungan pengembangan:**

- `php -l` untuk semua file PHP: tanpa galat sintaks.
- `node --check` untuk semua file JavaScript.
- Pemeriksaan statis: setiap pemanggilan `Kelas::method()`, setiap route, setiap view, setiap `label()`/`config()` yang dirujuk memang ada.
- 61 kasus render view dengan data tiruan (semua status pesanan × Buyer/Seller/Admin, laporan, halaman Admin): tanpa galat PHP.
- Server PHP bawaan: halaman tanpa database (Tentang, Aturan, Bantuan, Masuk, Daftar) tampil 200; alamat tak dikenal 404; GET ke API POST 405; POST tanpa token 419; halaman yang butuh login dialihkan ke Masuk.
- Tangkapan layar halaman Detail Pesanan, Detail Laporan Admin, Struktur Produk, dan form pesan (lebar 390 dan 1280 px).

**Belum dijalankan:** lingkungan pengembangan tidak punya server MySQL dan Apache. Karena itu `database/schema.sql`, `.htaccess`, semua query, trigger, transaksi, unggah foto, dan ke-19 UAT **belum pernah dijalankan**. Status "Dibangun" di bawah berarti kodenya ada dan lolos pemeriksaan di atas, bukan berarti sudah teruji. Jalankan `docs/UAT.md` di Laragon untuk membuktikannya.

## Keputusan pelaksanaan yang perlu Anda ketahui

- **Perubahan NFR-08 dan arah desain (atas permintaan):** halaman Pengguna kini memakai GSAP + ScrollTrigger dan Lenis, judul muncul per kata, kartu masuk dan miring saat hover. Palet terakhir: latar #FAF7F6, pasir #E3DED7, batu #CBCAC7, teks #333333, aksen biru laut #285570 (sesuai referensi pemilik proyek). Font diganti menjadi Lexend (judul) + Nunito Sans (teks), dimuat dari Google Fonts. Halaman Profil didesain ulang dengan tata letak editorial dua kolom dan isian bergaris bawah. Daftar pesanan memakai tab status, kartu pesanan dengan tahap mini, dan Detail Pesanan punya Peta Pesanan bertahap. Tab status hanya menyaring tampilan; menu Pesanan Saya dan Riwayat Pesanan tetap terpisah sesuai SKS 11.2. Beranda memakai hero layar penuh (kolom foto produk bergerak, judul di tengah, pintasan kategori, angka nyata dari katalog). Filter Jelajahi kini berupa bar Saring di bawah kotak pencarian: Kategori, Kondisi, Harga, Ukuran label, Ukuran aktual, dan Urutkan tampil sebagai tombol pil kecil; isiannya muncul melayang saat diklik (lembar bawah di HP), sehingga katalog memakai lebar penuh. Navbar Pengguna kini berbentuk pil berbahan kaca (gaya Liquid Glass: latar di belakangnya diburamkan, tepi bercahaya, kilau mengikuti kursor, efek riak hanya di browser Chromium seperti Chrome/Edge) berisi logo, menu, dan tombol garis tiga; menu ditutup kain beresleting mendatar, dan saat tombol diklik kepala resleting ditarik dari kanan ke kiri sampai menu terlihat (tombol × menutupnya lagi). Di layar ≤ 960 px menu turun di bawah pil tanpa animasi resleting. Panel akun di sisi kiri (Profil dan daftar pesanan) dihapus atas permintaan karena mengganggu; navigasi cukup lewat navbar. Laporan dipindah ke halaman Profil. Menu Laporan dan tombol Pindah Mode juga tidak lagi tampil di navbar (atas permintaan); keduanya ada di Profil, dan ikon profil di navbar diberi titik bila ada laporan yang perlu ditanggapi. Ini menyimpang dari FR-AKN-06 dan daftar menu SKS 11.2, jadi catat sebagai revisi. Halaman penjual didesain ulang sesuai referensi pemilik proyek (tetap memakai palet web): Produk Saya memakai kartu angka (Total, Tampil di katalog, Dalam pesanan, Terjual), tab saring, pencarian cepat, dan tabel dengan tombol ikon Ubah/Sembunyikan/Hapus; Tambah/Ubah Produk memakai dua kolom (Foto, Status, Detail di kiri; Umum, Harga & kondisi, Ukuran di kanan) dengan tombol Batal/Simpan di atas; Pesanan Masuk memakai tabel dan panel ringkas di kanan (semua tindakan tetap di Detail Pesanan); Riwayat Penjualan memakai kartu angka, grafik pendapatan per bulan dari pesanan selesai (3/6/12 bulan), dan tabel transaksi. Pencarian dan grafik hanya menampilkan data yang sudah ada; tidak ada data atau aturan baru. Panel Admin juga didesain ulang sesuai referensi pemilik proyek: bilah atas navy, kepala halaman dengan ilustrasi SVG, Dasbor berisi sapaan, kartu angka (pengguna, pesanan, produk, nilai pesanan selesai), grafik pesanan selesai per bulan, aktivitas terbaru, ringkasan laporan, dan antrean terlama; Produk tampil sebagai kartu bergambar; Kategori punya kartu ringkas per kategori; Pengguna, Pesanan, Laporan, dan Riwayat Aktivitas memakai kartu, tabel, dan linimasa yang lebih rapi. Halaman Laporan Admin tetap antrean laporan masalah (bukan laporan penjualan seperti di referensi), dan tombol Tambah Pengguna/Produk/Kategori serta Export di referensi tidak dibuat karena di luar ruang lingkup. Halaman Masuk dan Daftar memakai kartu kaca (Liquid Glass) di atas latar warna (gradien navy-biru laut, tanpa gambar). Di layar lebar kartunya dua kolom: sisi kiri berisi pengenalan singkat Relova, sisi kanan form; di HP hanya form. Kolom password punya tombol mata untuk menampilkan password. Halaman Pesan barang memakai gaya butik terinspirasi Aesop (latar krem, garis tipis, langkah bernomor 01–03, pilihan metode penyerahan berupa baris besar, tombol arang penuh, ringkasan pesanan di kolom kanan, dan pita informasi di bawah); isian dan aturannya tidak berubah. Halaman pesan barang kini memakai tampilan Checkout bergaya priloved (hijau sage, file views/pesanan/checkout_view.php dan assets/css/priloved.css); karena Relova tidak menyimpan alamat dan tidak memproses pembayaran, kartu Alamat diganti Data Pemesan, kartu Kurir diganti Metode Penyerahan, dan pembayaran hanya ditulis sebagai keterangan. Halaman Masuk juga memakai satu warna hijau sage. Bug klik di Produk Saya diperbaiki: bilah navbar selebar layar menangkap klik di area transparannya, sekarang hanya pilnya yang bisa diklik. Opsi "Remember me" pada referensi tidak dibuat karena mengubah cara sesi login bekerja (di luar ruang lingkup). Jika BRD/SKS dinilai, catat perubahan ini sebagai revisi.

- Satu laporan aktif per kategori per pesanan berlaku untuk kedua pihak. Jika Buyer sudah membuka "Masalah Pesanan", Seller tidak bisa membuka kategori yang sama untuk pesanan itu; Seller menanggapi di laporan yang ada.
- Tindakan Admin berbasis laporan (ubah status pesanan, hapus produk, tangguhkan/pulihkan) hanya bisa dari laporan berstatus **Sedang Ditinjau**, sesuai alur status SKS 8.5.
- Menyembunyikan dan memublikasikan kembali produk oleh Admin tidak wajib laporan (SKS 8.1), tetapi alasan tetap wajib dan tercatat.
- Saat Pengguna menjawab permintaan informasi, status laporan **tidak** berubah otomatis (SKS 8.5: hanya Admin yang mengubah status). Penanda "Perlu tanggapan Anda" hilang; Admin menekan "Lanjutkan tanpa menunggu jawaban" / "Mulai tinjau".
- Pesanan aktif milik akun yang ditangguhkan bisa dibatalkan Admin (transisi 5 atau 17) langsung dari laporan penangguhan, walaupun laporan itu tidak merujuk pesanannya (SKS 3.6).
- Pemulihan akun tidak memublikasikan produk; Admin memublikasikan satu per satu (SKS 3.6).
- Admin boleh menghapus produk Tersedia atau Terjual (tidak punya pesanan aktif), sesuai SKS 5.4.
- Laporan buatan Admin langsung berstatus Sedang Ditinjau.
- Untuk kategori "Koreksi Data atau Status Pesanan", pihak lain pesanan dicatat sebagai terlapor tetapi ditampilkan sebagai "Pihak lain".
- Nama Admin tidak ditampilkan kepada Pengguna di utas laporan; Pengguna melihat "Admin".
- Kategori "Penerimaan Belum Dikonfirmasi" tidak tampil sama sekali sebelum batas 7/3 hari (UAT-13). Kategori yang sudah punya laporan aktif tampil nonaktif dengan alasannya.
- `max_file_uploads` disarankan 50, bukan 30, agar unggahan 31 foto sampai ke server dan ditolak dengan pesan (UAT-05).
- File font Lexend/Nunito Sans tidak disertakan (tidak tersedia offline di lingkungan pengembangan). Letakkan sesuai README langkah 6.

## Kebutuhan fungsional (76)

| Kode | Kebutuhan | Status | Lokasi utama |
|---|---|---|---|
| FR-AKN-01 | Menyediakan registrasi dengan nama, email, dan password, tanpa pilihan role | Dibangun, belum diuji di MySQL | AkunController::apiDaftar, views/akun/daftar |
| FR-AKN-02 | Menolak email yang sudah terdaftar atau formatnya salah | Dibangun, belum diuji di MySQL | AkunController::apiDaftar, AkunModel::emailTerpakai, UNIQUE email |
| FR-AKN-03 | Menyediakan satu halaman login (email dan password) untuk semua role, lalu mengarahkan Pengguna ke Mode Beli dan Admin ke Dasbor Admin | Dibangun, belum diuji di MySQL | AkunController::apiMasuk, Auth::masuk |
| FR-AKN-04 | Menolak login akun yang ditangguhkan dan menampilkan alasannya | Dibangun, belum diuji di MySQL | AkunController::apiMasuk, AkunModel::penangguhanAktif |
| FR-AKN-05 | Menyediakan logout di menu Profil | Dibangun, belum diuji di MySQL | Menu Profil di layout, AkunController::apiKeluar |
| FR-AKN-06 | Menyediakan tombol pindah Mode Beli/Mode Jual di navigasi dan Profil, tanpa login ulang | Dibangun, belum diuji di MySQL | Hanya di Profil (tombol di navbar dihapus atas permintaan; catat sebagai revisi), AkunController::apiMode |
| FR-AKN-07 | Menyediakan satu halaman Profil untuk melihat dan mengubah nama, foto profil, nomor telepon, dan password | Dibangun, belum diuji di MySQL | views/akun/profil, AkunController::apiProfil/apiPassword |
| FR-AKN-08 | Meminta nomor telepon dan persetujuan berbagi nomor sebelum Pengguna memesan atau mengunggah produk, beserta penjelasan penggunaan nomor | Dibangun, belum diuji di MySQL | Auth::teleponLengkap, alihkan ke /profil?lengkapi=telepon |
| FR-AKN-09 | Memvalidasi nomor telepon dengan format internasional (diawali + dan kode negara, 8–15 digit) | Dibangun, belum diuji di MySQL | Validasi::telepon, CHECK chk_akun_telepon |
| FR-AKN-10 | Menampilkan peringatan saat Pengguna yang punya pesanan aktif mengganti nomor telepon | Dibangun, belum diuji di MySQL | views/akun/profil (AkunModel::jumlahPesananAktif) |
| FR-AKN-11 | Menyimpan password dalam bentuk hash dan menjaga login dengan session | Dibangun, belum diuji di MySQL | password_hash, session_regenerate_id (Auth::masuk) |
| FR-KAT-01 | Menampilkan Beranda berisi produk terbaru dan daftar kategori | Dibangun, belum diuji di MySQL | ProdukController::beranda |
| FR-KAT-02 | Menampilkan di Beranda, Jelajahi, dan hasil pencarian hanya produk yang Tersedia dan Publik | Dibangun, belum diuji di MySQL | ProdukModel::syaratKatalog |
| FR-KAT-03 | Menyediakan pencarian berdasarkan nama produk | Dibangun, belum diuji di MySQL | Jelajahi q (LIKE dengan escape) |
| FR-KAT-04 | Menyediakan filter kategori/jenis/tipe, kondisi, dan rentang harga | Dibangun, belum diuji di MySQL | Jelajahi cakupan/kondisi/harga |
| FR-KAT-05 | Menyediakan filter ukuran label (centang) dan filter pengukuran aktual (rentang cm) yang muncul setelah Tipe dipilih | Dibangun, belum diuji di MySQL | ProdukModel::opsiLabel, filter ukuran[...] |
| FR-KAT-06 | Menyediakan pengurutan harga termurah, termahal, dan terbaru | Dibangun, belum diuji di MySQL | ProdukModel::URUTAN |
| FR-KAT-07 | Menampilkan detail produk: nama, foto, harga, kategori sampai Tipe, ukuran label, pengukuran aktual, kondisi, deskripsi, dan nama Seller, tanpa nomor telepon | Dibangun, belum diuji di MySQL | views/produk/produk |
| FR-KAT-08 | Mengarahkan Pengunjung yang menekan "Pesan" ke halaman Login atau Daftar | Dibangun, belum diuji di MySQL | Tombol "Masuk untuk memesan" |
| FR-KAT-09 | Menonaktifkan tombol "Pesan" pada produk milik Pengguna sendiri | Dibangun, belum diuji di MySQL | Tombol nonaktif di produk_view |
| FR-KAT-10 | Membatasi halaman produk yang tidak Tersedia + Publik hanya untuk Seller pemilik dan Admin | Dibangun, belum diuji di MySQL | ProdukModel::bolehDilihat |
| FR-PRD-01 | Menyediakan form Tambah Produk dengan semua informasi wajib dan batas panjang teks serta harga | Dibangun, belum diuji di MySQL | views/produk/form, ProdukController::ambilInput |
| FR-PRD-02 | Menampilkan kolom ukuran sesuai Tipe yang dipilih dan mewajibkan semua kolom yang tampil | Dibangun, belum diuji di MySQL | produk-form.js + ambilInput (kolom Tipe wajib) |
| FR-PRD-03 | Menyediakan pilihan "Tanpa Label Ukuran" untuk barang tanpa label, dan ukuran EU untuk sepatu | Dibangun, belum diuji di MySQL | Tanpa Label Ukuran / ukuran EU |
| FR-PRD-04 | Menerima 1–30 foto berformat JPG, PNG, atau WEBP, masing-masing maksimal 2 MB | Dibangun, belum diuji di MySQL | Upload::periksa (MIME asli), batas 1–30 |
| FR-PRD-05 | Menetapkan stok otomatis 1 | Dibangun, belum diuji di MySQL | Kolom stok + CHECK stok = 1 |
| FR-PRD-06 | Langsung menampilkan produk di katalog setelah disimpan, tanpa persetujuan Admin | Dibangun, belum diuji di MySQL | ProdukModel::buat (langsung Publik) |
| FR-PRD-07 | Menampilkan di Produk Saya semua produk milik Seller beserta siklus hidup dan visibilitasnya | Dibangun, belum diuji di MySQL | views/produk/produk_saya |
| FR-PRD-08 | Mengizinkan edit hanya untuk produk Tersedia | Dibangun, belum diuji di MySQL | ProdukModel::ubah (FOR UPDATE, siklus Tersedia) |
| FR-PRD-09 | Mengizinkan Seller menyembunyikan produk Tersedia + Publik dan memublikasikan kembali produk yang ia sembunyikan sendiri | Dibangun, belum diuji di MySQL | ProdukModel::sembunyikanOlehSeller/tampilkanOlehSeller |
| FR-PRD-10 | Mengizinkan hapus hanya untuk produk Tersedia | Dibangun, belum diuji di MySQL | ProdukModel::hapusOlehSeller (hapus lunak) |
| FR-PRD-11 | Menolak tindakan Seller di luar 4.4, misalnya memublikasikan produk yang disembunyikan Admin | Dibangun, belum diuji di MySQL | Sumber Admin tidak bisa dibuka Seller |
| FR-PSN-01 | Mengizinkan pembuatan pesanan hanya jika semua syarat 6.3 terpenuhi | Dibangun, belum diuji di MySQL | PesananModel::buat |
| FR-PSN-02 | Menyediakan form Buat Pesanan: data produk dan nomor Buyer terisi otomatis, metode penyerahan wajib, catatan opsional dengan peringatan, centang persetujuan aturan | Dibangun, belum diuji di MySQL | views/pesanan/form |
| FR-PSN-03 | Menjamin di backend hanya ada satu pesanan aktif per produk, termasuk saat dua Buyer memesan bersamaan | Dibangun, belum diuji di MySQL | FOR UPDATE + UNIQUE produk_aktif |
| FR-PSN-04 | Menolak pesanan untuk produk milik sendiri tanpa membuat data pesanan | Dibangun, belum diuji di MySQL | PesananModel::buat (403 sebelum INSERT) |
| FR-PSN-05 | Menyimpan snapshot pesanan yang tidak berubah | Dibangun, belum diuji di MySQL | pesanan_snapshot(+_ukuran, +_foto), trigger |
| FR-PSN-06 | Menampilkan kepada Seller, sebelum ia memutuskan: nama Buyer, produk, harga, metode penyerahan, dan catatan, tanpa nomor telepon | Dibangun, belum diuji di MySQL | views/pesanan/detail (Seller) |
| FR-PSN-07 | Menyediakan tombol Terima dan Tolak untuk pesanan Menunggu Konfirmasi | Dibangun, belum diuji di MySQL | Transisi 2 dan 3 |
| FR-PSN-08 | Menyediakan tombol Batalkan bagi Buyer hanya saat Menunggu Konfirmasi | Dibangun, belum diuji di MySQL | Transisi 4 |
| FR-PSN-09 | Mengizinkan Seller memajukan status hanya berurutan: Diterima → Diproses → Dikirim / Siap Diserahkan | Dibangun, belum diuji di MySQL | Transisi 6 dan 7 |
| FR-PSN-10 | Menyediakan pembatalan bersama pada status Diterima dan Diproses: ajukan dengan alasan, setujui, tolak, atau tarik, tanpa batas waktu | Dibangun, belum diuji di MySQL | Transisi 8, 9, 10 |
| FR-PSN-11 | Menyediakan tombol konfirmasi penerimaan bagi Buyer saat status Dikirim / Siap Diserahkan atau Menunggu Verifikasi Admin | Dibangun, belum diuji di MySQL | Transisi 11 dan 13 |
| FR-PSN-12 | Mengubah status menjadi Menunggu Verifikasi Admin saat Seller membuat laporan "Penerimaan Belum Dikonfirmasi" | Dibangun, belum diuji di MySQL | LaporanModel::buat → transisi 12 |
| FR-PSN-13 | Menampilkan nomor telepon pihak lawan hanya pada status yang diizinkan | Dibangun, belum diuji di MySQL | PesananModel::detailUntuk (status_kontak_terbuka) |
| FR-PSN-14 | Mengubah siklus hidup dan visibilitas produk sesuai efek setiap transisi | Dibangun, belum diuji di MySQL | Kolom siklus/sembunyi di PesananModel::TRANSISI |
| FR-PSN-15 | Mencatat riwayat setiap perubahan status: sebelum, sesudah, pelaku, waktu, alasan | Dibangun, belum diuji di MySQL | riwayat_status_pesanan (trigger hanya-tambah) |
| FR-PSN-16 | Menolak transisi di luar tabel 6.2 dan transisi yang tidak sesuai status terakhir | Dibangun, belum diuji di MySQL | jalankanTransisi: status asal + aktor |
| FR-PSN-17 | Menampilkan pesanan di Pesanan Saya, Riwayat Pesanan, Pesanan Masuk, atau Riwayat Penjualan sesuai statusnya | Dibangun, belum diuji di MySQL | PesananModel::daftarUntuk |
| FR-PSN-18 | Menampilkan penanda "Perlu tanggapan Anda" pada pesanan yang menunggu tindakan Pengguna | Dibangun, belum diuji di MySQL | PesananModel::perluTanggapan / jumlahPerluTanggapan |
| FR-LAP-01 | Menyediakan tombol "Laporkan" di Detail Pesanan dan halaman produk, serta laporan kategori "Lainnya" dari menu Laporan | Dibangun, belum diuji di MySQL | Tombol Laporkan di Detail Pesanan dan halaman produk; menu Laporan |
| FR-LAP-02 | Mengisi rujukan dan pihak terlapor secara otomatis, tanpa fitur pencarian pengguna | Dibangun, belum diuji di MySQL | LaporanModel::buat (terlapor otomatis) |
| FR-LAP-03 | Menampilkan hanya kategori yang sesuai peran dan halaman asal laporan | Dibangun, belum diuji di MySQL | LaporanModel::pilihanKategori |
| FR-LAP-04 | Menampilkan kategori "Penerimaan Belum Dikonfirmasi" hanya setelah 7 hari (Pengiriman) atau 3 hari (Serah Terima Langsung) | Dibangun, belum diuji di MySQL | LaporanModel::alasanVerifikasiBelumBisa |
| FR-LAP-05 | Menampilkan peringatan larangan bukti pembayaran dan meminta centang persetujuan sebelum lampiran dikirim | Dibangun, belum diuji di MySQL | views/laporan/lampiran + LaporanController::periksaFoto |
| FR-LAP-06 | Menerima maksimal 5 foto per laporan atau tanggapan, masing-masing maksimal 2 MB | Dibangun, belum diuji di MySQL | Batas 5 foto per kiriman |
| FR-LAP-07 | Mengizinkan pelapor, pihak terlapor, dan Admin menanggapi laporan dengan teks dan foto | Dibangun, belum diuji di MySQL | LaporanModel::tanggapi, utas_view |
| FR-LAP-08 | Menyembunyikan identitas pelapor dari pihak terlapor untuk laporan produk | Dibangun, belum diuji di MySQL | KATEGORI_ANONIM di LaporanModel::detailUntuk |
| FR-LAP-09 | Menolak edit dan hapus tanggapan, serta menolak tanggapan baru pada laporan Tuntas atau Ditutup | Dibangun, belum diuji di MySQL | Trigger laporan_tanggapan + cek status |
| FR-LAP-10 | Menyediakan menu Laporan dengan tab "Laporan Saya" dan "Melibatkan Saya", beserta penanda "Perlu tanggapan Anda" | Dibangun, belum diuji di MySQL | views/laporan/daftar (dua tab + penanda) |
| FR-ADM-01 | Menampilkan Dasbor Admin berisi total pengguna, produk, pesanan, pesanan aktif, pesanan Selesai, jumlah laporan per status, dan jumlah laporan yang melewati batas waktu | Dibangun, belum diuji di MySQL | AdminModel::ringkasan |
| FR-ADM-02 | Menyediakan daftar, pencarian, dan detail pengguna beserta produknya | Dibangun, belum diuji di MySQL | AdminController::pengguna/detailPengguna |
| FR-ADM-03 | Menyediakan penangguhan dan pemulihan akun lewat laporan, dengan alasan dari daftar 15.4 | Dibangun, belum diuji di MySQL | AdminModel::tangguhkan/pulihkan |
| FR-ADM-04 | Menyembunyikan otomatis produk Tersedia + Publik milik akun yang ditangguhkan, dan menampilkan semua pesanan aktifnya untuk ditinjau | Dibangun, belum diuji di MySQL | Produk Tersedia+Publik disembunyikan; pesanan aktif ditampilkan di laporan dan Detail Pengguna |
| FR-ADM-05 | Menyediakan daftar, pencarian, filter, dan pemeriksaan produk; menyembunyikan dan memublikasikan kembali; menghapus produk tanpa pesanan aktif | Dibangun, belum diuji di MySQL | AdminModel::sembunyikanProduk/tampilkanProduk/hapusProduk |
| FR-ADM-06 | Menyediakan aktif/nonaktif Kategori, Jenis, dan Tipe serta urutan tampilnya, dengan peringatan jika Tipe masih dipakai produk Tersedia | Dibangun, belum diuji di MySQL | views/admin/kategori |
| FR-ADM-07 | Menyediakan daftar semua pesanan dan riwayat statusnya, serta transisi Admin (no. 5, 14–19) yang hanya bisa dijalankan dari laporan dengan alasan | Dibangun, belum diuji di MySQL | AdminModel::transisiPesanan |
| FR-ADM-08 | Menyediakan pengelolaan laporan: ubah status, minta informasi, tulis catatan dan hasil, buka kembali | Dibangun, belum diuji di MySQL | LaporanModel::mulaiTinjau/mintaInfo/catatan/selesaikan/bukaKembali |
| FR-ADM-09 | Memberi penanda "Melewati Batas Waktu" pada laporan yang belum ditinjau setelah 48 jam dan menaruhnya paling atas | Dibangun, belum diuji di MySQL | LaporanModel::lewatBatas, urutan antrean |
| FR-ADM-10 | Menyediakan penanda "Tidak Relevan" dan pembatasan akses pada lampiran | Dibangun, belum diuji di MySQL | LaporanModel::tandaiLampiran |
| FR-ADM-11 | Mencatat setiap tindakan Admin di Riwayat Aktivitas yang tidak bisa diedit atau dihapus | Dibangun, belum diuji di MySQL | AktivitasAdminModel (trigger hanya-tambah) |
| FR-ADM-12 | Memberi tanda "Konflik Kepentingan" dan memblokir tindakan Admin pada kasus yang melibatkan akun pribadinya | Dibangun, belum diuji di MySQL | LaporanModel::adaKonflikUntuk, konflik_kepentingan |
| FR-NAV-01 | Menampilkan menu navigasi sesuai role dan mode: Pengunjung, Mode Beli, Mode Jual, Admin | Dibangun, belum diuji di MySQL | Navigasi::menuUtama/menuAdmin |
| FR-NAV-02 | Menyediakan halaman statis Tentang Relova, Aturan Platform, dan Bantuan/FAQ untuk semua pengunjung dan pengguna | Dibangun, belum diuji di MySQL | HalamanController |
| FR-NAV-03 | Menampilkan Dasbor Penjual berisi jumlah produk per siklus hidup, jumlah pesanan aktif per status, dan jumlah produk Terjual | Dibangun, belum diuji di MySQL | views/produk/dasbor |
| FR-NAV-04 | Memakai bahasa Indonesia untuk semua nama menu | Dibangun, belum diuji di MySQL | Semua label di app/config/daftar.php dan view |

## Aturan bisnis (24)

| Kode | Kebutuhan | Status | Lokasi utama |
|---|---|---|---|
| BRL-01 | Buyer dan Seller adalah peran dari satu akun Pengguna, bukan dua akun | Dibangun, belum diuji di MySQL | Satu tabel akun, mode di session |
| BRL-02 | Akun Admin hanya dibuat oleh Pengelola Sistem dan tidak bisa membeli atau menjual | Dibangun, belum diuji di MySQL | tools/buat-admin.php; Auth::wajibPengguna menolak Admin |
| BRL-03 | Semua Pengguna boleh berjualan tanpa verifikasi atau persetujuan Admin | Dibangun, belum diuji di MySQL | Tanpa verifikasi Seller |
| BRL-04 | Nomor telepon dan persetujuan berbagi nomor wajib ada sebelum memesan atau mengunggah produk | Dibangun, belum diuji di MySQL | Auth::teleponLengkap di pesan dan tambah produk |
| BRL-05 | Setiap produk adalah satu barang fisik dengan stok 1 | Dibangun, belum diuji di MySQL | CHECK stok = 1 |
| BRL-06 | Hanya pakaian, sepatu, dan aksesori fashion preloved yang layak pakai yang boleh dijual; barang palsu dilarang | Dibangun, belum diuji di MySQL | Aturan Platform + moderasi Admin (tidak bisa dicek otomatis) |
| BRL-07 | Pengukuran aktual adalah ukuran barang, bukan ukuran tubuh pemakai, dalam cm | Dibangun, belum diuji di MySQL | Label "cm", teks bantuan ukuran |
| BRL-08 | Produk tampil di katalog hanya jika Tersedia dan Publik | Dibangun, belum diuji di MySQL | ProdukModel::syaratKatalog |
| BRL-09 | Produk yang disembunyikan Admin hanya bisa dipublikasikan kembali oleh Admin | Dibangun, belum diuji di MySQL | ProdukModel::tampilkanOlehSeller |
| BRL-10 | Produk Terjual tidak bisa diedit atau dijual ulang; barang yang sama dijual lewat listing baru | Dibangun, belum diuji di MySQL | Edit/hapus hanya siklus Tersedia |
| BRL-11 | Satu pesanan berisi tepat satu produk, satu Buyer, dan satu Seller | Dibangun, belum diuji di MySQL | Skema pesanan |
| BRL-12 | Satu produk hanya boleh punya satu pesanan aktif | Dibangun, belum diuji di MySQL | UNIQUE produk_aktif + FOR UPDATE |
| BRL-13 | Pengguna tidak bisa memesan produknya sendiri | Dibangun, belum diuji di MySQL | PesananModel::buat + CHECK buyer ≠ seller |
| BRL-14 | Harga pesanan adalah harga saat pesanan dibuat, dan data snapshot tidak pernah berubah | Dibangun, belum diuji di MySQL | Snapshot + trigger |
| BRL-15 | Status pesanan hanya berubah lewat 19 transisi di SKS 6.2; status akhir tidak bisa diubah siapa pun | Dibangun, belum diuji di MySQL | PesananModel::TRANSISI + trigger status akhir |
| BRL-16 | Setelah pesanan diterima, tidak ada pembatalan sepihak oleh Buyer maupun Seller | Dibangun, belum diuji di MySQL | Tidak ada transisi pembatalan sepihak setelah Diterima |
| BRL-17 | Pesanan tidak pernah selesai secara otomatis; Selesai hanya lewat konfirmasi Buyer atau verifikasi Admin | Dibangun, belum diuji di MySQL | Tidak ada proses terjadwal |
| BRL-18 | Nomor telepon pihak lawan hanya terlihat dari pesanan Diterima sampai sebelum status akhir | Dibangun, belum diuji di MySQL | PesananModel::detailUntuk |
| BRL-19 | Relova tidak memproses, mencatat, atau memverifikasi pembayaran dalam bentuk apa pun | Dibangun, belum diuji di MySQL | Tidak ada kolom/fitur pembayaran |
| BRL-20 | Relova tidak menyimpan alamat lengkap | Dibangun, belum diuji di MySQL | Tidak ada kolom alamat |
| BRL-21 | Setiap perubahan status pesanan oleh Admin, penghapusan produk, dan penangguhan akun wajib lewat laporan dengan alasan | Dibangun, belum diuji di MySQL | wajibDasar / periksaLaporanAdmin |
| BRL-22 | Pelapor dan pihak terlapor sama-sama berhak memberi keterangan di laporan | Dibangun, belum diuji di MySQL | Pelapor dan terlapor bisa menanggapi |
| BRL-23 | Setiap tindakan Admin tercatat di Riwayat Aktivitas dan tidak bisa dihapus | Dibangun, belum diuji di MySQL | aktivitas_admin + trigger |
| BRL-24 | Admin tidak boleh menangani kasus yang melibatkan akun pribadinya | Dibangun, belum diuji di MySQL | adaKonflikUntuk di setiap tindakan |

## Kebutuhan non-fungsional (10)

| Kode | Kebutuhan | Status | Lokasi utama |
|---|---|---|---|
| NFR-01 | Keamanan akun: Password disimpan dalam bentuk hash, minimal 8 karakter. Login dijaga dengan PHP Session | Dibangun, belum diuji di MySQL | password_hash, min 8 |
| NFR-02 | Hak akses: Setiap API memeriksa session dan role sebelum menjalankan tindakan, sehingga pengguna tidak bisa membuka halaman atau data yang bukan haknya | Dibangun, belum diuji di MySQL | Auth::wajibLogin/wajibPengguna/wajibAdmin di setiap method; CSRF |
| NFR-03 | Validasi: Semua input diperiksa di frontend (JavaScript) dan backend (PHP) sesuai batas di SKS 15. File foto diperiksa tipe dan ukurannya sebelum disimpan | Dibangun, belum diuji di MySQL | Atribut HTML + app.js; Validasi.php; Upload::periksa |
| NFR-04 | Privasi: Nomor telepon hanya terlihat oleh pihak dalam pesanan pada status tertentu. Alamat lengkap dan data pembayaran tidak disimpan. Identitas pelapor laporan produk tidak terlihat oleh terlapor | Dibangun, belum diuji di MySQL | Nomor sesuai status; tanpa alamat; pelapor laporan produk anonim |
| NFR-05 | Integritas data: Pembuatan pesanan dan perubahan status dijalankan sebagai satu kesatuan di database, sehingga dua tindakan bersamaan tidak menghasilkan data ganda atau status yang bertentangan | Dibangun, belum diuji di MySQL | Database::transaksi + FOR UPDATE + UNIQUE |
| NFR-06 | Keterlacakan: Perubahan status pesanan, perubahan visibilitas produk, pengajuan pembatalan, dan tindakan Admin selalu tercatat dengan pelaku, waktu, dan alasan, serta tidak bisa dihapus dari aplikasi | Dibangun, belum diuji di MySQL | Empat tabel riwayat + trigger |
| NFR-07 | Kegunaan: Semua teks dan menu memakai bahasa Indonesia. Setiap proses yang gagal menampilkan pesan kesalahan yang jelas, dan tindakan penting menampilkan halaman konfirmasi | Dibangun, belum diuji di MySQL | Pesan galat Indonesia; layar konfirmasi |
| NFR-08 | Teknologi: HTML, CSS, Vanilla JavaScript, PHP Native, dan PHP API dengan JSON, tanpa framework | Diubah atas permintaan pemilik proyek | Tanpa framework. Pengecualian: GSAP + ScrollTrigger dan Lenis untuk animasi halaman Pengguna (assets/js/gerak.js); halaman tetap berfungsi tanpa keduanya |
| NFR-09 | Lingkungan: MySQL yang dikelola lewat phpMyAdmin di Laragon. php.ini diatur agar bisa menerima 30 foto × 2 MB dalam sekali kirim | Dibangun, belum diuji di MySQL | schema.sql MySQL 8; README langkah php.ini |
| NFR-10 | Pemeliharaan: Kode memakai pola MVC (Model–View–Controller) dengan struktur folder di 10.1. Setiap modul (Akun, Produk, Pesanan, Laporan, Admin) punya controller dan model sendiri, supaya fitur tiap peran tidak bercampur | Dibangun, belum diuji di MySQL | Struktur 10.1, satu controller + model per modul |

## Ruang lingkup yang sengaja tidak dikerjakan

Semua butir BRD 3.2 (Post-MVP) dan 3.3 (Tidak termasuk) tidak dibangun: chat, notifikasi real-time, pembayaran, ulasan, lupa password mandiri, dan sejenisnya.
