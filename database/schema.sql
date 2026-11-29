-- =====================================================================
-- Relova — Skema database MySQL
-- Sumber aturan : SKS Final v1 (bagian 3–9 dan 15) dan BRD v1.0
-- Kebutuhan     : MySQL 8.0.16 atau lebih baru (CHECK constraint aktif).
--                 Laragon versi 6 sudah membawa MySQL 8.0.
-- Cara impor    : phpMyAdmin → tab "Import" → pilih file ini → "Import".
-- Catatan       : File ini tidak menghapus database lama. Untuk mengulang
--                 dari nol, hapus dulu database "relova" di phpMyAdmin.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS relova
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE relova;

-- ---------------------------------------------------------------------
-- 1. AKUN  (SKS 3.1–3.6, 15.1)
-- Pengguna dan Admin ada di satu tabel karena login di halaman yang sama.
-- Buyer dan Seller BUKAN jenis akun: keduanya peran dari akun 'pengguna'.
-- Tidak ada kolom alamat (SKS 3.4, BRL-20).
-- ---------------------------------------------------------------------
CREATE TABLE akun (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  peran             ENUM('pengguna','admin') NOT NULL DEFAULT 'pengguna',
  nama              VARCHAR(50)  NOT NULL,
  email             VARCHAR(100) NOT NULL,
  password_hash     VARCHAR(255) NOT NULL,
  telepon           VARCHAR(16)  NULL COMMENT 'Format E.164, contoh +6281234567890',
  telepon_setuju_at DATETIME     NULL COMMENT 'Waktu persetujuan berbagi nomor (SKS 3.5)',
  foto_profil       VARCHAR(255) NULL,
  status            ENUM('aktif','ditangguhkan') NOT NULL DEFAULT 'aktif',
  akun_pribadi_id   INT UNSIGNED NULL COMMENT 'Khusus Admin: akun pengguna pribadinya (SKS 3.2)',
  dibuat_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_akun_email (email),
  UNIQUE KEY uq_akun_pribadi (akun_pribadi_id),
  CONSTRAINT fk_akun_pribadi FOREIGN KEY (akun_pribadi_id) REFERENCES akun (id),
  CONSTRAINT chk_akun_nama     CHECK (CHAR_LENGTH(nama) BETWEEN 3 AND 50),
  CONSTRAINT chk_akun_telepon  CHECK (telepon IS NULL OR telepon REGEXP '^\\+[0-9]{8,15}$'),
  CONSTRAINT chk_akun_setuju   CHECK (telepon_setuju_at IS NULL OR telepon IS NOT NULL),
  CONSTRAINT chk_akun_pribadi  CHECK (peran = 'admin' OR akun_pribadi_id IS NULL),
  CONSTRAINT chk_akun_admin    CHECK (peran = 'pengguna' OR status = 'aktif')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. KATEGORI → JENIS → TIPE  (SKS 4.1, 5.6)
-- Admin hanya boleh mengubah kolom "aktif" dan "urutan". Data baru
-- hanya ditambah developer lewat file SQL.
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama    VARCHAR(40)  NOT NULL,
  urutan  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kategori_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jenis (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kategori_id  INT UNSIGNED NOT NULL,
  nama         VARCHAR(40)  NOT NULL,
  urutan       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif        TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jenis_nama (kategori_id, nama),
  CONSTRAINT fk_jenis_kategori FOREIGN KEY (kategori_id) REFERENCES kategori (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipe (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_id     INT UNSIGNED NOT NULL,
  nama         VARCHAR(40)  NOT NULL,
  -- label     : ukuran label teks atau "Tanpa Label Ukuran"
  -- eu        : ukuran sepatu EU, wajib
  -- tidak_ada : tidak ada ukuran label
  jenis_label  ENUM('label','eu','tidak_ada') NOT NULL,
  urutan       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif        TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tipe_nama (jenis_id, nama),
  CONSTRAINT fk_tipe_jenis FOREIGN KEY (jenis_id) REFERENCES jenis (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daftar kolom pengukuran aktual (cm). Satu kolom dipakai banyak tipe,
-- sehingga filter "rentang LB" bisa berlaku untuk Kaos, Kemeja, dst.
CREATE TABLE kolom_ukuran (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode  VARCHAR(30)  NOT NULL,
  nama  VARCHAR(60)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kolom_ukuran_kode (kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aturan ukuran: kolom mana yang wajib untuk setiap tipe (SKS 4.1).
CREATE TABLE tipe_kolom_ukuran (
  tipe_id          INT UNSIGNED NOT NULL,
  kolom_ukuran_id  INT UNSIGNED NOT NULL,
  urutan           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (tipe_id, kolom_ukuran_id),
  CONSTRAINT fk_tku_tipe  FOREIGN KEY (tipe_id)         REFERENCES tipe (id),
  CONSTRAINT fk_tku_kolom FOREIGN KEY (kolom_ukuran_id) REFERENCES kolom_ukuran (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. PRODUK  (SKS 4, 5, 15.2)
-- Siklus hidup dan visibilitas adalah dua kolom terpisah (SKS 5).
-- Produk tidak pernah dihapus dari tabel; "hapus" = siklus 'dihapus'.
-- ---------------------------------------------------------------------
CREATE TABLE produk (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  seller_id        INT UNSIGNED NOT NULL,
  tipe_id          INT UNSIGNED NOT NULL,
  nama             VARCHAR(100) NOT NULL,
  harga            INT UNSIGNED NOT NULL COMMENT 'Rupiah, tanpa desimal',
  kondisi          ENUM('seperti_baru','sangat_baik','baik','cukup_baik') NOT NULL,
  deskripsi        VARCHAR(2000) NOT NULL,
  ukuran_label     VARCHAR(10)  NULL,
  tanpa_label      TINYINT(1)   NOT NULL DEFAULT 0,
  ukuran_eu        DECIMAL(3,1) NULL,
  stok             TINYINT UNSIGNED NOT NULL DEFAULT 1,
  siklus           ENUM('tersedia','menunggu_konfirmasi','dipesan','terjual','dihapus') NOT NULL DEFAULT 'tersedia',
  visibilitas      ENUM('publik','disembunyikan') NOT NULL DEFAULT 'publik',
  sumber_sembunyi  ENUM('seller','moderasi_admin','pembatalan_admin','penangguhan') NULL,
  dibuat_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_produk_katalog (siklus, visibilitas, dibuat_at),
  KEY idx_produk_seller  (seller_id, siklus),
  KEY idx_produk_tipe    (tipe_id),
  KEY idx_produk_harga   (harga),
  KEY idx_produk_nama    (nama),
  CONSTRAINT fk_produk_seller FOREIGN KEY (seller_id) REFERENCES akun (id),
  CONSTRAINT fk_produk_tipe   FOREIGN KEY (tipe_id)   REFERENCES tipe (id),
  CONSTRAINT chk_produk_stok      CHECK (stok = 1),
  CONSTRAINT chk_produk_harga     CHECK (harga BETWEEN 1000 AND 50000000),
  CONSTRAINT chk_produk_nama      CHECK (CHAR_LENGTH(nama) BETWEEN 5 AND 100),
  CONSTRAINT chk_produk_deskripsi CHECK (CHAR_LENGTH(deskripsi) BETWEEN 20 AND 2000),
  CONSTRAINT chk_produk_label     CHECK (NOT (tanpa_label = 1 AND ukuran_label IS NOT NULL)),
  CONSTRAINT chk_produk_eu        CHECK (ukuran_eu IS NULL OR (ukuran_eu BETWEEN 20 AND 50 AND ukuran_eu * 2 = FLOOR(ukuran_eu * 2))),
  CONSTRAINT chk_produk_sembunyi  CHECK (
    (visibilitas = 'publik' AND sumber_sembunyi IS NULL) OR
    (visibilitas = 'disembunyikan' AND sumber_sembunyi IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produk_ukuran (
  produk_id        INT UNSIGNED NOT NULL,
  kolom_ukuran_id  INT UNSIGNED NOT NULL,
  nilai            DECIMAL(4,1) NOT NULL COMMENT 'cm',
  PRIMARY KEY (produk_id, kolom_ukuran_id),
  KEY idx_produk_ukuran_filter (kolom_ukuran_id, nilai),
  CONSTRAINT fk_pu_produk FOREIGN KEY (produk_id)       REFERENCES produk (id),
  CONSTRAINT fk_pu_kolom  FOREIGN KEY (kolom_ukuran_id) REFERENCES kolom_ukuran (id),
  CONSTRAINT chk_pu_nilai CHECK (nilai BETWEEN 1 AND 300)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produk_foto (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  produk_id  INT UNSIGNED NOT NULL,
  path       VARCHAR(255) NOT NULL COMMENT 'Relatif terhadap uploads/produk',
  urutan     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  dibuat_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_produk_foto (produk_id, urutan),
  CONSTRAINT fk_pf_produk FOREIGN KEY (produk_id) REFERENCES produk (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. PESANAN  (SKS 6)
-- Kolom "produk_aktif" terisi produk_id hanya selama pesanan aktif.
-- UNIQUE pada kolom itu menjamin satu produk hanya punya satu pesanan
-- aktif, bahkan jika ada dua permintaan bersamaan (BRL-12).
-- ---------------------------------------------------------------------
CREATE TABLE pesanan (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  produk_id   INT UNSIGNED NOT NULL,
  buyer_id    INT UNSIGNED NOT NULL,
  seller_id   INT UNSIGNED NOT NULL,
  status      ENUM(
                'menunggu_konfirmasi','diterima','menunggu_persetujuan_pembatalan',
                'diproses','dikirim','menunggu_verifikasi_admin',
                'selesai','ditolak','dibatalkan','tidak_dapat_diverifikasi'
              ) NOT NULL DEFAULT 'menunggu_konfirmasi',
  dikirim_at  DATETIME NULL COMMENT 'Saat status menjadi Dikirim / Siap Diserahkan (SKS 6.5)',
  dibuat_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  produk_aktif INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status IN ('menunggu_konfirmasi','diterima','menunggu_persetujuan_pembatalan',
                         'diproses','dikirim','menunggu_verifikasi_admin')
         THEN produk_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pesanan_satu_aktif (produk_aktif),
  KEY idx_pesanan_produk (produk_id),
  KEY idx_pesanan_buyer  (buyer_id, status),
  KEY idx_pesanan_seller (seller_id, status),
  CONSTRAINT fk_pesanan_produk FOREIGN KEY (produk_id) REFERENCES produk (id),
  CONSTRAINT fk_pesanan_buyer  FOREIGN KEY (buyer_id)  REFERENCES akun (id),
  CONSTRAINT fk_pesanan_seller FOREIGN KEY (seller_id) REFERENCES akun (id),
  CONSTRAINT chk_pesanan_bukan_sendiri CHECK (buyer_id <> seller_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Snapshot pesanan (SKS 6.7). Tidak pernah berubah: dijaga trigger.
CREATE TABLE pesanan_snapshot (
  pesanan_id         INT UNSIGNED NOT NULL,
  buyer_nama         VARCHAR(50)  NOT NULL,
  buyer_telepon      VARCHAR(16)  NOT NULL,
  seller_nama        VARCHAR(50)  NOT NULL,
  seller_telepon     VARCHAR(16)  NOT NULL,
  produk_nama        VARCHAR(100) NOT NULL,
  kategori_nama      VARCHAR(40)  NOT NULL,
  jenis_nama         VARCHAR(40)  NOT NULL,
  tipe_nama          VARCHAR(40)  NOT NULL,
  ukuran_label       VARCHAR(10)  NULL,
  tanpa_label        TINYINT(1)   NOT NULL DEFAULT 0,
  ukuran_eu          DECIMAL(3,1) NULL,
  kondisi            ENUM('seperti_baru','sangat_baik','baik','cukup_baik') NOT NULL,
  harga              INT UNSIGNED NOT NULL,
  metode_penyerahan  ENUM('pengiriman','serah_terima_langsung') NOT NULL,
  catatan_buyer      VARCHAR(500) NULL,
  dibuat_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (pesanan_id),
  CONSTRAINT fk_snapshot_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pesanan_snapshot_ukuran (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id  INT UNSIGNED NOT NULL,
  nama_kolom  VARCHAR(60)  NOT NULL,
  nilai       DECIMAL(4,1) NOT NULL,
  urutan      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_psu_pesanan (pesanan_id),
  CONSTRAINT fk_psu_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Salinan permanen SEMUA foto produk saat pesanan dibuat.
-- File disimpan di storage/snapshots (di luar folder publik).
CREATE TABLE pesanan_snapshot_foto (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id  INT UNSIGNED NOT NULL,
  path        VARCHAR(255) NOT NULL COMMENT 'Relatif terhadap storage/snapshots',
  urutan      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_psf_pesanan (pesanan_id, urutan),
  CONSTRAINT fk_psf_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. LAPORAN  (SKS 8)
-- ---------------------------------------------------------------------
CREATE TABLE laporan (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sumber               ENUM('pengguna','admin') NOT NULL,
  pelapor_id           INT UNSIGNED NOT NULL,
  terlapor_id          INT UNSIGNED NULL,
  kategori             ENUM(
                         'masalah_pesanan','penerimaan_belum_dikonfirmasi','koreksi_pesanan',
                         'masalah_produk','masalah_seller','masalah_buyer',
                         'dugaan_penipuan','pelanggaran_aturan','lainnya'
                       ) NOT NULL,
  pesanan_id           INT UNSIGNED NULL,
  produk_id            INT UNSIGNED NULL,
  deskripsi            VARCHAR(2000) NOT NULL,
  status               ENUM('menunggu_pemeriksaan','sedang_ditinjau','menunggu_informasi','tuntas','ditutup')
                       NOT NULL DEFAULT 'menunggu_pemeriksaan',
  hasil_kode           ENUM('dikonfirmasi_buyer','terbukti_diterima','dibatalkan','tidak_dapat_diverifikasi') NULL
                       COMMENT 'Khusus laporan Penerimaan Belum Dikonfirmasi (SKS 8.5)',
  hasil_catatan        VARCHAR(1000) NULL,
  konflik_kepentingan  TINYINT(1) NOT NULL DEFAULT 0,
  ditinjau_at          DATETIME NULL COMMENT 'Pertama kali menjadi Sedang Ditinjau (SKS 15.5)',
  dibuat_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Satu pesanan hanya boleh punya satu laporan aktif per kategori dari pengguna.
  kunci_aktif VARCHAR(60) GENERATED ALWAYS AS (
    CASE WHEN sumber = 'pengguna' AND pesanan_id IS NOT NULL
              AND status NOT IN ('tuntas','ditutup')
         THEN CONCAT(pesanan_id, ':', kategori) ELSE NULL END
  ) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_laporan_aktif (kunci_aktif),
  KEY idx_laporan_antrean (status, dibuat_at),
  KEY idx_laporan_pelapor  (pelapor_id),
  KEY idx_laporan_terlapor (terlapor_id),
  KEY idx_laporan_pesanan  (pesanan_id),
  KEY idx_laporan_produk   (produk_id),
  CONSTRAINT fk_laporan_pelapor  FOREIGN KEY (pelapor_id)  REFERENCES akun (id),
  CONSTRAINT fk_laporan_terlapor FOREIGN KEY (terlapor_id) REFERENCES akun (id),
  CONSTRAINT fk_laporan_pesanan  FOREIGN KEY (pesanan_id)  REFERENCES pesanan (id),
  CONSTRAINT fk_laporan_produk   FOREIGN KEY (produk_id)   REFERENCES produk (id),
  CONSTRAINT chk_laporan_deskripsi CHECK (CHAR_LENGTH(deskripsi) BETWEEN 20 AND 2000),
  CONSTRAINT chk_laporan_bukan_diri CHECK (terlapor_id IS NULL OR terlapor_id <> pelapor_id),
  CONSTRAINT chk_laporan_rujukan_pesanan CHECK (
    kategori NOT IN ('masalah_pesanan','penerimaan_belum_dikonfirmasi','koreksi_pesanan','masalah_buyer')
    OR pesanan_id IS NOT NULL
  ),
  CONSTRAINT chk_laporan_rujukan_produk CHECK (kategori <> 'masalah_produk' OR produk_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tanggapan laporan (SKS 8.4). Tidak bisa diedit atau dihapus: dijaga trigger.
CREATE TABLE laporan_tanggapan (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  laporan_id    INT UNSIGNED NOT NULL,
  pengirim_id   INT UNSIGNED NOT NULL,
  peran         ENUM('pelapor','terlapor','admin') NOT NULL,
  -- catatan_pemeriksaan hanya terlihat oleh Admin.
  jenis         ENUM('tanggapan','permintaan_informasi','catatan_pemeriksaan','hasil') NOT NULL DEFAULT 'tanggapan',
  ditujukan_ke  ENUM('pelapor','terlapor','keduanya') NULL COMMENT 'Khusus permintaan_informasi',
  isi           VARCHAR(1000) NOT NULL,
  dibuat_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tanggapan_laporan (laporan_id, dibuat_at),
  CONSTRAINT fk_tanggapan_laporan  FOREIGN KEY (laporan_id)  REFERENCES laporan (id),
  CONSTRAINT fk_tanggapan_pengirim FOREIGN KEY (pengirim_id) REFERENCES akun (id),
  CONSTRAINT chk_tanggapan_isi     CHECK (CHAR_LENGTH(isi) BETWEEN 1 AND 1000),
  CONSTRAINT chk_tanggapan_jenis   CHECK (peran = 'admin' OR jenis = 'tanggapan'),
  CONSTRAINT chk_tanggapan_tujuan  CHECK ((jenis = 'permintaan_informasi') = (ditujukan_ke IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lampiran foto (SKS 8.6). Hanya penanda tidak_relevan dan akses_dibatasi
-- yang boleh berubah. File disimpan di storage/lampiran.
CREATE TABLE laporan_lampiran (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  laporan_id      INT UNSIGNED NOT NULL,
  tanggapan_id    INT UNSIGNED NULL COMMENT 'NULL = lampiran laporan awal',
  pengunggah_id   INT UNSIGNED NOT NULL,
  path            VARCHAR(255) NOT NULL COMMENT 'Relatif terhadap storage/lampiran',
  tidak_relevan   TINYINT(1) NOT NULL DEFAULT 0,
  akses_dibatasi  TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lampiran_laporan (laporan_id),
  KEY idx_lampiran_tanggapan (tanggapan_id),
  CONSTRAINT fk_lampiran_laporan    FOREIGN KEY (laporan_id)    REFERENCES laporan (id),
  CONSTRAINT fk_lampiran_tanggapan  FOREIGN KEY (tanggapan_id)  REFERENCES laporan_tanggapan (id),
  CONSTRAINT fk_lampiran_pengunggah FOREIGN KEY (pengunggah_id) REFERENCES akun (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. RIWAYAT  (SKS 5.3, 6.2) — tidak bisa diubah atau dihapus.
-- ---------------------------------------------------------------------
CREATE TABLE riwayat_status_pesanan (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      INT UNSIGNED NOT NULL,
  transisi_no     TINYINT UNSIGNED NOT NULL COMMENT 'Nomor transisi SKS 6.2 (1–19)',
  status_sebelum  ENUM(
                    'menunggu_konfirmasi','diterima','menunggu_persetujuan_pembatalan',
                    'diproses','dikirim','menunggu_verifikasi_admin',
                    'selesai','ditolak','dibatalkan','tidak_dapat_diverifikasi'
                  ) NULL COMMENT 'NULL untuk transisi 1 (pesanan baru)',
  status_sesudah  ENUM(
                    'menunggu_konfirmasi','diterima','menunggu_persetujuan_pembatalan',
                    'diproses','dikirim','menunggu_verifikasi_admin',
                    'selesai','ditolak','dibatalkan','tidak_dapat_diverifikasi'
                  ) NOT NULL,
  pelaku_peran    ENUM('buyer','seller','admin','sistem') NOT NULL,
  pelaku_id       INT UNSIGNED NULL COMMENT 'NULL jika pelaku = sistem',
  alasan          VARCHAR(300) NULL,
  laporan_id      INT UNSIGNED NULL,
  dibuat_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rsp_pesanan (pesanan_id, id),
  CONSTRAINT fk_rsp_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id),
  CONSTRAINT fk_rsp_pelaku  FOREIGN KEY (pelaku_id)  REFERENCES akun (id),
  CONSTRAINT fk_rsp_laporan FOREIGN KEY (laporan_id) REFERENCES laporan (id),
  CONSTRAINT chk_rsp_transisi CHECK (transisi_no BETWEEN 1 AND 19),
  CONSTRAINT chk_rsp_pelaku   CHECK ((pelaku_peran = 'sistem') = (pelaku_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE riwayat_visibilitas (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  produk_id          INT UNSIGNED NOT NULL,
  visibilitas_sebelum ENUM('publik','disembunyikan') NOT NULL,
  visibilitas_sesudah ENUM('publik','disembunyikan') NOT NULL,
  sumber             ENUM('seller','moderasi_admin','pembatalan_admin','penangguhan') NULL
                     COMMENT 'Sumber penyembunyian; NULL saat dipublikasikan kembali',
  pelaku_peran       ENUM('seller','admin','sistem') NOT NULL,
  pelaku_id          INT UNSIGNED NULL,
  alasan             VARCHAR(300) NULL,
  laporan_id         INT UNSIGNED NULL,
  dibuat_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rv_produk (produk_id, id),
  CONSTRAINT fk_rv_produk  FOREIGN KEY (produk_id)  REFERENCES produk (id),
  CONSTRAINT fk_rv_pelaku  FOREIGN KEY (pelaku_id)  REFERENCES akun (id),
  CONSTRAINT fk_rv_laporan FOREIGN KEY (laporan_id) REFERENCES laporan (id),
  CONSTRAINT chk_rv_pelaku CHECK ((pelaku_peran = 'sistem') = (pelaku_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. PEMBATALAN BERSAMA  (SKS 6.4, 15.3)
-- Dua tabel yang hanya bisa ditambah: pengajuan dan jawabannya.
-- Pengajuan tanpa jawaban = masih menunggu. Hanya bisa ada satu yang
-- menunggu per pesanan, karena pengajuan memindahkan pesanan ke status
-- Menunggu Persetujuan Pembatalan (transisi 8), dan transisi 8 hanya
-- boleh dari Diterima atau Diproses.
-- ---------------------------------------------------------------------
CREATE TABLE pengajuan_pembatalan (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      INT UNSIGNED NOT NULL,
  pengaju_id      INT UNSIGNED NOT NULL,
  diminta_id      INT UNSIGNED NOT NULL,
  alasan          ENUM(
                    'tidak_sepakat_pembayaran','tidak_sepakat_penyerahan','tidak_sepakat_ongkir',
                    'buyer_berubah_pikiran','barang_rusak_hilang','lainnya'
                  ) NOT NULL,
  keterangan      VARCHAR(300) NULL,
  status_sebelum  ENUM('diterima','diproses') NOT NULL,
  dibuat_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pengajuan_pesanan (pesanan_id, id),
  CONSTRAINT fk_pengajuan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id),
  CONSTRAINT fk_pengajuan_pengaju FOREIGN KEY (pengaju_id) REFERENCES akun (id),
  CONSTRAINT fk_pengajuan_diminta FOREIGN KEY (diminta_id) REFERENCES akun (id),
  CONSTRAINT chk_pengajuan_pihak CHECK (pengaju_id <> diminta_id),
  CONSTRAINT chk_pengajuan_keterangan CHECK (
    keterangan IS NULL OR CHAR_LENGTH(keterangan) BETWEEN 10 AND 300
  ),
  CONSTRAINT chk_pengajuan_lainnya CHECK (alasan <> 'lainnya' OR keterangan IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengajuan_pembatalan_jawaban (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pengajuan_id    INT UNSIGNED NOT NULL,
  -- disetujui/ditolak oleh pihak yang diminta, ditarik oleh pengaju,
  -- diakhiri_admin saat Admin membatalkan pesanan (transisi 17).
  hasil           ENUM('disetujui','ditolak','ditarik','diakhiri_admin') NOT NULL,
  pelaku_peran    ENUM('buyer','seller','admin') NOT NULL,
  pelaku_id       INT UNSIGNED NOT NULL,
  dibuat_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jawaban_pengajuan (pengajuan_id),
  CONSTRAINT fk_jawaban_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_pembatalan (id),
  CONSTRAINT fk_jawaban_pelaku    FOREIGN KEY (pelaku_id)    REFERENCES akun (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. PENANGGUHAN AKUN  (SKS 3.6, 15.4)
-- Hanya satu penangguhan yang belum dipulihkan per akun.
-- ---------------------------------------------------------------------
CREATE TABLE penangguhan (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  akun_id               INT UNSIGNED NOT NULL,
  laporan_id            INT UNSIGNED NOT NULL,
  admin_id              INT UNSIGNED NOT NULL,
  alasan                ENUM(
                          'penipuan','barang_palsu','di_luar_kategori','informasi_menyesatkan',
                          'tidak_menjalankan_pesanan','perilaku_kasar','data_palsu','lainnya'
                        ) NOT NULL,
  keterangan            VARCHAR(300) NOT NULL,
  ditangguhkan_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dipulihkan_at         DATETIME NULL,
  dipulihkan_oleh       INT UNSIGNED NULL,
  laporan_pemulihan_id  INT UNSIGNED NULL,
  kunci_aktif           INT UNSIGNED GENERATED ALWAYS AS (
                          CASE WHEN dipulihkan_at IS NULL THEN akun_id ELSE NULL END
                        ) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penangguhan_aktif (kunci_aktif),
  KEY idx_penangguhan_akun (akun_id),
  CONSTRAINT fk_tangguh_akun      FOREIGN KEY (akun_id)              REFERENCES akun (id),
  CONSTRAINT fk_tangguh_laporan   FOREIGN KEY (laporan_id)           REFERENCES laporan (id),
  CONSTRAINT fk_tangguh_admin     FOREIGN KEY (admin_id)             REFERENCES akun (id),
  CONSTRAINT fk_tangguh_pemulih   FOREIGN KEY (dipulihkan_oleh)      REFERENCES akun (id),
  CONSTRAINT fk_tangguh_lap_pulih FOREIGN KEY (laporan_pemulihan_id) REFERENCES laporan (id),
  CONSTRAINT chk_tangguh_keterangan CHECK (CHAR_LENGTH(keterangan) BETWEEN 10 AND 300)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. RIWAYAT AKTIVITAS ADMIN  (SKS 9.2) — tidak bisa diubah atau dihapus.
-- ---------------------------------------------------------------------
CREATE TABLE aktivitas_admin (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id       INT UNSIGNED NOT NULL,
  tindakan       VARCHAR(50)  NOT NULL COMMENT 'Contoh: sembunyikan_produk, ubah_status_pesanan',
  objek_tipe     ENUM('akun','produk','pesanan','laporan','kategori','jenis','tipe','lampiran') NOT NULL,
  objek_id       INT UNSIGNED NOT NULL,
  nilai_sebelum  JSON NULL,
  nilai_sesudah  JSON NULL,
  alasan         VARCHAR(300) NULL,
  laporan_id     INT UNSIGNED NULL,
  dibuat_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_aktivitas_waktu (dibuat_at),
  KEY idx_aktivitas_admin (admin_id),
  KEY idx_aktivitas_objek (objek_tipe, objek_id),
  CONSTRAINT fk_aktivitas_admin   FOREIGN KEY (admin_id)   REFERENCES akun (id),
  CONSTRAINT fk_aktivitas_laporan FOREIGN KEY (laporan_id) REFERENCES laporan (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TRIGGER — lapisan perlindungan terakhir, juga berlaku dari phpMyAdmin.
-- =====================================================================
DELIMITER $$

-- Data yang tidak boleh dihapus sama sekali.
CREATE TRIGGER trg_akun_bd BEFORE DELETE ON akun FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun tidak bisa dihapus.'$$
CREATE TRIGGER trg_produk_bd BEFORE DELETE ON produk FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produk tidak dihapus dari database; ubah siklus menjadi dihapus.'$$
CREATE TRIGGER trg_pesanan_bd BEFORE DELETE ON pesanan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan tidak bisa dihapus.'$$
CREATE TRIGGER trg_laporan_bd BEFORE DELETE ON laporan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Laporan tidak bisa dihapus.'$$
CREATE TRIGGER trg_lampiran_bd BEFORE DELETE ON laporan_lampiran FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lampiran tidak bisa dihapus dari aplikasi.'$$
CREATE TRIGGER trg_penangguhan_bd BEFORE DELETE ON penangguhan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data penangguhan tidak bisa dihapus.'$$

-- Data yang tidak boleh diubah maupun dihapus.
CREATE TRIGGER trg_snapshot_bu BEFORE UPDATE ON pesanan_snapshot FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Snapshot pesanan tidak bisa diubah.'$$
CREATE TRIGGER trg_snapshot_bd BEFORE DELETE ON pesanan_snapshot FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Snapshot pesanan tidak bisa dihapus.'$$
CREATE TRIGGER trg_snap_ukuran_bu BEFORE UPDATE ON pesanan_snapshot_ukuran FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Snapshot pesanan tidak bisa diubah.'$$
CREATE TRIGGER trg_snap_ukuran_bd BEFORE DELETE ON pesanan_snapshot_ukuran FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Snapshot pesanan tidak bisa dihapus.'$$
CREATE TRIGGER trg_snap_foto_bu BEFORE UPDATE ON pesanan_snapshot_foto FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Snapshot pesanan tidak bisa diubah.'$$
CREATE TRIGGER trg_snap_foto_bd BEFORE DELETE ON pesanan_snapshot_foto FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Snapshot pesanan tidak bisa dihapus.'$$
CREATE TRIGGER trg_rsp_bu BEFORE UPDATE ON riwayat_status_pesanan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat status tidak bisa diubah.'$$
CREATE TRIGGER trg_rsp_bd BEFORE DELETE ON riwayat_status_pesanan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat status tidak bisa dihapus.'$$
CREATE TRIGGER trg_rv_bu BEFORE UPDATE ON riwayat_visibilitas FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat visibilitas tidak bisa diubah.'$$
CREATE TRIGGER trg_rv_bd BEFORE DELETE ON riwayat_visibilitas FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat visibilitas tidak bisa dihapus.'$$
CREATE TRIGGER trg_tanggapan_bu BEFORE UPDATE ON laporan_tanggapan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggapan laporan tidak bisa diubah.'$$
CREATE TRIGGER trg_tanggapan_bd BEFORE DELETE ON laporan_tanggapan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggapan laporan tidak bisa dihapus.'$$
CREATE TRIGGER trg_aktivitas_bu BEFORE UPDATE ON aktivitas_admin FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat Aktivitas tidak bisa diubah.'$$
CREATE TRIGGER trg_aktivitas_bd BEFORE DELETE ON aktivitas_admin FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat Aktivitas tidak bisa dihapus.'$$
CREATE TRIGGER trg_pengajuan_bu BEFORE UPDATE ON pengajuan_pembatalan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat pembatalan bersama tidak bisa diubah.'$$
CREATE TRIGGER trg_pengajuan_bd BEFORE DELETE ON pengajuan_pembatalan FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat pembatalan bersama tidak bisa dihapus.'$$
CREATE TRIGGER trg_jawaban_bu BEFORE UPDATE ON pengajuan_pembatalan_jawaban FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat pembatalan bersama tidak bisa diubah.'$$
CREATE TRIGGER trg_jawaban_bd BEFORE DELETE ON pengajuan_pembatalan_jawaban FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Riwayat pembatalan bersama tidak bisa dihapus.'$$

-- Status akhir pesanan tidak bisa diubah; pihak dan produk pesanan tetap (BRL-15).
CREATE TRIGGER trg_pesanan_bu BEFORE UPDATE ON pesanan FOR EACH ROW
BEGIN
  IF OLD.status IN ('selesai','ditolak','dibatalkan','tidak_dapat_diverifikasi')
     AND NEW.status <> OLD.status THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status akhir pesanan tidak bisa diubah.';
  END IF;
  IF NEW.produk_id <> OLD.produk_id OR NEW.buyer_id <> OLD.buyer_id
     OR NEW.seller_id <> OLD.seller_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produk dan pihak pada pesanan tidak bisa diubah.';
  END IF;
END$$

-- Lampiran: hanya penanda tidak_relevan dan akses_dibatasi yang boleh berubah.
CREATE TRIGGER trg_lampiran_bu BEFORE UPDATE ON laporan_lampiran FOR EACH ROW
BEGIN
  IF NEW.path <> OLD.path OR NEW.laporan_id <> OLD.laporan_id
     OR NEW.pengunggah_id <> OLD.pengunggah_id
     OR NOT (NEW.tanggapan_id <=> OLD.tanggapan_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Isi lampiran tidak bisa diubah.';
  END IF;
END$$

-- Penangguhan yang sudah dipulihkan tidak bisa diubah lagi.
CREATE TRIGGER trg_penangguhan_bu BEFORE UPDATE ON penangguhan FOR EACH ROW
BEGIN
  IF OLD.dipulihkan_at IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penangguhan yang sudah dipulihkan tidak bisa diubah.';
  END IF;
END$$

-- Maksimal 30 foto per produk (SKS 15.2).
CREATE TRIGGER trg_produk_foto_bi BEFORE INSERT ON produk_foto FOR EACH ROW
BEGIN
  IF (SELECT COUNT(*) FROM produk_foto WHERE produk_id = NEW.produk_id) >= 30 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Satu produk maksimal punya 30 foto.';
  END IF;
END$$

DELIMITER ;

-- =====================================================================
-- DATA ACUAN: kategori, jenis, tipe, dan aturan ukuran (SKS 4.1).
-- Ini bukan data contoh; aplikasi tidak bisa berjalan tanpanya.
-- =====================================================================
INSERT INTO kategori (id, nama, urutan) VALUES
  (1, 'Pakaian', 1),
  (2, 'Sepatu', 2),
  (3, 'Aksesori Fashion', 3);

INSERT INTO jenis (id, kategori_id, nama, urutan) VALUES
  (1, 1, 'Atasan', 1),
  (2, 1, 'Bawahan', 2),
  (3, 1, 'Dress', 3),
  (4, 1, 'Outerwear', 4),
  (5, 2, 'Sepatu Tertutup', 1),
  (6, 2, 'Sepatu Terbuka', 2),
  (7, 3, 'Tas', 1),
  (8, 3, 'Penutup Kepala', 2),
  (9, 3, 'Aksesori Pelengkap', 3);

INSERT INTO tipe (id, jenis_id, nama, jenis_label, urutan) VALUES
  (1,  1, 'Kaos',          'label',     1),
  (2,  1, 'Kemeja',        'label',     2),
  (3,  1, 'Blouse',        'label',     3),
  (4,  1, 'Sweater',       'label',     4),
  (5,  2, 'Celana',        'label',     1),
  (6,  2, 'Rok',           'label',     2),
  (7,  3, 'Dress Pendek',  'label',     1),
  (8,  3, 'Dress Panjang', 'label',     2),
  (9,  4, 'Jaket',         'label',     1),
  (10, 4, 'Cardigan',      'label',     2),
  (11, 4, 'Blazer',        'label',     3),
  (12, 5, 'Sneakers',      'eu',        1),
  (13, 5, 'Flat Shoes',    'eu',        2),
  (14, 5, 'Boots',         'eu',        3),
  (15, 6, 'Heels',         'eu',        1),
  (16, 6, 'Sandal',        'eu',        2),
  (17, 7, 'Tote Bag',      'tidak_ada', 1),
  (18, 7, 'Shoulder Bag',  'tidak_ada', 2),
  (19, 7, 'Sling Bag',     'tidak_ada', 3),
  (20, 7, 'Backpack',      'tidak_ada', 4),
  (21, 8, 'Topi',          'label',     1),
  (22, 9, 'Ikat Pinggang', 'label',     1),
  (23, 9, 'Syal',          'tidak_ada', 2),
  (24, 9, 'Dompet',        'tidak_ada', 3);

INSERT INTO kolom_ukuran (id, kode, nama) VALUES
  (1,  'lb',               'LB (Lingkar Badan)'),
  (2,  'lebar_bahu',       'Lebar bahu'),
  (3,  'panjang_baju',     'Panjang baju'),
  (4,  'panjang_lengan',   'Panjang lengan'),
  (5,  'lingkar_lengan',   'Lingkar lengan'),
  (6,  'lingkar_pinggang', 'Lingkar pinggang'),
  (7,  'lingkar_pinggul',  'Lingkar pinggul'),
  (8,  'lp',               'LP (Lingkar Paha)'),
  (9,  'panjang_celana',   'Panjang celana'),
  (10, 'bukaan_kaki',      'Bukaan kaki'),
  (11, 'panjang_rok',      'Panjang rok'),
  (12, 'panjang_dress',    'Panjang dress'),
  (13, 'panjang_jaket',    'Panjang jaket'),
  (14, 'panjang_cardigan', 'Panjang cardigan'),
  (15, 'panjang_blazer',   'Panjang blazer'),
  (16, 'panjang_insole',   'Panjang insole'),
  (17, 'lebar_sepatu',     'Lebar sepatu'),
  (18, 'panjang',          'Panjang'),
  (19, 'lebar',            'Lebar'),
  (20, 'tinggi',           'Tinggi'),
  (21, 'lingkar_kepala',   'Lingkar kepala');

INSERT INTO tipe_kolom_ukuran (tipe_id, kolom_ukuran_id, urutan) VALUES
  -- Kaos, Kemeja, Blouse: LB, lebar bahu, panjang baju, panjang lengan, lingkar lengan
  (1, 1, 1), (1, 2, 2), (1, 3, 3), (1, 4, 4), (1, 5, 5),
  (2, 1, 1), (2, 2, 2), (2, 3, 3), (2, 4, 4), (2, 5, 5),
  (3, 1, 1), (3, 2, 2), (3, 3, 3), (3, 4, 4), (3, 5, 5),
  -- Sweater: LB, lebar bahu, panjang baju, panjang lengan
  (4, 1, 1), (4, 2, 2), (4, 3, 3), (4, 4, 4),
  -- Celana: lingkar pinggang, lingkar pinggul, LP, panjang celana, bukaan kaki
  (5, 6, 1), (5, 7, 2), (5, 8, 3), (5, 9, 4), (5, 10, 5),
  -- Rok: lingkar pinggang, lingkar pinggul, panjang rok
  (6, 6, 1), (6, 7, 2), (6, 11, 3),
  -- Dress Pendek, Dress Panjang: LB, lingkar pinggang, lingkar pinggul, panjang dress
  (7, 1, 1), (7, 6, 2), (7, 7, 3), (7, 12, 4),
  (8, 1, 1), (8, 6, 2), (8, 7, 3), (8, 12, 4),
  -- Jaket, Cardigan, Blazer: LB, lebar bahu, panjang (sesuai tipe), panjang lengan
  (9, 1, 1),  (9, 2, 2),  (9, 13, 3),  (9, 4, 4),
  (10, 1, 1), (10, 2, 2), (10, 14, 3), (10, 4, 4),
  (11, 1, 1), (11, 2, 2), (11, 15, 3), (11, 4, 4),
  -- Semua sepatu: panjang insole, lebar sepatu
  (12, 16, 1), (12, 17, 2),
  (13, 16, 1), (13, 17, 2),
  (14, 16, 1), (14, 17, 2),
  (15, 16, 1), (15, 17, 2),
  (16, 16, 1), (16, 17, 2),
  -- Tas: panjang, lebar, tinggi
  (17, 18, 1), (17, 19, 2), (17, 20, 3),
  (18, 18, 1), (18, 19, 2), (18, 20, 3),
  (19, 18, 1), (19, 19, 2), (19, 20, 3),
  (20, 18, 1), (20, 19, 2), (20, 20, 3),
  -- Topi: lingkar kepala
  (21, 21, 1),
  -- Ikat Pinggang, Syal: panjang, lebar
  (22, 18, 1), (22, 19, 2),
  (23, 18, 1), (23, 19, 2),
  -- Dompet: panjang, lebar, tinggi
  (24, 18, 1), (24, 19, 2), (24, 20, 3);
