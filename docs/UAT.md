# Panduan Uji Penerimaan (UAT) Relova

Sumber skenario: BRD bagian 13. Jalankan setelah `README.md` langkah 1–8 (memakai data contoh).
Isi kolom **Status** dengan *Lulus* atau *Gagal* (dengan catatan) saat menguji.

**Persiapan**
- Pakai dua browser berbeda (atau satu jendela biasa + satu jendela penyamaran) supaya bisa masuk sebagai dua akun sekaligus.
- Akun: `sari@contoh.test` (penjual), `budi@contoh.test` (pembeli), `dina@contoh.test`, `admin@relova.test`. Password `relova123`.
- Sari dan Budi sudah punya nomor telepon. Untuk UAT-03, daftarkan akun baru.

---

| Kode | Skenario | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| UAT-01 | Registrasi dan login | 1. Buka **Daftar**, isi nama, email baru, password ≥ 8 karakter. 2. Daftar lagi memakai email `sari@contoh.test`. 3. Keluar, lalu **Masuk** dengan akun baru. | Setelah masuk, berada di Beranda Mode Beli (label mode di bilah atas). Email ganda ditolak dengan pesan di bawah kolom Email. | |
| UAT-02 | Pindah mode | Masuk sebagai Budi → tekan **Pindah ke Mode Jual** di bilah atas. Ulangi dari halaman **Profil**. | Dasbor Penjual tampil tanpa diminta login ulang; bilah berubah ke Mode Jual. | |
| UAT-03 | Syarat nomor telepon | Masuk dengan akun baru dari UAT-01 → buka produk mana pun → **Pesan barang ini**. | Diarahkan ke Profil dengan pesan "Lengkapi nomor telepon…". Setelah mengisi nomor (mis. `+6281299990000`) dan mencentang persetujuan, otomatis kembali ke form pesan. | |
| UAT-04 | Tambah produk | Masuk sebagai Sari → Mode Jual → **Tambah Produk** → pilih Tipe **Celana**. | Muncul 5 kolom ukuran celana (lingkar pinggang, lingkar pinggul, LP, panjang celana, bukaan kaki), semua wajib. Setelah disimpan dengan 1 foto, produk tampil di **Jelajahi**. | |
| UAT-05 | Validasi foto | Di form Tambah Produk pilih: a) satu foto 3 MB; b) satu file GIF; c) 31 foto. Coba juga lewat alat pengembang browser dengan menghapus atribut `accept` agar pemeriksaan server teruji. | Ketiganya ditolak dengan pesan berbahasa Indonesia yang menyebut masalahnya. | |
| UAT-06 | Memesan produk sendiri | Masuk sebagai Sari (Mode Beli) → buka salah satu produknya. Lalu panggil langsung `/pesan/<id produk Sari>`. | Tombol "Pesan barang ini" nonaktif dengan keterangan. Alamat langsung menampilkan pesan "Anda tidak bisa memesan produk milik sendiri". Tidak ada pesanan baru di Pesanan Masuk. | |
| UAT-07 | Pesanan ganda | Browser A: Budi, browser B: Dina. Keduanya buka form pesan produk yang sama sampai layar konfirmasi, lalu tekan **Ya, kirim pesanan** hampir bersamaan. | Hanya satu yang berhasil; yang lain mendapat pesan "Produk ini baru saja dipesan orang lain…". Produk hilang dari Beranda dan Jelajahi. | |
| UAT-08 | Alur normal | Budi memesan → Sari: **Pesanan Masuk** → buka → **Terima pesanan** → **Tandai Diproses** → **Tandai Dikirim / Siap Diserahkan** → Budi: **Konfirmasi barang diterima**. | Status Selesai; produk Terjual (Produk Saya); pesanan pindah ke **Riwayat Pesanan** (Budi) dan **Riwayat Penjualan** (Sari). Linimasa mencatat setiap langkah dengan pelakunya. | |
| UAT-09 | Tolak dan batal | Budi memesan produk X; Sari **Tolak**. Budi memesan produk Y lalu **Batalkan pesanan** saat masih Menunggu Konfirmasi. | Kedua pesanan berakhir (Ditolak / Dibatalkan); produk X dan Y kembali Tersedia dan tampil di Jelajahi. | |
| UAT-10 | Akses nomor telepon | Ikuti satu pesanan dari awal sampai Selesai; di setiap status buka Detail Pesanan sebagai Budi dan Sari. | Menunggu Konfirmasi: kotak Kontak tanpa nomor. Sejak Diterima: nomor pihak lawan tampil. Setelah Selesai: nomor tidak tampil lagi. | |
| UAT-11 | Pembatalan bersama | Pesanan sampai Diproses → Budi: **Ajukan pembatalan** (pilih alasan) → Sari: **Setujui pembatalan**. Ulangi pada pesanan lain, Sari memilih **Tolak, lanjutkan pesanan**. | Disetujui: Dibatalkan, produk Tersedia. Ditolak: status kembali ke Diproses. Penanda "Perlu tanggapan Anda" muncul di pihak yang diminta. | |
| UAT-12 | Transisi terlarang | a) Pesanan Dikirim: tidak ada tombol mundur untuk Sari. Kirim permintaan manual dari konsol browser (lihat catatan 1) ke `/api/pesanan/<id>/proses`. b) Pesanan Diterima: kirim ke `/api/pesanan/<id>/batal` sebagai Budi. | Keduanya ditolak (kode 409) dengan pesan bahwa status sudah berubah; status tidak berubah. | |
| UAT-13 | Verifikasi penerimaan | Pesanan metode Pengiriman sampai Dikirim. Sari buka **Laporkan masalah** → kategori "Penerimaan Belum Dikonfirmasi" belum ada. Jalankan SQL catatan 2 (mundurkan `dikirim_at` 8 hari), muat ulang → kategori muncul → kirim laporan. Lalu Budi **Konfirmasi barang diterima**. | Setelah laporan: status Menunggu Verifikasi Admin. Setelah konfirmasi Budi: pesanan Selesai, laporan Tuntas dengan hasil "Dikonfirmasi Buyer". | |
| UAT-14 | Laporan dua pihak | Budi: Detail Pesanan → **Laporkan masalah** → "Masalah Seller" → kirim. Sari: menu **Laporan** → tab **Melibatkan Saya** → buka → kirim tanggapan. | Laporan tampil di tab Melibatkan Saya milik Sari; tanggapannya tampil di laporan Budi. | |
| UAT-15 | Moderasi produk | Admin: **Produk** → buka produk Sari → **Sembunyikan produk** (isi alasan). Sari: Produk Saya → tombol "Tampilkan lagi" tidak ada; panggil `/api/produk/<id>/tampilkan` manual (catatan 1). Admin: **Publikasikan kembali**. | Permintaan Sari ditolak (403) "Produk ini disembunyikan oleh Admin…". Hanya Admin yang bisa memublikasikan kembali. | |
| UAT-16 | Penangguhan akun | Buat laporan untuk Sari (Admin: Pengguna → Sari → **Buat laporan Admin**, atau laporan dari Budi) → **Mulai tinjau** → **Tangguhkan akun** (pilih alasan, isi keterangan). Coba masuk sebagai Sari. | Sari tidak bisa masuk; alasan penangguhan ditampilkan. Produk Tersedia-nya tersembunyi (sumber "Penangguhan akun"). Pesanan aktif Sari tampil di laporan dan Detail Pengguna untuk ditinjau. | |
| UAT-17 | Riwayat Aktivitas | Admin: **Riwayat Aktivitas** setelah UAT-15 dan UAT-16. | Ada baris untuk sembunyikan, publikasikan, mulai tinjau, dan tangguhkan, masing-masing dengan nama Admin, objek, nilai sebelum/sesudah, alasan, dan waktu. Tidak ada tombol ubah atau hapus. | |
| UAT-18 | Batas waktu laporan | Buat laporan baru (Budi). Jalankan SQL catatan 3 (mundurkan `dibuat_at` 49 jam). Admin buka **Dasbor** dan **Laporan**. | Laporan diberi penanda "Melewati Batas Waktu", berada paling atas, dan jumlahnya tampil di Dasbor. Setelah **Mulai tinjau**, penanda hilang. | |
| UAT-19 | Hak akses | a) Keluar, buka `http://relova.test/pesanan`. b) Masuk sebagai Budi, kirim permintaan ke `/api/admin/produk/1/sembunyikan` (catatan 1). | a) Diarahkan ke halaman Masuk. b) Ditolak (403) "Halaman ini hanya untuk Admin." | |

