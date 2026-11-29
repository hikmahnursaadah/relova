<?php
/** Halaman galat untuk semua kesalahan pada halaman (bukan API). Variabel: $kode, $pesan. */
$judulGalat = match ($kode) {
    401 => 'Silakan masuk dulu',
    403 => 'Halaman ini bukan untuk akun Anda',
    404 => 'Halaman tidak ditemukan',
    419 => 'Halaman perlu dimuat ulang',
    default => $kode >= 500 ? 'Ada kendala di server' : 'Permintaan tidak bisa diproses',
};
?>
<section class="kosong" aria-labelledby="judul-galat">
  <p class="redup kecil">Kode <?= (int) $kode ?></p>
  <h1 id="judul-galat"><?= e($judulGalat) ?></h1>
  <p><?= e($pesan) ?></p>
  <div class="deret-tombol">
    <a class="tombol" href="<?= e(url(Auth::adalahAdmin() ? '/admin' : '/')) ?>">Ke halaman utama</a>
    <?php if ($kode === 401): ?><a class="tombol tombol--garis" href="<?= e(url('/masuk')) ?>">Masuk</a><?php endif; ?>
  </div>
</section>
