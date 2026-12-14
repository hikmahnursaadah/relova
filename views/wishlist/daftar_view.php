<?php
/**
 * Wishlist (fitur tambahan).
 * Variabel: $akun, $item
 */
?>
<div class="kepala-halaman">
  <div>
    <h1>Wishlist</h1>
    <p>Barang yang Anda simpan untuk dilihat lagi nanti.</p>
  </div>
</div>

<?php if (!$item): ?>
  <div class="kosong">
    <h2>Wishlist masih kosong</h2>
    <p>Simpan barang dari halaman produk dengan tombol "Simpan ke wishlist".</p>
    <p><a class="tombol" href="<?= e(url('/jelajahi')) ?>">Jelajahi katalog</a></p>
  </div>
<?php else: ?>
  <ul class="kartu-pesanan-daftar">
    <?php foreach ($item as $b): ?>
      <li class="kartu-pesanan">
        <a class="kartu-pesanan__foto" href="<?= e(url('/produk/' . (int) $b['produk_id'])) ?>" tabindex="-1" aria-hidden="true">
          <?php if ($b['sampul']): ?><img src="<?= e(ProdukModel::urlFoto($b['sampul'])) ?>" alt="" loading="lazy"><?php endif; ?>
        </a>
        <div class="kartu-pesanan__info">
          <p class="kartu-pesanan__nomor">Penjual: <a href="<?= e(url('/toko/' . (int) $b['seller_id'])) ?>"><?= e($b['seller_nama']) ?></a></p>
          <h2 class="kartu-pesanan__nama"><a href="<?= e(url('/produk/' . (int) $b['produk_id'])) ?>"><?= e($b['nama']) ?></a></h2>
          <p class="kartu-pesanan__meta">
            <?= e(label('kondisi', $b['kondisi'])) ?>
            <?php if ($b['ukuran_label']): ?> <span aria-hidden="true">|</span> Ukuran: <?= e($b['ukuran_label']) ?><?php endif; ?>
          </p>
          <p class="kartu-pesanan__harga"><?= e(rupiah((int) $b['harga'])) ?></p>
        </div>
        <div class="kartu-pesanan__status">
          <?php if ($b['tersedia']): ?>
            <span class="lencana-status lencana-status--berhasil"><?= View::ikon('centang') ?> Tersedia</span>
          <?php else: ?>
            <span class="lencana-status lencana-status--gagal"><?= View::ikon('tutup') ?> Tidak tersedia</span>
          <?php endif; ?>
        </div>
        <div class="kartu-pesanan__aksi">
          <?php if ($b['tersedia']): ?>
            <a class="tombol" href="<?= e(url('/produk/' . (int) $b['produk_id'])) ?>">Lihat barang</a>
          <?php endif; ?>
          <form data-api action="<?= e(url('/api/wishlist/' . (int) $b['produk_id'] . '/toggle')) ?>" method="post">
            <button class="tombol tombol--garis" type="submit"><?= View::ikon('hati') ?> Hapus</button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
