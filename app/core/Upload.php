<?php
/**
 * Pemeriksaan dan penyimpanan foto unggahan (SKS 15).
 *
 * - Jenis file diperiksa dari isinya (finfo + getimagesize), bukan dari nama file.
 * - Ukuran maksimal 2 MB per foto.
 * - Nama file diacak, sehingga nama asli dari pengguna tidak pernah dipakai.
 */

declare(strict_types=1);

final class Upload
{
    /**
     * Merapikan $_FILES[$nama] menjadi daftar file, baik untuk satu maupun banyak file.
     * File kosong (tidak dipilih) diabaikan.
     *
     * @return list<array{name:string,tmp_name:string,error:int,size:int}>
     */
    public static function daftar(string $nama): array
    {
        if (empty($_FILES[$nama])) {
            return [];
        }
        $f = $_FILES[$nama];
        $hasil = [];
        if (is_array($f['name'])) {
            foreach (array_keys($f['name']) as $i) {
                $hasil[] = [
                    'name' => (string) $f['name'][$i], 'tmp_name' => (string) $f['tmp_name'][$i],
                    'error' => (int) $f['error'][$i], 'size' => (int) $f['size'][$i],
                ];
            }
        } else {
            $hasil[] = [
                'name' => (string) $f['name'], 'tmp_name' => (string) $f['tmp_name'],
                'error' => (int) $f['error'], 'size' => (int) $f['size'],
            ];
        }
        return array_values(array_filter($hasil, static fn (array $x) => $x['error'] !== UPLOAD_ERR_NO_FILE));
    }

    /**
     * Mengembalikan pesan galat, atau null jika foto layak disimpan.
     */
    public static function periksa(array $file): ?string
    {
        $namaTampil = mb_substr($file['name'], 0, 60);
        $batasMb = config('batas.foto_maks_byte') / 1024 / 1024;

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $file['size'] > config('batas.foto_maks_byte')) {
            return "Foto \"$namaTampil\" lebih dari {$batasMb} MB. Perkecil ukurannya, lalu unggah lagi.";
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return "Foto \"$namaTampil\" gagal terunggah. Coba pilih ulang fotonya.";
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(config('batas.foto_mime')[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return "File \"$namaTampil\" bukan foto JPG, PNG, atau WEBP.";
        }
        return null;
    }

    /**
     * Menyimpan foto yang sudah lolos periksa(). Mengembalikan nama file baru.
     */
    public static function simpan(array $file, string $folderTujuan): string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ekstensi = config('batas.foto_mime')[$mime];
        $namaBaru = bin2hex(random_bytes(16)) . '.' . $ekstensi;

        if (!is_dir($folderTujuan) && !mkdir($folderTujuan, 0775, true) && !is_dir($folderTujuan)) {
            throw new RuntimeException('Folder unggahan tidak bisa dibuat: ' . $folderTujuan);
        }
        if (!move_uploaded_file($file['tmp_name'], $folderTujuan . '/' . $namaBaru)) {
            throw new RuntimeException('Foto gagal dipindahkan ke folder unggahan.');
        }
        return $namaBaru;
    }

    /** Nilai php.ini berukuran (misalnya "64M") dalam byte. */
    public static function batasIni(string $kunci): int
    {
        $nilai = trim((string) ini_get($kunci));
        $angka = (int) $nilai;
        $pengali = match (strtoupper(substr($nilai, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };
        return $angka <= 0 ? PHP_INT_MAX : $angka * $pengali;
    }

    /** Mengirim file privat ke browser setelah hak akses diperiksa pemanggil. */
    public static function kirimFile(string $pathLengkap): never
    {
        if (!is_file($pathLengkap)) {
            throw new GagalException('File tidak ditemukan.', 404);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($pathLengkap);
        if (!isset(config('batas.foto_mime')[$mime])) {
            throw new GagalException('File tidak ditemukan.', 404);
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($pathLengkap));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($pathLengkap);
        exit;
    }
}
