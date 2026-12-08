# Relova — Marketplace Fashion Preloved

Aplikasi web jual-beli pakaian, sepatu, dan aksesori fashion preloved. Satu akun Pengguna bisa membeli (Mode Beli) dan menjual (Mode Jual). Pembayaran dan penyerahan barang dilakukan di luar aplikasi.

Teknologi: HTML, CSS, Vanilla JavaScript, PHP Native (pola MVC), PHP API JSON, MySQL. Tanpa framework.
Pengecualian atas permintaan pemilik proyek: halaman Pengguna memakai **GSAP + ScrollTrigger** (animasi saat digulir) dan **Lenis** (gulir halus). Halaman Admin tidak memakainya.

### Animasi dan internet

GSAP dan Lenis diambil dari CDN jsDelivr, jadi animasi butuh internet. Tanpa internet, semua halaman tetap berfungsi normal, hanya tanpa animasi.
Supaya animasi tetap jalan tanpa internet, unduh tiga file berikut dan taruh di `assets/vendor/` (alamatnya ada di `app/config/config.php`, bagian `pustaka_gerak`): `gsap.min.js`, `ScrollTrigger.min.js`, `lenis.min.js`. Jika file ada di situ, file lokal yang dipakai.
Pengguna yang menyalakan "kurangi animasi" di sistem operasinya tidak diberi animasi.

---

## 1. Kebutuhan

| Perangkat | Versi |
|---|---|
| Laragon | 6 atau lebih baru (berisi Apache, PHP, MySQL, phpMyAdmin) |
| PHP | 8.1 atau lebih baru, dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring` (semuanya aktif di Laragon) |
| MySQL | 8.0.16 atau lebih baru (CHECK constraint dan trigger dipakai) |

---

## 2. Instalasi di Laragon

1. **Clone/salin folder proyek** ke `C:\laragon\www\relova`.
2. **Jalankan Laragon** → tekan **Start All** dan pastikan Apache serta MySQL berjalan.
3. **Buat konfigurasi lokal.** Salin `app/config/config.local.example.php` menjadi `app/config/config.local.php`. File lokal ini tidak dilacak Git agar kredensial tiap komputer tidak ikut terunggah. Sesuaikan `base_url` dengan alamat yang dipakai (`http://localhost/relova` untuk URL di bawah), lalu sesuaikan `host`, `port`, `nama`, `user`, dan `password` dengan pengaturan MySQL lokal. Jangan menganggap password `root` selalu kosong. Untuk presentasi, ubah `'debug' => true` menjadi `false`.
4. **Buat database dan tabel.** Buka `http://localhost/phpmyadmin` dan masuk menggunakan akun MySQL yang memiliki izin membuat database. Pilih tab **Import**, pilih `database/schema.sql`, lalu **Import**. File tersebut membuat database `relova`, 22 tabel, trigger, dan data referensi. Impor untuk instalasi baru atau database kosong; file ini tidak menghapus database, tetapi tabel dibuat tanpa `IF NOT EXISTS`, jadi jangan impor ulang ke database yang sudah berisi tabel tanpa meninjau/menyimpan cadangan terlebih dahulu.
5. **Uji koneksi dan tabel** dari Terminal Laragon setelah konfigurasi dan impor:

   ```bash
   php -r "require 'app/core/bootstrap.php'; Database::pdo(); Database::nilai('SELECT COUNT(*) FROM akun'); echo 'Koneksi dan tabel akun siap.' . PHP_EOL;"
   ```

   Jika gagal, pesan autentikasi `1045` berarti user/password atau hak akses MySQL tidak cocok; `1049` berarti database belum ada; `1146` berarti tabel yang dirujuk belum ada. Periksa kredensial secara lokal di `app/config/config.local.php` dan pastikan skema sudah diimpor. Jangan menaruh password di log atau mengirimkannya.
6. **Atur php.ini** agar 30 foto × 2 MB bisa dikirim sekaligus. Klik kanan Laragon → **PHP** → **php.ini**, ubah baris ini, simpan, lalu **Reload** Apache:

   ```ini
   upload_max_filesize = 2M
   post_max_size = 80M
   max_file_uploads = 50
   ```

   `max_file_uploads` sengaja lebih dari 30: kalau sama dengan 30, PHP diam-diam membuang foto ke-31 sehingga aplikasi tidak bisa menolaknya dengan pesan yang jelas.
7. **Font** Lexend (judul) dan Nunito Sans (teks) dimuat otomatis dari Google Fonts saat ada internet. Tanpa internet, tampilan memakai font cadangan sistem (Segoe UI).
8. **Isi data contoh** (untuk mencoba). Klik **Terminal** di Laragon, lalu:

   ```bash
   cd C:\laragon\www\relova
   php tools/isi-contoh.php
   ```

   Akun yang dibuat (password semua: `relova123`):

   | Email | Peran |
   |---|---|
   | `sari@contoh.test` | Pengguna, punya 7 produk |
   | `budi@contoh.test` | Pengguna, untuk mencoba membeli |
   | `dina@contoh.test` | Pengguna, punya 2 produk; akun pribadi Admin (untuk menguji konflik kepentingan) |
   | `admin@relova.test` | Admin |

   Foto produk contoh bertanda "FOTO CONTOH". Pesanan dan laporan dibuat sendiri lewat aplikasi mengikuti `docs/UAT.md`.
