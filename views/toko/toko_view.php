<?php
/**
 * Halaman toko publik Seller (fitur tambahan).
 * Variabel: $seller, $produk, $ringkas, $ulasan, $akun
 */
?>
<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Toko penjual</p>
    <h1><?= e($seller['nama']) ?></h1>
    <p>Bergabung sejak <?= e(tanggal($seller['dibuat_at'], false)) ?>. Semua barang preloved di toko ini hanya ada satu.</p>
  </div>
  <a class="tombol tombol--garis" href="<?= e(url('/jelajahi')) ?>"><?= View::ikon('cari') ?> Jelajahi katalog</a>
</div>

<div class="ringkasan-angka">
  <div class="angka-kotak"><strong><?= (int) $ringkas['tersedia'] ?></strong><span>Barang Tersedia</span></div>
  <div class="angka-kotak"><strong><?= (int) $ringkas['terjual'] ?></strong><span>Pesanan Selesai</span></div>
  <div class="angka-kotak">
    <strong><?= $ringkas['rating'] !== null ? e((string) $ringkas['rating']) . '/5' : '—' ?></strong>
    <span><?= $ringkas['jumlah_ulasan'] > 0 ? (int) $ringkas['jumlah_ulasan'] . ' ulasan' : 'Belum ada ulasan' ?></span>
  </div>
</div>

<h2>Barang di toko ini</h2>
<?php if ($produk): ?>
  <div class="katalog">
    <?php foreach ($produk as $item): ?>
      <?= View::render('produk/kartu', ['item' => $item]) ?>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="kosong">
    <h2>Belum ada barang tersedia</h2>
    <p>Penjual ini belum memiliki barang yang tampil di katalog saat ini.</p>
  </div>
<?php endif; ?>

<h2>Ulasan pembeli</h2>
<?php if ($ulasan): ?>
  <ul class="daftar-ringkas">
    <?php foreach ($ulasan as $u): ?>
      <li>
        <p class="tanpa-jarak"><?= View::ikon('bintang') ?> <strong><?= (int) $u['rating'] ?>/5</strong> · <?= e($u['buyer_nama']) ?> · <?= e(tanggal($u['dibuat_at'])) ?></p>
        <p class="tanpa-jarak kecil">Untuk <?= e($u['produk_nama']) ?></p>
        <?php if ($u['komentar']): ?><p><?= e($u['komentar']) ?></p><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="redup">Belum ada ulasan. Ulasan hanya bisa ditulis pembeli setelah pesanan Selesai.</p>
<?php endif; ?>
