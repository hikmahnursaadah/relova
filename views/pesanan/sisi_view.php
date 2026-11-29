<?php
/**
 * Panel samping akun (Pesanan, Riwayat, Profil). Hanya tampil di layar lebar;
 * di layar ≤ 960px disembunyikan karena menu yang sama sudah ada di navbar.
 * Menu Laporan tidak dicantumkan di sini; aksesnya ada di halaman Profil.
 * Variabel: $akun, $menuAktif
 */
$menu = Navigasi::menuUtama();
$ikonMenu = [
    'beranda' => 'rumah', 'jelajahi' => 'cari', 'pesanan' => 'tas', 'riwayat-pesanan' => 'jam',
    'dasbor-jual' => 'rumah', 'produk-saya' => 'label', 'tambah-produk' => 'tambah', 'pesanan-masuk' => 'tas', 'riwayat-penjualan' => 'jam',
];
$inisial = '';
foreach (array_slice(preg_split('/\s+/', trim($akun['nama'])) ?: [], 0, 2) as $kata) {
    $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
}
$foto = !empty($akun['foto_profil']) ? url(config('url.upload_profil') . '/' . $akun['foto_profil']) : null;
?>
<aside class="sisi-akun" aria-label="Menu akun">
  <div class="sisi-akun__profil">
    <div class="avatar avatar--kecil">
      <?php if ($foto): ?><img src="<?= e($foto) ?>" alt="" width="72" height="72"><?php else: ?><span class="avatar__inisial" aria-hidden="true"><?= e($inisial) ?></span><?php endif; ?>
    </div>
    <p class="sisi-akun__nama"><?= e($akun['nama']) ?></p>
    <p class="sisi-akun__peran"><?= $menu['jenis'] === 'jual' ? 'Penjual di Relova' : 'Member Relova' ?></p>
  </div>
  <nav aria-label="Menu <?= $menu['jenis'] === 'jual' ? 'Mode Jual' : 'Mode Beli' ?>">
    <ul class="sisi-akun__menu">
      <?php foreach ($menu['item'] as $item): if ($item['kunci'] === 'laporan') { continue; } ?>
        <li><a href="<?= e(url($item['url'])) ?>" <?= $item['kunci'] === $menuAktif ? 'aria-current="page"' : '' ?>>
          <?= View::ikon($ikonMenu[$item['kunci']] ?? 'panah') ?><span><?= e($item['label']) ?></span>
          <?php if (!empty($item['angka'])): ?><span class="angka" aria-label="<?= (int) $item['angka'] ?> perlu tanggapan"><?= (int) $item['angka'] ?></span><?php endif; ?>
        </a></li>
      <?php endforeach; ?>
      <li><a href="<?= e(url('/profil')) ?>" <?= $menuAktif === 'profil' ? 'aria-current="page"' : '' ?>><?= View::ikon('profil') ?><span>Profil &amp; pengaturan</span></a></li>
    </ul>
  </nav>
  <div class="sisi-akun__catatan" aria-hidden="true">
    <?= View::ikon('gantungan') ?>
    <p>Terima kasih sudah memberi barang kesempatan kedua bersama Relova.</p>
    <svg class="sisi-akun__coretan" viewBox="0 0 120 40" focusable="false"><path d="M4 30c18-20 34 8 52-6s28-18 40-4 14 10 20 2"/></svg>
  </div>
</aside>
