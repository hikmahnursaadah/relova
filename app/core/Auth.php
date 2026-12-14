<?php
/**
 * Satu pintu pemeriksaan login, role, mode, dan token CSRF.
 *
 * Data akun dibaca ulang dari database di setiap permintaan, sehingga akun yang
 * baru ditangguhkan Admin langsung keluar pada permintaan berikutnya (SKS 3.6).
 */

declare(strict_types=1);

final class Auth
{
    public const MODE_BELI = 'beli';
    public const MODE_JUAL = 'jual';

    private static ?array $akun = null;
    private static bool $sudahDimuat = false;

    /** Akun yang sedang login, atau null. */
    public static function akun(): ?array
    {
        if (!self::$sudahDimuat) {
            self::$sudahDimuat = true;
            $id = $_SESSION['akun_id'] ?? null;
            if ($id !== null) {
                $akun = Database::satu(
                    'SELECT id, peran, nama, email, telepon, telepon_setuju_at, foto_profil, status, akun_pribadi_id, dibuat_at
                       FROM akun WHERE id = ?',
                    [(int) $id]
                );
                if ($akun === null || $akun['status'] !== 'aktif') {
                    self::keluar();
                } else {
                    self::$akun = $akun;
                }
            }
        }
        return self::$akun;
    }

    public static function id(): ?int
    {
        $akun = self::akun();
        return $akun === null ? null : (int) $akun['id'];
    }

    public static function adalahAdmin(): bool
    {
        return (self::akun()['peran'] ?? null) === 'admin';
    }

    public static function masuk(array $akun): void
    {
        session_regenerate_id(true);
        $_SESSION['akun_id'] = (int) $akun['id'];
        $_SESSION['mode']    = self::MODE_BELI;   // selalu kembali ke Mode Beli setelah login (SKS 3.1)
        self::$sudahDimuat = false;
        self::$akun = null;
    }

    public static function keluar(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$akun = null;
        self::$sudahDimuat = true;
    }

    public static function mode(): string
    {
        return ($_SESSION['mode'] ?? self::MODE_BELI) === self::MODE_JUAL ? self::MODE_JUAL : self::MODE_BELI;
    }

    public static function aturMode(string $mode): void
    {
        $_SESSION['mode'] = $mode === self::MODE_JUAL ? self::MODE_JUAL : self::MODE_BELI;
    }

    /** Nomor telepon dan persetujuan berbagi nomor sudah lengkap (SKS 3.5). */
    public static function teleponLengkap(?array $akun = null): bool
    {
        $akun ??= self::akun();
        return $akun !== null && !empty($akun['telepon']) && !empty($akun['telepon_setuju_at']);
    }

    /** Wajib login. Halaman dialihkan ke Masuk; API mendapat 401. */
    public static function wajibLogin(): array
    {
        $akun = self::akun();
        if ($akun !== null) {
            return $akun;
        }
        if (RELOVA_API) {
            throw new GagalException('Sesi Anda sudah berakhir atau Anda belum masuk. Silakan masuk terlebih dahulu.', 401);
        }
        alihkan('/masuk?kembali=' . rawurlencode(Router::pathSekarang()));
    }

    /** Wajib akun Pengguna (Buyer/Seller). Akun Admin ditolak (SKS 3.2). */
    public static function wajibPengguna(): array
    {
        $akun = self::wajibLogin();
        if ($akun['peran'] !== 'pengguna') {
            throw new GagalException('Akun Admin tidak bisa membeli atau berjualan. Gunakan akun Pengguna terpisah.', 403);
        }
        return $akun;
    }

    /**
     * Wajib akun Pengguna dalam Mode Beli.
     * Keranjang dan wishlist hanya untuk pembeli; Mode Jual ditolak (403),
     * jadi mengetik alamat /keranjang atau /wishlist tidak membuka akses.
     */
    public static function wajibModeBeli(): array
    {
        $akun = self::wajibPengguna();
        if (self::mode() !== self::MODE_BELI) {
            throw new GagalException(
                'Keranjang dan wishlist hanya tersedia di Mode Beli. Pindah ke Mode Beli lewat halaman Profil untuk memakainya.',
                403
            );
        }
        return $akun;
    }

    public static function wajibAdmin(): array
    {
        $akun = self::wajibLogin();
        if ($akun['peran'] !== 'admin') {
            throw new GagalException('Halaman ini hanya untuk Admin.', 403);
        }
        return $akun;
    }

    public static function tokenCsrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Semua aksi yang mengubah data wajib membawa token CSRF yang cocok. */
    public static function wajibCsrf(): void
    {
        $dikirim = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        if (!is_string($dikirim) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $dikirim)) {
            throw new GagalException('Halaman ini sudah terlalu lama terbuka. Muat ulang halaman, lalu coba lagi.', 419);
        }
    }

    /** Pemeriksaan standar untuk endpoint API yang mengubah data. */
    public static function wajibPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new GagalException('Cara permintaan ini tidak didukung.', 405);
        }
        // Kiriman di atas post_max_size dibuang PHP sehingga semua isian tampak kosong.
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > Upload::batasIni('post_max_size')) {
            throw new GagalException('Ukuran kiriman terlalu besar. Kurangi jumlah atau ukuran foto, lalu coba lagi.', 413);
        }
        self::wajibCsrf();
    }
}
