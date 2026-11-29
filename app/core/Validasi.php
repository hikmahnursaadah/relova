<?php
/**
 * Pengumpul galat validasi per kolom form.
 *
 * Pola pemakaian di controller:
 *   $v = new Validasi();
 *   $nama  = $v->teks('nama', masukan('nama'), 'Nama', 3, 50);
 *   $harga = $v->bulat('harga', masukan('harga'), 'Harga', 1000, 50000000);
 *   $v->hentikanJikaGagal();   // melempar GagalException 422 berisi semua galat
 *
 * Batas angka selalu diambil dari config('batas.…') oleh pemanggil, bukan ditulis ulang.
 */

declare(strict_types=1);

final class Validasi
{
    /** @var array<string,string> */
    private array $galat = [];

    public function tambah(string $kolom, string $pesan): void
    {
        $this->galat[$kolom] ??= $pesan;
    }

    public function adaGalat(): bool
    {
        return $this->galat !== [];
    }

    public function hentikanJikaGagal(string $pesan = 'Ada isian yang perlu diperbaiki. Lihat keterangan di bawah kolom yang ditandai.'): void
    {
        if ($this->galat !== []) {
            throw new GagalException($pesan, 422, $this->galat);
        }
    }

    public function teks(string $kolom, mixed $nilai, string $label, int $min, int $maks, bool $wajib = true): ?string
    {
        $teks = is_string($nilai) ? trim($nilai) : '';
        if ($teks === '') {
            if ($wajib) {
                $this->tambah($kolom, "$label wajib diisi.");
            }
            return null;
        }
        $panjang = mb_strlen($teks);
        if ($panjang < $min) {
            $this->tambah($kolom, "$label minimal $min karakter (sekarang $panjang).");
        } elseif ($panjang > $maks) {
            $this->tambah($kolom, "$label maksimal $maks karakter (sekarang $panjang).");
        }
        return $teks;
    }

    public function bulat(string $kolom, mixed $nilai, string $label, int $min, int $maks, bool $wajib = true): ?int
    {
        $teks = is_string($nilai) ? str_replace(['.', ' '], '', trim($nilai)) : (is_int($nilai) ? (string) $nilai : '');
        if ($teks === '') {
            if ($wajib) {
                $this->tambah($kolom, "$label wajib diisi.");
            }
            return null;
        }
        if (!preg_match('/^\d+$/', $teks)) {
            $this->tambah($kolom, "$label harus berupa angka bulat tanpa koma.");
            return null;
        }
        $angka = (int) $teks;
        if ($angka < $min || $angka > $maks) {
            $this->tambah($kolom, "$label harus antara " . number_format($min, 0, ',', '.') . ' dan ' . number_format($maks, 0, ',', '.') . '.');
        }
        return $angka;
    }

    /**
     * Angka dengan paling banyak satu angka di belakang koma. Koma dan titik sama-sama diterima.
     */
    public function desimal1(string $kolom, mixed $nilai, string $label, float $min, float $maks, bool $kelipatanSetengah = false): ?float
    {
        $teks = is_string($nilai) ? str_replace(',', '.', trim($nilai)) : '';
        if ($teks === '') {
            $this->tambah($kolom, "$label wajib diisi.");
            return null;
        }
        if (!preg_match('/^\d+(\.\d)?$/', $teks)) {
            $this->tambah($kolom, "$label harus angka dengan paling banyak satu angka di belakang koma, misalnya 52,5.");
            return null;
        }
        $angka = (float) $teks;
        if ($angka < $min || $angka > $maks) {
            $this->tambah($kolom, "$label harus antara " . self::format($min) . ' dan ' . self::format($maks) . '.');
        } elseif ($kelipatanSetengah && fmod($angka * 2, 1.0) !== 0.0) {
            $this->tambah($kolom, "$label hanya boleh bulat atau setengah, misalnya 38 atau 38,5.");
        }
        return $angka;
    }

    public function pilihan(string $kolom, mixed $nilai, string $label, array $bolehDipilih, bool $wajib = true): ?string
    {
        $teks = is_string($nilai) ? trim($nilai) : '';
        if ($teks === '') {
            if ($wajib) {
                $this->tambah($kolom, "Pilih $label.");
            }
            return null;
        }
        if (!in_array($teks, $bolehDipilih, true)) {
            $this->tambah($kolom, "Pilihan $label tidak dikenal. Pilih dari daftar yang tersedia.");
            return null;
        }
        return $teks;
    }

    public function email(string $kolom, mixed $nilai): ?string
    {
        $teks = is_string($nilai) ? strtolower(trim($nilai)) : '';
        if ($teks === '') {
            $this->tambah($kolom, 'Email wajib diisi.');
            return null;
        }
        if (strlen($teks) > config('batas.email_maks') || !filter_var($teks, FILTER_VALIDATE_EMAIL)) {
            $this->tambah($kolom, 'Format email belum benar. Contoh: nama@contoh.com');
        }
        return $teks;
    }

    /**
     * Nomor telepon internasional (E.164): "+", kode negara, lalu nomor; 8–15 digit.
     * Spasi, tanda hubung, dan tanda kurung dibuang lebih dulu (SKS 15.1).
     */
    public function telepon(string $kolom, mixed $nilai): ?string
    {
        $teks = is_string($nilai) ? preg_replace('/[\s\-()]/', '', trim($nilai)) : '';
        $batas = config('batas.telepon_digit');
        if ($teks === '') {
            $this->tambah($kolom, 'Nomor telepon wajib diisi.');
            return null;
        }
        if (!preg_match('/^\+\d{' . $batas['min'] . ',' . $batas['maks'] . '}$/', $teks)) {
            $this->tambah($kolom, 'Tulis nomor lengkap dengan kode negara, diawali tanda +. Contoh: +6281234567890');
        }
        return $teks;
    }

    public function centang(string $kolom, mixed $nilai, string $pesan): bool
    {
        $ya = $nilai === '1' || $nilai === 'on' || $nilai === 'ya';
        if (!$ya) {
            $this->tambah($kolom, $pesan);
        }
        return $ya;
    }

    private static function format(float $angka): string
    {
        return rtrim(rtrim(number_format($angka, 1, ',', '.'), '0'), ',');
    }
}
