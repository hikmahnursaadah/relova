<?php
/**
 * Router sederhana: mencocokkan metode + alamat dengan daftar di app/config/routes.php,
 * lalu memanggil method controller yang sesuai.
 *
 * Pola alamat memakai {nama} untuk angka ID, misalnya '/api/pesanan/{id}/terima'.
 * Nilai {id} dikirim ke method controller sebagai int.
 */

declare(strict_types=1);

final class Router
{
    /** @var array<int, array{0:string,1:string,2:array{0:class-string,1:string}}> */
    private array $rute;

    public function __construct(array $rute)
    {
        $this->rute = $rute;
    }

    /**
     * Mengambil path dari URL tanpa query string, tanpa garis miring di akhir.
     */
    /**
     * Alamat relatif terhadap folder aplikasi. Jika Relova dibuka dari subfolder
     * (misalnya http://localhost/relova/masuk), awalan "/relova" dibuang sehingga
     * hasilnya "/masuk", sama seperti saat dibuka lewat http://relova.test/masuk.
     */
    public static function pathSekarang(): string
    {
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $folder = rtrim(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if ($folder !== '' && ($path === $folder || str_starts_with($path, $folder . '/'))) {
            $path = substr($path, strlen($folder));
        }
        return '/' . trim($path, '/');
    }

    public static function apakahApi(string $path): bool
    {
        return $path === '/api' || str_starts_with($path, '/api/');
    }

    public function jalankan(string $metode, string $path): void
    {
        $metodeCocokDiAlamatLain = false;

        foreach ($this->rute as [$metodeRute, $polaRute, $aksi]) {
            $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d+)', $polaRute) . '$#';
            if (!preg_match($regex, $path, $cocok)) {
                continue;
            }
            if ($metodeRute !== $metode) {
                $metodeCocokDiAlamatLain = true;
                continue;
            }

            array_shift($cocok);
            $parameter = array_map('intval', $cocok);

            [$kelas, $method] = $aksi;
            $controller = new $kelas();
            $controller->$method(...$parameter);
            return;
        }

        if ($metodeCocokDiAlamatLain) {
            throw new GagalException('Cara permintaan ini tidak didukung untuk alamat tersebut.', 405);
        }
        throw new GagalException('Halaman yang Anda cari tidak ditemukan. Periksa kembali alamatnya.', 404);
    }
}
