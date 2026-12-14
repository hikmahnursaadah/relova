-- =====================================================================
-- Relova — Migrasi fitur tambahan (aditif)
-- Keranjang, wishlist, checkout multi-item (satu pesanan per barang),
-- pembayaran simulasi, pengiriman, ulasan, dan notifikasi.
--
-- File ini HANYA menambah tabel baru. Tidak mengubah tabel, kolom,
-- constraint, atau trigger yang sudah ada. Aman dijalankan berulang
-- karena memakai IF NOT EXISTS.
-- =====================================================================

CREATE TABLE IF NOT EXISTS keranjang (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  akun_id    INT UNSIGNED NOT NULL,
  produk_id  INT UNSIGNED NOT NULL,
  dibuat_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_keranjang (akun_id, produk_id),
  KEY idx_keranjang_akun (akun_id),
  CONSTRAINT fk_keranjang_akun   FOREIGN KEY (akun_id)   REFERENCES akun (id),
  CONSTRAINT fk_keranjang_produk FOREIGN KEY (produk_id) REFERENCES produk (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wishlist (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  akun_id    INT UNSIGNED NOT NULL,
  produk_id  INT UNSIGNED NOT NULL,
  dibuat_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wishlist (akun_id, produk_id),
  KEY idx_wishlist_akun (akun_id, dibuat_at),
  CONSTRAINT fk_wishlist_akun   FOREIGN KEY (akun_id)   REFERENCES akun (id),
  CONSTRAINT fk_wishlist_produk FOREIGN KEY (produk_id) REFERENCES produk (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu checkout dapat berisi beberapa pesanan (satu pesanan per barang).
-- Ini menjaga state machine pesanan yang sudah ada tetap utuh.
CREATE TABLE IF NOT EXISTS checkout (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode               VARCHAR(20) NOT NULL,
  buyer_id           INT UNSIGNED NOT NULL,
  idempotency_key    VARCHAR(64) NOT NULL,
  nama_penerima      VARCHAR(50) NOT NULL,
  telepon_penerima   VARCHAR(16) NOT NULL,
  alamat             VARCHAR(255) NOT NULL,
  kota               VARCHAR(80)  NOT NULL,
  kode_pos           VARCHAR(10)  NOT NULL,
  metode_penyerahan  ENUM('pengiriman','serah_terima_langsung') NOT NULL,
  metode_pembayaran  ENUM('transfer_bank','e_wallet','cod') NOT NULL,
  catatan            VARCHAR(500) NULL,
  total              INT UNSIGNED NOT NULL,
  dibuat_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_checkout_kode (kode),
  UNIQUE KEY uq_checkout_idem (buyer_id, idempotency_key),
  KEY idx_checkout_buyer (buyer_id, dibuat_at),
  CONSTRAINT fk_checkout_buyer FOREIGN KEY (buyer_id) REFERENCES akun (id),
  CONSTRAINT chk_checkout_total CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS checkout_item (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  checkout_id INT UNSIGNED NOT NULL,
  pesanan_id  INT UNSIGNED NOT NULL,
  produk_id   INT UNSIGNED NOT NULL,
  harga       INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_checkout_item_pesanan (pesanan_id),
  KEY idx_checkout_item_checkout (checkout_id),
  CONSTRAINT fk_ci_checkout FOREIGN KEY (checkout_id) REFERENCES checkout (id),
  CONSTRAINT fk_ci_pesanan  FOREIGN KEY (pesanan_id)  REFERENCES pesanan (id),
  CONSTRAINT fk_ci_produk   FOREIGN KEY (produk_id)   REFERENCES produk (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pembayaran SIMULASI. Tidak pernah mengubah status pesanan.
CREATE TABLE IF NOT EXISTS pembayaran (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id  INT UNSIGNED NOT NULL,
  metode      ENUM('transfer_bank','e_wallet','cod') NOT NULL,
  status      ENUM('menunggu','dibayar','batal') NOT NULL DEFAULT 'menunggu',
  jumlah      INT UNSIGNED NOT NULL,
  referensi   VARCHAR(64) NULL,
  simulasi    TINYINT(1) NOT NULL DEFAULT 1,
  dibayar_at  DATETIME NULL,
  dibuat_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pembayaran_pesanan (pesanan_id),
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id),
  CONSTRAINT chk_pembayaran_jumlah CHECK (jumlah >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengiriman (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id    INT UNSIGNED NOT NULL,
  kurir         VARCHAR(50) NULL,
  nomor_resi    VARCHAR(60) NULL,
  status        ENUM('menunggu','dikirim','diterima') NOT NULL DEFAULT 'menunggu',
  diperbarui_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pengiriman_pesanan (pesanan_id),
  CONSTRAINT fk_pengiriman_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ulasan hanya untuk pesanan Selesai; satu ulasan per pesanan.
CREATE TABLE IF NOT EXISTS ulasan (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id  INT UNSIGNED NOT NULL,
  produk_id   INT UNSIGNED NOT NULL,
  buyer_id    INT UNSIGNED NOT NULL,
  seller_id   INT UNSIGNED NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL,
  komentar    VARCHAR(1000) NULL,
  dibuat_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ulasan_pesanan (pesanan_id),
  KEY idx_ulasan_seller (seller_id, dibuat_at),
  KEY idx_ulasan_produk (produk_id, dibuat_at),
  CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id),
  CONSTRAINT fk_ulasan_produk  FOREIGN KEY (produk_id)  REFERENCES produk (id),
  CONSTRAINT fk_ulasan_buyer   FOREIGN KEY (buyer_id)   REFERENCES akun (id),
  CONSTRAINT fk_ulasan_seller  FOREIGN KEY (seller_id)  REFERENCES akun (id),
  CONSTRAINT chk_ulasan_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifikasi (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  akun_id    INT UNSIGNED NOT NULL,
  jenis      VARCHAR(40) NOT NULL,
  judul      VARCHAR(120) NOT NULL,
  isi        VARCHAR(500) NOT NULL,
  tautan     VARCHAR(255) NULL,
  dibaca_at  DATETIME NULL,
  dibuat_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifikasi_akun (akun_id, dibaca_at, dibuat_at),
  CONSTRAINT fk_notifikasi_akun FOREIGN KEY (akun_id) REFERENCES akun (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
