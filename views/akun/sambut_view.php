<?php
/**
 * Sisi kiri kartu Masuk/Daftar di layar lebar (hanya tampilan; disembunyikan di layar sempit).
 * Variabel: $mode ('masuk' | 'daftar')
 */
$poin = [
    ['ikon' => 'label',   'teks' => 'Ukuran aktual dalam sentimeter di setiap barang'],
    ['ikon' => 'tas',     'teks' => 'Satu akun untuk membeli dan menjual'],
    ['ikon' => 'telepon', 'teks' => 'Pembayaran dan penyerahan disepakati langsung dengan penjual'],
    ['ikon' => 'bendera', 'teks' => 'Ada masalah? Laporan ditinjau Admin Relova'],
];
?>
<aside class="auth__sambut" aria-label="Tentang Relova">
  <a class="auth__logo" href="<?= e(url('/')) ?>"><?= View::ikon('gantungan') ?> Relova</a>
  <p class="auth__label">Fashion preloved</p>
  <h2><?= $mode === 'daftar' ? 'Mulai beli dan jual barang preloved.' : 'Lemari kedua untuk barang yang masih layak dipakai.' ?></h2>
  <p class="auth__teks">Pakaian, sepatu, dan aksesori bekas yang hanya ada satu. Temukan yang pas, pesan, lalu sepakati langsung dengan penjualnya.</p>
  <ul class="auth__poin">
    <?php foreach ($poin as $p): ?>
      <li><span><?= View::ikon($p['ikon']) ?></span><?= e($p['teks']) ?></li>
    <?php endforeach; ?>
  </ul>
  <span class="auth__hias" aria-hidden="true"><?= View::ikon('gantungan') ?></span>
</aside>
