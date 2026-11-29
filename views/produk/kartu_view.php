<?php
/** Satu kartu produk di katalog. Variabel: $item */
$labelUkuran = ProdukModel::teksLabel($item);
?>
<a class="produk" href="<?= e(url('/produk/' . (int) $item['id'])) ?>">
  <div class="produk__foto">
    <?php if (!empty($item['sampul'])): ?>
      <img src="<?= e(ProdukModel::urlFoto($item['sampul'])) ?>" alt="" loading="lazy" decoding="async">
    <?php endif; ?>
  </div>
  <span class="produk__harga"><?= e(rupiah((int) $item['harga'])) ?></span>
  <p class="produk__nama"><?= e($item['nama']) ?></p>
  <span class="produk__meta">
    <?php if ($labelUkuran !== ''): ?><span><?= e($labelUkuran) ?></span><?php endif; ?>
    <span><?= e(label('kondisi', $item['kondisi'])) ?></span>
    <span><?= e($item['tipe_nama']) ?></span>
  </span>
</a>
