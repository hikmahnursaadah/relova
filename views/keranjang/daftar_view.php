<?php
/**
 * Keranjang belanja (fitur tambahan).
 * Variabel: $akun, $item
 */
$siap = array_values(array_filter($item, static fn ($b) => $b['tersedia']));
$total = array_sum(array_map(static fn ($b) => (int) $b['harga'], $siap));
$jumlahTidakSiap = count($item) - count($siap);
?>
<div class="kepala-halaman">
  <div>
    <h1>Keranjang</h1>
    <p>Barang preloved hanya ada satu, jadi setiap barang di keranjang berjumlah 1.</p>
  </div>
  <a class="tombol tombol--garis" href="<?= e(url('/jelajahi')) ?>"><?= View::ikon('cari') ?> Cari barang lain</a>
</div>

<?php if (!$item): ?>
  <div class="kosong">
    <h2>Keranjang masih kosong</h2>
    <p>Tambahkan barang dari halaman produk, lalu checkout beberapa barang sekaligus.</p>
    <p><a class="tombol" href="<?= e(url('/jelajahi')) ?>">Jelajahi katalog</a></p>
  </div>
<?php else: ?>
  <?php if ($jumlahTidakSiap > 0): ?>
    <div class="pesan pesan--perhatian">
      <?= View::ikon('peringatan') ?>
      <p><strong><?= (int) $jumlahTidakSiap ?> barang</strong> di keranjang sudah tidak tersedia. Hapus barang itu sebelum checkout.</p>
    </div>
  <?php endif; ?>

  <ul class="kartu-pesanan-daftar">
    <?php foreach ($item as $b): $tersedia = $b['tersedia']; ?>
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
            <?php if ((int) $b['tanpa_label'] === 1): ?> <span aria-hidden="true">|</span> Tanpa label ukuran<?php endif; ?>
            <?php if ($b['ukuran_eu'] !== null): ?> <span aria-hidden="true">|</span> EU <?= e(angkaUkuran($b['ukuran_eu'])) ?><?php endif; ?>
          </p>
          <p class="kartu-pesanan__harga"><?= e(rupiah((int) $b['harga'])) ?></p>
        </div>
        <div class="kartu-pesanan__status">
          <?php if ($tersedia): ?>
            <span class="lencana-status lencana-status--berhasil"><?= View::ikon('centang') ?> Tersedia</span>
          <?php else: ?>
            <span class="lencana-status lencana-status--gagal"><?= View::ikon('tutup') ?> Tidak tersedia</span>
          <?php endif; ?>
        </div>
        <div class="kartu-pesanan__aksi">
          <?php if ($tersedia): ?>
            <a class="tombol tombol--garis" href="<?= e(url('/produk/' . (int) $b['produk_id'])) ?>">Lihat barang</a>
          <?php endif; ?>
          <form data-api action="<?= e(url('/api/keranjang/' . (int) $b['produk_id'] . '/hapus')) ?>" method="post"
                data-konfirmasi data-konfirmasi-judul="Hapus dari keranjang?"
                data-konfirmasi-teks="Barang ini akan dihapus dari keranjang Anda."
                data-konfirmasi-tombol="Ya, hapus">
            <button class="tombol tombol--garis" type="submit"><?= View::ikon('sampah') ?> Hapus</button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="panel">
    <div class="deret-tombol" style="justify-content: space-between;">
      <div>
        <p class="tanpa-jarak redup kecil"><?= count($siap) ?> barang siap checkout</p>
        <p class="tanpa-jarak"><strong>Total: <?= e(rupiah((int) $total)) ?></strong></p>
      </div>
      <?php if ($siap): ?>
        <a class="tombol" href="<?= e(url('/checkout')) ?>">Checkout <?= count($siap) ?> barang <?= View::ikon('panah') ?></a>
      <?php else: ?>
        <button class="tombol" type="button" disabled>Tidak ada barang siap checkout</button>
      <?php endif; ?>
    </div>
    <p class="bantuan">Total dihitung dari harga barang saja. Ongkos kirim dan pembayaran disepakati langsung dengan penjual.</p>
  </div>
<?php endif; ?>