---

## Catatan

**1. Mengirim permintaan API manual** (UAT-12, 15, 19). Masuk sebagai akun yang diuji, buka halaman mana pun di Relova, tekan F12 → tab Console, lalu jalankan (ganti alamatnya):

```js
Relova.kirim('/api/pesanan/7/proses', new FormData()).then(console.log)
```

`Relova.kirim` otomatis menyertakan token CSRF halaman. Hasilnya berupa `{ sukses: false, pesan: "…" }`.

**2. Memajukan waktu verifikasi** (UAT-13). phpMyAdmin → database `relova` → tab SQL:

```sql
UPDATE pesanan SET dikirim_at = NOW() - INTERVAL 8 DAY WHERE id = 7;   -- ganti 7 dengan nomor pesanan
```

Untuk Serah Terima Langsung cukup `INTERVAL 4 DAY`.

**3. Memajukan umur laporan** (UAT-18):

```sql
UPDATE laporan SET dibuat_at = NOW() - INTERVAL 49 HOUR WHERE id = 3;  -- ganti 3 dengan nomor laporan
```

**4. Konflik kepentingan** (tambahan, FR-ADM-12). Admin contoh tercatat memiliki akun pribadi Dina. Buat laporan tentang produk Dina dari akun Budi, lalu buka laporan itu sebagai Admin: tampil peringatan dan semua tombol tindakan hilang. Permintaan manual ke API tindakannya ditolak (403).
