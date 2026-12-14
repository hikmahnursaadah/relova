<?php
/**
 * Hasil checkout multi-barang (fitur tambahan).
 * Variabel: $c (dari CheckoutModel::detail)
 */
$jumlah = count($c['item']);
?>
<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Checkout <?= e($c['kode']) ?> · <?= e(tanggal($c['dibuat_at'])) ?></p>
    <h1>Pesanan terkirim</h1>
    <p>Setiap barang dibuat sebagai pesanan tersendiri dan dikirim ke penjualnya. Lacak statusnya di halaman pesanan.</p>
  </div>
  <a class="tombol tombol--garis" href="<?= e(url('/pesanan')) ?>">Pesanan Saya <?= View::ikon('panah') ?></a>
</div>

<div class="pesan pesan--berhasil">
  <?= View::ikon('centang') ?>
  <p><strong><?= (int) $jumlah ?> pesanan</strong> dibuat dalam satu checkout. Pembayaran di Relova hanya <strong>simulasi</strong>; sepakati pembayaran dan penyerahan langsung dengan penjual.</p>
</div>

<div class="tata-detail">
  <div>
    <section class="panel" aria-labelledby="judul-barang">
      <h2 id="judul-barang">Barang dalam checkout ini</h2>
      <ul class="daftar-ringkas">
        <?php foreach ($c['item'] as $x): ?>
          <li>
            <p class="tanpa-jarak"><a href="<?= e(url('/pesanan/' . (int) $x['pesanan_id'])) ?>"><strong><?= e($x['produk_nama']) ?></strong></a></p>
            <p class="tanpa-jarak kecil">Pesanan #<?= (int) $x['pesanan_id'] ?> <?= View::status('status_pesanan', $x['status']) ?></p>
            <p class="tanpa-jarak"><?= e(rupiah((int) $x['harga'])) ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="total"><strong>Total di Relova: <?= e(rupiah((int) $c['total'])) ?></strong></p>
      <p class="bantuan">Ongkos kirim dan pembayaran sungguhan disepakati langsung antara pembeli dan penjual. Relova tidak memproses pembayaran.</p>
    </section>
  </div>

  <div>
    <section class="panel" aria-labelledby="judul-penerima">
      <h2 id="judul-penerima">Penerima &amp; Pengiriman</h2>
      <dl class="fakta">
        <dt>Nama</dt><dd><?= e($c['nama_penerima']) ?></dd>
        <dt>Telepon</dt><dd><?= e($c['telepon_penerima']) ?></dd>
        <dt>Alamat</dt><dd><?= e($c['alamat']) ?><br><?= e($c['kota'] . ' ' . $c['kode_pos']) ?></dd>
        <dt>Penyerahan</dt><dd><?= e(label('metode_penyerahan', $c['metode_penyerahan'])) ?></dd>
        <dt>Pembayaran</dt><dd><?= e(label('metode_pembayaran', $c['metode_pembayaran'])) ?> <span class="redup kecil">(simulasi)</span></dd>
        <?php if ($c['catatan']): ?><dt>Catatan</dt><dd><?= e($c['catatan']) ?></dd><?php endif; ?>
      </dl>
      <p class="bantuan">Data penerima disimpan hanya untuk checkout ini dan tidak mengubah data profil Anda.</p>
    </section>
  </div>
</div>
