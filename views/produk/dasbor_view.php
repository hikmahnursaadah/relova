<?php
/** Dasbor Penjual (FR-NAV-03). Variabel: $akun, $ringkas, $perlu */
$siklus = $ringkas['siklus'];
$pesanan = $ringkas['pesanan'];
$totalAktif = array_sum($pesanan);
?>
<div class="kepala-halaman">
  <div>
    <h1>Dasbor Penjual</h1>
    <p>Angka di bawah dihitung dari produk dan pesanan Anda saat ini.</p>
  </div>
  <a class="tombol" href="<?= e(url('/jual/produk/baru')) ?>"><?= View::ikon('tambah') ?> Tambah produk</a>
</div>

<?php if (!Auth::teleponLengkap($akun)): ?>
  <div class="pesan pesan--perhatian">
    <?= View::ikon('telepon') ?>
    <p>Sebelum mengunggah produk, lengkapi nomor telepon dan persetujuannya di <a href="<?= e(url('/profil?lengkapi=telepon#telepon')) ?>">Profil</a>.</p>
  </div>
<?php endif; ?>

<?php if ($perlu > 0): ?>
  <div class="pesan pesan--perhatian">
    <?= View::ikon('jam') ?>
    <p><strong><?= (int) $perlu ?> pesanan</strong> menunggu tindakan Anda. <a href="<?= e(url('/jual/pesanan')) ?>">Buka Pesanan Masuk</a></p>
  </div>
<?php endif; ?>

<h2>Penjualan</h2>
<div class="ringkasan-angka">
  <a class="angka-kotak" href="<?= e(url('/jual/riwayat')) ?>"><strong><?= e(rupiah((int) $ringkas['pendapatan'])) ?></strong><span>Pendapatan dari pesanan Selesai</span></a>
  <a class="angka-kotak" href="<?= e(url('/jual/riwayat')) ?>"><strong><?= (int) $ringkas['pesanan_selesai'] ?></strong><span>Pesanan Selesai</span></a>
  <a class="angka-kotak" href="<?= e(url('/jual/produk')) ?>"><strong><?= $siklus['tersedia'] ?></strong><span>Stok Tersedia</span></a>
  <a class="angka-kotak" href="<?= e(url('/jual/produk')) ?>"><strong><?= $siklus['terjual'] ?></strong><span>Barang Terjual</span></a>
</div>
<p class="bantuan">Pendapatan dihitung dari harga barang pada pesanan yang sudah berstatus Selesai. Biaya kirim dan pembayaran disepakati langsung antara pembeli dan penjual.</p>

<h2>Produk</h2>
<div class="ringkasan-angka">
  <a class="angka-kotak" href="<?= e(url('/jual/produk')) ?>"><strong><?= $siklus['tersedia'] ?></strong><span>Tersedia</span></a>
  <a class="angka-kotak" href="<?= e(url('/jual/produk')) ?>"><strong><?= $siklus['menunggu_konfirmasi'] ?></strong><span>Menunggu Konfirmasi</span></a>
  <a class="angka-kotak" href="<?= e(url('/jual/produk')) ?>"><strong><?= $siklus['dipesan'] ?></strong><span>Dipesan</span></a>
  <a class="angka-kotak" href="<?= e(url('/jual/riwayat')) ?>"><strong><?= $siklus['terjual'] ?></strong><span>Terjual</span></a>
</div>

<h2>Pesanan aktif <span class="redup">(<?= $totalAktif ?>)</span></h2>
<?php if ($totalAktif > 0): ?>
  <div class="ringkasan-angka">
    <?php foreach ($pesanan as $status => $jumlah): if ($jumlah === 0) continue; ?>
      <a class="angka-kotak" href="<?= e(url('/jual/pesanan')) ?>"><strong><?= $jumlah ?></strong><span><?= e(label('status_pesanan', $status)) ?></span></a>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <p class="redup">Belum ada pesanan aktif. Pesanan baru akan muncul di <a href="<?= e(url('/jual/pesanan')) ?>">Pesanan Masuk</a>.</p>
<?php endif; ?>
