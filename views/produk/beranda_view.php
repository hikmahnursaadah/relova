<?php
/**
 * Beranda (FR-KAT-01). Hero layar penuh: kolom foto produk terbaru yang bergerak pelan di belakang,
 * judul di tengah, ajakan, pintasan kategori, dan angka nyata dari katalog.
 * Variabel: $produk, $kategori, $statistik
 */
$akun = Auth::akun();

// Foto latar hero diambil dari produk terbaru yang benar-benar tampil di katalog.
$fotoLatar = array_values(array_filter(array_column($produk, 'sampul')));
$JUMLAH_KOLOM = 5;
$FOTO_PER_KOLOM = 4;
$kolomLatar = [];
if ($fotoLatar) {
    for ($k = 0; $k < $JUMLAH_KOLOM; $k++) {
        for ($i = 0; $i < $FOTO_PER_KOLOM; $i++) {
            $kolomLatar[$k][] = $fotoLatar[($k * $FOTO_PER_KOLOM + $i + $k) % count($fotoLatar)];
        }
    }
}
$ikonKategori = ['pakaian' => 'baju', 'sepatu' => 'sepatu', 'aksesori' => 'tas'];
?>
<section class="hero" aria-labelledby="judul-beranda">
  <?php if ($kolomLatar): ?>
    <div class="hero__latar" aria-hidden="true">
      <?php foreach ($kolomLatar as $k => $foto): ?>
        <div class="hero__kolom hero__kolom--<?= $k + 1 ?>">
          <div class="hero__pita">
            <?php foreach ([...$foto, ...$foto] as $path): /* digandakan agar putaran mulus */ ?>
              <img src="<?= e(ProdukModel::urlFoto($path)) ?>" alt="" loading="lazy" decoding="async">
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="hero__tirai" aria-hidden="true"></div>

  <div class="wadah hero__isi">
    <p class="hero__lencana"><?= View::ikon('gantungan') ?> Marketplace fashion preloved</p>
    <h1 id="judul-beranda" class="hero__judul">Lemari kedua untuk barang yang masih layak dipakai.</h1>
    <p class="hero__sub">Pakaian, sepatu, dan aksesori bekas yang hanya ada satu, lengkap dengan ukuran aktual dalam sentimeter. Temukan yang pas, pesan, lalu sepakati langsung dengan penjualnya.</p>
    <div class="hero__aksi">
      <a class="tombol tombol--pil tombol--besar" href="<?= e(url('/jelajahi')) ?>">Jelajahi barang <?= View::ikon('panah') ?></a>
      <?php if ($akun === null): ?>
        <a class="tombol tombol--pil tombol--besar tombol--terang" href="<?= e(url('/daftar')) ?>">Buat akun gratis</a>
      <?php else: ?>
        <a class="tombol tombol--pil tombol--besar tombol--terang" href="<?= e(url('/jual/produk/baru')) ?>">Mulai jual barang</a>
      <?php endif; ?>
    </div>

    <?php if ($kategori): ?>
      <nav aria-label="Kategori">
        <ul class="hero__kategori">
          <?php foreach ($kategori as $k): ?>
            <li><a href="<?= e(url('/jelajahi?cakupan=k' . $k['id'])) ?>"><?= View::ikon($ikonKategori[mb_strtolower($k['nama'])] ?? 'label') ?><span><?= e($k['nama']) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
    <?php endif; ?>

    <?php if ($statistik['barang'] > 0): ?>
      <p class="hero__bukti">
        <strong><?= number_format($statistik['barang'], 0, ',', '.') ?></strong> barang tersedia dari
        <strong><?= number_format($statistik['penjual'], 0, ',', '.') ?></strong> penjual · setiap barang hanya ada satu
      </p>
    <?php endif; ?>
  </div>
</section>

<section aria-labelledby="judul-terbaru">
  <div class="judul-bagian">
    <h2 id="judul-terbaru">Baru masuk</h2>
    <?php if ($produk): ?><a href="<?= e(url('/jelajahi')) ?>">Lihat semua</a><?php endif; ?>
  </div>
  <?php if ($produk): ?>
    <div class="katalog">
      <?php foreach ($produk as $item): ?>
        <?= View::render('produk/kartu', ['item' => $item]) ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="kosong">
      <h2>Belum ada barang yang tampil</h2>
      <p>Barang baru muncul di sini begitu ada penjual yang mengunggahnya.</p>
      <?php if ($akun !== null): ?><p><a class="tombol" href="<?= e(url('/jual/produk/baru')) ?>">Unggah barang pertama</a></p><?php endif; ?>
    </div>
  <?php endif; ?>
</section>
