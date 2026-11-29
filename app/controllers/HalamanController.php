<?php
/**
 * Halaman informasi: Tentang Relova, Aturan Platform, Bantuan (FR-NAV-04).
 */

declare(strict_types=1);

final class HalamanController
{
    public function tentang(): void
    {
        $this->tampil('halaman/tentang', 'Tentang Relova', 'tentang');
    }

    public function aturan(): void
    {
        $this->tampil('halaman/aturan', 'Aturan Platform', 'aturan');
    }

    public function bantuan(): void
    {
        $this->tampil('halaman/bantuan', 'Bantuan', 'bantuan');
    }

    private function tampil(string $view, string $judul, string $menu): never
    {
        View::tampil($view, ['judul' => $judul, 'menuAktif' => $menu], Auth::adalahAdmin() ? 'admin' : 'utama');
    }
}
