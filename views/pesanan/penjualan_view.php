<?php
/**
 * Riwayat Penjualan (Seller, FR-PSN-18): angka ringkas, grafik pendapatan per bulan, tabel transaksi.
 * Variabel: $judul, $tab, $pesanan, $kelompok, $periode, $pilihanPeriode, $ringkas
 */
$nada = static fn (string $s): string => $s === 'selesai' ? 'berhasil' : 'gagal';
$angka = [
    ['label' => 'Pendapatan selesai', 'nilai' => rupiah($ringkas['pendapatan']), 'ikon' => 'label'],
    ['label' => 'Pesanan selesai',    'nilai' => (string) $ringkas['selesai'],    'ikon' => 'centang'],
    ['label' => 'Ditolak / dibatalkan', 'nilai' => (string) $ringkas['batal'],    'ikon' => 'tutup'],
    ['label' => 'Tingkat selesai',    'nilai' => $ringkas['tingkat'] === null ? '–' : $ringkas['tingkat'] . '%', 'ikon' => 'grafik'],
];
$urlTab = static fn (array $t): string => url($t['url'] . ($periode ? (str_contains($t['url'], '?') ? '&' : '?') . 'periode=' . $periode : ''));
?>
<section class="panel-jual" aria-labelledby="judul-penjualan">
  <header class="panel-jual__kepala">
    <div>
      <h1 id="judul-penjualan"><?= e($judul) ?></h1>
      <p>Lihat kembali penjualan yang sudah berakhir di Relova.</p>
    </div>
  </header>

  <ul class="kartu-angka-deret kartu-angka-deret--tengah">
    <?php foreach ($angka as $a): ?>
      <li class="kartu-angka kartu-angka--diam">
        <span class="kartu-angka__label"><?= View::ikon($a['ikon']) ?> <?= e($a['label']) ?></span>
        <strong class="kartu-angka__nilai"><?= e($a['nilai']) ?></strong>
      </li>
    <?php endforeach; ?>
  </ul>

  <section class="kartu-grafik" aria-labelledby="judul-grafik">
    <div class="kartu-grafik__kepala">
      <div>
        <h2 id="judul-grafik">Pendapatan per bulan</h2>
        <p class="sel-kecil">Dari pesanan yang selesai, menurut bulan selesainya.</p>
      </div>
      <div class="segmen segmen--kecil" role="group" aria-label="Rentang grafik" data-rentang-grafik>
        <button type="button" data-bulan="3">3B</button>
        <button type="button" data-bulan="6">6B</button>
        <button type="button" data-bulan="12" aria-pressed="true">1T</button>
      </div>
    </div>
    <div class="grafik" data-grafik>
      <script type="application/json" data-grafik-data><?= json_encode($ringkas['bulan'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
      <svg class="grafik__svg" role="img" aria-label="Grafik pendapatan per bulan" data-grafik-svg></svg>
      <div class="grafik__tip" data-grafik-tip hidden></div>
    </div>
    <table class="sr-only">
      <caption>Pendapatan per bulan (12 bulan terakhir)</caption>
      <thead><tr><th scope="col">Bulan</th><th scope="col">Pesanan selesai</th><th scope="col">Pendapatan</th></tr></thead>
      <tbody>
        <?php foreach ($ringkas['bulan'] as $b): ?>
          <tr><td><?= e($b['label']) ?></td><td><?= (int) $b['jumlah'] ?></td><td><?= e(rupiah($b['nilai'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <div class="bar-tabel">
    <div class="bar-tabel__kiri">
      <h2><?= View::ikon('garis-tiga') ?> Transaksi</h2>
      <nav class="segmen" aria-label="Saring riwayat">
        <?php foreach ($tab as $t): ?>
          <a href="<?= e($urlTab($t)) ?>"<?= $t['pilih'] ? ' aria-current="page"' : '' ?>><?= e($t['label']) ?> <span><?= (int) $t['jumlah'] ?></span></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="bar-tabel__kanan">
      <form class="filter-tanggal" method="get" action="<?= e(url($tab[0]['url'])) ?>">
        <?php if ($kelompok): ?><input type="hidden" name="status" value="<?= e($kelompok) ?>"><?php endif; ?>
        <label for="periode"><?= View::ikon('kalender') ?><span class="sr-only">Filter tanggal</span></label>
        <select id="periode" name="periode" data-kirim-saat-ubah>
          <option value="">Semua tanggal</option>
          <?php foreach ($pilihanPeriode as $hari => $teks): ?>
            <option value="<?= (int) $hari ?>" <?= $periode === $hari ? 'selected' : '' ?>><?= e($teks) ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="tombol tombol--garis tombol--kecil" type="submit">Terapkan</button></noscript>
      </form>
      <?php if ($pesanan): ?>
        <label class="cari-tabel">
          <span class="sr-only">Cari nomor, pembeli, atau produk</span>
          <input type="search" placeholder="Cari transaksi" data-cari-tabel="tabel-penjualan" autocomplete="off">
          <?= View::ikon('cari') ?>
        </label>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!$pesanan): ?>
    <div class="kosong">
      <h2>Riwayat masih kosong</h2>
      <p>Pesanan yang selesai, ditolak, atau dibatalkan akan tercatat di sini.</p>
    </div>
  <?php else: ?>
    <div class="panel-tabel">
      <table class="tabel-jual" id="tabel-penjualan">
        <thead>
          <tr>
            <th scope="col" class="rata-kanan">Total</th>
            <th scope="col">Status</th>
            <th scope="col">No. pesanan</th>
            <th scope="col">Produk</th>
            <th scope="col">Pembeli</th>
            <th scope="col">Tanggal berakhir</th>
            <th scope="col"><span class="sr-only">Detail</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pesanan as $x): ?>
            <tr data-cari="<?= e(mb_strtolower('#' . $x['id'] . ' ' . $x['id'] . ' ' . $x['buyer_nama'] . ' ' . $x['produk_nama'])) ?>">
              <td data-judul="Total" class="rata-kanan sel-harga"><?= e(rupiah((int) $x['harga'])) ?></td>
              <td data-judul="Status"><span class="lencana-tabel lencana-tabel--<?= e($nada($x['status'])) ?>"><?= e(label('status_pesanan', $x['status'])) ?></span></td>
              <td data-judul="No. pesanan"><strong>#<?= (int) $x['id'] ?></strong></td>
              <td data-judul="Produk">
                <div class="sel-produk sel-produk--kecil">
                  <span class="sel-produk__foto"><?php if ($x['foto_id']): ?><img src="<?= e(url('/pesanan/foto/' . $x['foto_id'])) ?>" alt="" loading="lazy"><?php endif; ?></span>
                  <span class="sel-produk__teks"><span class="sel-produk__nama"><?= e($x['produk_nama']) ?></span><small><?= e($x['tipe_nama']) ?></small></span>
                </div>
              </td>
              <td data-judul="Pembeli"><?= e($x['buyer_nama']) ?></td>
              <td data-judul="Tanggal berakhir"><span class="sel-kecil sel-tanggal"><?= e(tanggal($x['diubah_at'])) ?></span></td>
              <td class="rata-kanan">
                <a class="tombol-bulat" href="<?= e(url('/pesanan/' . $x['id'])) ?>" title="Buka detail pesanan #<?= (int) $x['id'] ?>"><?= View::ikon('panah', 'Buka detail pesanan #' . $x['id']) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="tabel-kosong" data-kosong-untuk="tabel-penjualan" hidden>Tidak ada transaksi yang cocok dengan pencarian.</p>
    </div>
  <?php endif; ?>
</section>