9. Buka `http://localhost/relova/`. Jika memakai virtual host Laragon `http://relova.test`, sesuaikan juga `base_url` di konfigurasi lokal.

### Terminal: "could not find driver"

Artinya PHP yang dipakai Terminal berbeda dengan PHP yang dipakai Apache, atau ekstensi `pdo_mysql` belum aktif untuk Terminal. Di Terminal Laragon jalankan `php --ini` untuk melihat file php.ini yang dipakai. Buka file itu, cari baris `;extension=pdo_mysql`, hapus titik koma di depannya, lalu simpan. Tutup Terminal, buka lagi, dan cek dengan `php -m` (harus ada `pdo_mysql`).

### Tanpa data contoh

Buat Admin sendiri: `php tools/buat-admin.php --nama="Admin Relova" --email=admin@relova.test`. Password diminta setelah perintah dijalankan.

### Lupa password

Tidak ada fitur lupa password di aplikasi. Pengelola Sistem menjalankan `php tools/reset-password.php --email=alamat@email`.

### Mengulang dari nol

Hapus database `relova` di phpMyAdmin, kosongkan isi `uploads/produk`, `uploads/profil`, `storage/snapshots`, dan `storage/lampiran` (sisakan file `.htaccess`/`.gitkeep`), lalu ulangi langkah 3 dan 7.

---

## 3. Struktur folder (BRD 10.1)

```
index.php              Pintu masuk tunggal; semua alamat diteruskan ke sini oleh .htaccess
app/config/            config.php (semua batas SKS 15), daftar.php (status dan label), routes.php
app/core/              Router, Database (PDO), Auth (session, CSRF, role), View, Validasi, Upload, Navigasi
app/controllers/       AkunController, ProdukController, PesananController, LaporanController,
                       AdminController, HalamanController
app/models/            AkunModel, KategoriModel, ProdukModel, PesananModel (state machine 19 transisi),
                       LaporanModel, AdminModel, AktivitasAdminModel
views/<modul>/         nama_view.php per halaman; views/layout/ untuk kerangka halaman
assets/                css/relova.css, js/*.js, fonts/
uploads/               Foto produk dan profil (publik, skrip diblokir)
storage/               Foto snapshot pesanan, lampiran laporan, log (privat, dibuka lewat controller)
database/schema.sql    Tabel, trigger, data kategori/jenis/tipe/kolom ukuran
tools/                 Skrip Pengelola Sistem (hanya bisa dijalankan dari terminal)
docs/                  UAT.md (cara uji 19 skenario), LAPORAN.md (status kebutuhan)
```

Alur satu permintaan: `index.php` → `Router` mencocokkan alamat di `routes.php` → method controller memeriksa session, role, dan CSRF → memvalidasi isian → memanggil model → menampilkan view (halaman) atau JSON (alamat `/api/...`).

Format jawaban API:

```json
{ "sukses": true, "data": { "alihkan": "http://relova.test/pesanan/7" }, "pesan": "Pesanan terkirim.", "galat": {} }
```

---

## 4. Aturan penting yang ditegakkan sistem

- **Satu pesanan aktif per produk** dijaga tiga lapis: baris produk dikunci (`SELECT … FOR UPDATE`) di dalam transaksi, kolom `pesanan.produk_aktif` UNIQUE, dan status produk berubah di transaksi yang sama.
- **Status pesanan hanya berubah lewat `PesananModel::jalankanTransisi()`**, yang membaca tabel `PesananModel::TRANSISI` (19 transisi SKS 6.2). Trigger database menolak perubahan status akhir.
- **Riwayat hanya bisa ditambah**: riwayat status, riwayat visibilitas, pengajuan pembatalan, tanggapan laporan, snapshot pesanan, dan Riwayat Aktivitas Admin dilindungi trigger dari UPDATE/DELETE, termasuk lewat phpMyAdmin.
- **Nomor telepon** hanya dikirim ke halaman pada status Diterima sampai Menunggu Verifikasi Admin; Admin hanya bila ada laporan aktif.
- **Tindakan Admin** atas pesanan, penghapusan produk, dan penangguhan/pemulihan akun wajib dari laporan berstatus Sedang Ditinjau, dengan alasan, dan diblokir jika melibatkan akun pribadi Admin.
- **Tidak ada proses terjadwal.** Batas 7/3 hari verifikasi dan 48 jam laporan dihitung saat halaman dibuka.
