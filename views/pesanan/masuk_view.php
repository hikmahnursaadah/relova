<?php
/**
 * Pesanan Masuk (Seller, FR-PSN-16 s.d. FR-PSN-18): tabel pesanan + panel ringkas di kanan.
 * Variabel: $judul, $tab, $pesanan, $kelompok, $menuAktif
 * Panel hanya menampilkan data yang sudah ada di daftar; semua tindakan tetap di Detail Pesanan.
 */
$jumlahPerlu = count(array_filter($pesanan, static fn ($x) => $x['perlu_tanggapan']));
$nadaStatus = static fn (string $s): string => match (true) {
    in_array($s, ['menunggu_persetujuan_pembatalan', 'menunggu_verifikasi_admin'], true) => 'perhatian',
    $s === 'menunggu_konfirmasi' => 'perhatian',
    default => 'proses',
};
$tahapMini = ['Dibuat', 'Diproses', 'Dikirim', 'Selesai'];
$posisiMini = static fn (?int $posisi): ?int => $posisi === null ? null : [0, 1, 1, 2, 3][$posisi];
$inisial = static function (string $nama): string {
    $kata = preg_split('/\s+/', trim($nama)) ?: [''];
    return mb_strtoupper(mb_substr($kata[0], 0, 1) . (isset($kata[1]) ? mb_substr($kata[1], 0, 1) : ''));
};
?>
<section class="panel-jual" aria-labelledby="judul-pesanan-masuk">
  <header class="panel-jual__kepala">
    <div>
      <h1 id="judul-pesanan-masuk"><?= e($judul) ?></h1>
      <p>Jawab dan perbarui pesanan dari pembeli. Pilih satu baris untuk melihat ringkasannya.</p>
    </div>
    <?php if ($jumlahPerlu > 0): ?>
      <p class="penanda"><?= View::ikon('jam') ?> <?= $jumlahPerlu ?> pesanan perlu tanggapanmu</p>
    <?php endif; ?>
  </header>

  <div class="bar-tabel">
    <nav class="segmen" aria-label="Saring pesanan">
      <?php foreach ($tab as $t): ?>
        <a href="<?= e(url($t['url'])) ?>"<?= $t['pilih'] ? ' aria-current="page"' : '' ?>><?= e($t['label']) ?> <span><?= (int) $t['jumlah'] ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($pesanan): ?>
      <label class="cari-tabel">
        <span class="sr-only">Cari nomor, pembeli, atau produk</span>
        <input type="search" placeholder="Cari nomor, pembeli, produk" data-cari-tabel="tabel-masuk" autocomplete="off">
        <?= View::ikon('cari') ?>
      </label>
    <?php endif; ?>
  </div>

  <?php if (!$pesanan): ?>
    <div class="kosong">
      <h2>Belum ada pesanan di sini</h2>
      <p>Pesanan dari pembeli akan muncul di sini. Pastikan produkmu tampil di katalog.</p>
      <p><a class="tombol tombol--garis" href="<?= e(url('/jual/produk')) ?>">Lihat Produk Saya</a></p>
    </div>
  <?php else: ?>
    <div class="tata-masuk">
      <div class="panel-tabel">
        <table class="tabel-jual tabel-jual--pilih" id="tabel-masuk">
          <thead>
            <tr>
              <th scope="col">No. pesanan</th>
              <th scope="col">Pembeli</th>
              <th scope="col">Produk</th>
              <th scope="col" class="rata-kanan">Total</th>
              <th scope="col">Status</th>
              <th scope="col"><span class="sr-only">Detail</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pesanan as $x):
              $ukuran = ProdukModel::teksLabel($x);
              $meta = trim(($ukuran !== '' ? 'Ukuran ' . $ukuran . ' · ' : '') . label('kondisi', $x['kondisi']));
              $urlDetail = url('/pesanan/' . $x['id']) . ($x['perlu_tanggapan'] ? '#tindakan' : '');
              $panel = [
                  'nomor'   => '#' . $x['id'],
                  'tanggal' => 'Dipesan ' . tanggal($x['dibuat_at']),
                  'pembeli' => $x['buyer_nama'],
                  'produk'  => $x['produk_nama'],
                  'meta'    => $x['tipe_nama'] . ' · ' . $meta,
                  'harga'   => rupiah((int) $x['harga']),
                  'metode'  => label('metode_penyerahan', $x['metode_penyerahan']),
                  'status'  => label('status_pesanan', $x['status']),
                  'nada'    => $nadaStatus($x['status']),
                  'foto'    => $x['foto_id'] ? url('/pesanan/foto/' . $x['foto_id']) : null,
                  'perlu'   => (bool) $x['perlu_tanggapan'],
                  'tahap'   => $posisiMini($x['posisi_tahap']),
                  'url'     => $urlDetail,
              ];
            ?>
              <tr tabindex="0" aria-selected="false"
                  data-panel-pesanan="<?= e(json_encode($panel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                  data-cari="<?= e(mb_strtolower('#' . $x['id'] . ' ' . $x['id'] . ' ' . $x['buyer_nama'] . ' ' . $x['produk_nama'])) ?>">
                <td data-judul="No. pesanan">
                  <strong>#<?= (int) $x['id'] ?></strong>
                  <small class="sel-kecil sel-tanggal"><?= e(tanggal($x['dibuat_at'], false)) ?></small>
                </td>
                <td data-judul="Pembeli">
                  <span class="sel-orang"><span class="avatar-mini" aria-hidden="true"><?= e($inisial($x['buyer_nama'])) ?></span><?= e($x['buyer_nama']) ?></span>
                </td>
                <td data-judul="Produk">
                  <div class="sel-produk sel-produk--kecil">
                    <span class="sel-produk__foto"><?php if ($x['foto_id']): ?><img src="<?= e(url('/pesanan/foto/' . $x['foto_id'])) ?>" alt="" loading="lazy"><?php endif; ?></span>
                    <span class="sel-produk__teks"><span class="sel-produk__nama"><?= e($x['produk_nama']) ?></span><small><?= e($x['tipe_nama']) ?></small></span>
                  </div>
                </td>
                <td data-judul="Total" class="rata-kanan sel-harga"><?= e(rupiah((int) $x['harga'])) ?></td>
                <td data-judul="Status">
                  <span class="lencana-tabel lencana-tabel--<?= e($nadaStatus($x['status'])) ?>"><?= e(label('status_pesanan', $x['status'])) ?></span>
                  <?php if ($x['perlu_tanggapan']): ?><small class="sel-perlu"><?= View::ikon('jam') ?> Perlu tanggapan</small><?php endif; ?>
                </td>
                <td class="rata-kanan">
                  <a class="tombol-bulat" href="<?= e($urlDetail) ?>" title="Buka detail pesanan #<?= (int) $x['id'] ?>"><?= View::ikon('panah', 'Buka detail pesanan #' . $x['id']) ?></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="tabel-kosong" data-kosong-untuk="tabel-masuk" hidden>Tidak ada pesanan yang cocok dengan pencarian.</p>
      </div>

      <!-- Panel ringkas pesanan terpilih (diisi tabel.js dari baris tabel). -->
      <aside class="panel-pesanan" data-panel-detail aria-live="polite" aria-label="Ringkasan pesanan terpilih">
        <div class="panel-pesanan__kepala">
          <h2>Pesanan <span data-isi="nomor"></span></h2>
          <span class="lencana-status" data-isi-nada><span data-isi="status"></span></span>
          <p class="sel-kecil" data-isi="tanggal"></p>
        </div>
        <div class="panel-pesanan__bagian">
          <p class="panel-pesanan__judul">Pembeli</p>
          <p class="panel-pesanan__orang"><?= View::ikon('profil') ?> <strong data-isi="pembeli"></strong></p>
          <p class="sel-kecil">Nomor telepon pembeli terlihat di Detail Pesanan setelah pesanan diterima.</p>
        </div>
        <div class="panel-pesanan__bagian">
          <p class="panel-pesanan__judul">Barang dipesan</p>
          <div class="panel-pesanan__barang">
            <img data-isi-foto alt="" hidden>
            <div>
              <p class="sel-produk__nama" data-isi="produk"></p>
              <p class="sel-kecil" data-isi="meta"></p>
              <p class="sel-kecil"><?= View::ikon('truk') ?> <span data-isi="metode"></span></p>
            </div>
          </div>
        </div>
        <div class="panel-pesanan__bagian" data-isi-tahap>
          <p class="panel-pesanan__judul">Tahap pesanan</p>
          <ol class="tahap-mini" aria-label="Tahap pesanan">
            <?php foreach ($tahapMini as $i => $nama): ?>
              <li data-tahap="<?= $i ?>"><span class="tahap-mini__titik"><?= View::ikon('centang') ?></span><span class="tahap-mini__teks"><?= e($nama) ?></span></li>
            <?php endforeach; ?>
          </ol>
        </div>
        <div class="panel-pesanan__total">
          <span>Total</span>
          <strong data-isi="harga"></strong>
        </div>
        <p class="penanda" data-isi-perlu hidden><?= View::ikon('jam') ?> Menunggu tanggapanmu</p>
        <a class="tombol tombol--lebar" href="#" data-isi-tautan><?= View::ikon('panah') ?><span> Buka detail pesanan</span></a>
      </aside>
    </div>
  <?php endif; ?>
</section>
