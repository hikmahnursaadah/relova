<?php
/**
 * Pesanan Saya / Riwayat Pesanan / Pesanan Masuk / Riwayat Penjualan (FR-PSN-16 s.d. FR-PSN-18).
 * Variabel: $judul, $peran ('buyer'|'seller'), $aktif (bool), $tab, $pesanan, $akun, $menuAktif,
 *           $kelompok (tab terpilih), $periode, $pilihanPeriode (Filter Tanggal, khusus riwayat)
 */
$sebagaiSeller = $peran === 'seller';
$jumlahPerlu = count(array_filter($pesanan, static fn ($x) => $x['perlu_tanggapan']));
$ikonStatus = [
    'menunggu_konfirmasi' => 'jam', 'diterima' => 'centang', 'diproses' => 'label', 'menunggu_persetujuan_pembatalan' => 'peringatan',
    'dikirim' => 'truk', 'menunggu_verifikasi_admin' => 'info', 'selesai' => 'centang',
    'ditolak' => 'tutup', 'dibatalkan' => 'tutup', 'tidak_dapat_diverifikasi' => 'tutup',
];
$nadaStatus = static fn (string $s): string => match (true) {
    $s === 'selesai' => 'berhasil',
    in_array($s, ['ditolak', 'dibatalkan', 'tidak_dapat_diverifikasi'], true) => 'gagal',
    in_array($s, ['menunggu_persetujuan_pembatalan', 'menunggu_verifikasi_admin'], true) => 'perhatian',
    default => 'proses',
};
$tahapMini = ['Dibuat', 'Diproses', 'Dikirim', 'Selesai'];
// Tahap mini: 0 dibuat, 1 diterima/diproses, 2 dikirim, 3 selesai (dari posisi tahap 0–4).
$posisiMini = static fn (?int $posisi): ?int => $posisi === null ? null : [0, 1, 1, 2, 3][$posisi];
?>
<div>
  <section class="daftar-pesanan" aria-labelledby="judul-pesanan">
    <header class="kepala-pesanan">
      <svg class="kepala-pesanan__kilau" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M8 22h9M12 12l6 6M22 6v9"/></svg>
      <div>
        <h1 id="judul-pesanan"><?= e($judul) ?></h1>
        <p><?= $aktif
            ? ($sebagaiSeller ? 'Jawab dan perbarui pesanan dari pembeli di sini.' : 'Lacak dan kelola pesanan kamu di sini.')
            : ($sebagaiSeller ? 'Lihat kembali penjualan yang sudah berakhir di Relova.' : 'Lihat kembali pesanan yang pernah kamu lakukan di Relova.') ?></p>
      </div>
    </header>

    <div class="bar-pesanan">
      <nav class="tab-pil" aria-label="Saring pesanan">
        <ul>
          <?php foreach ($tab as $t): ?>
            <li><a href="<?= e(url($t['url'] . (!$aktif && $periode ? (str_contains($t['url'], '?') ? '&' : '?') . 'periode=' . $periode : ''))) ?>" <?= $t['pilih'] ? 'aria-current="page"' : '' ?>><?= e($t['label']) ?><span class="tab-pil__angka"><?= (int) $t['jumlah'] ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <?php if (!$aktif): ?>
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
      <?php endif; ?>
    </div>

    <?php if ($aktif && $jumlahPerlu > 0): ?>
      <p class="penanda"><?= View::ikon('jam') ?> <?= $jumlahPerlu ?> pesanan perlu tanggapan Anda</p>
    <?php endif; ?>

    <?php if (!$pesanan): ?>
      <div class="kosong">
        <?php if ($aktif && $sebagaiSeller): ?>
          <h2>Belum ada pesanan di sini</h2>
          <p>Pesanan dari pembeli akan muncul di sini. Pastikan produk Anda tampil di katalog.</p>
          <p><a class="tombol tombol--garis" href="<?= e(url('/jual/produk')) ?>">Lihat Produk Saya</a></p>
        <?php elseif ($aktif): ?>
          <h2>Belum ada pesanan di sini</h2>
          <p>Temukan barang yang Anda suka, lalu tekan "Pesan barang ini".</p>
          <p><a class="tombol tombol--garis" href="<?= e(url('/jelajahi')) ?>">Jelajahi katalog</a></p>
        <?php else: ?>
          <h2>Riwayat masih kosong</h2>
          <p>Pesanan yang selesai, ditolak, atau dibatalkan akan tercatat di sini.</p>
        <?php endif; ?>
      </div>
    <?php elseif (!$aktif): ?>
      <ul class="kartu-pesanan-daftar">
        <?php foreach ($pesanan as $x):
            $detail = url('/pesanan/' . $x['id']);
            $ukuran = ProdukModel::teksLabel($x);
            $foto = $x['foto_id'] ? url('/pesanan/foto/' . $x['foto_id']) : null;
        ?>
          <li class="kartu-riwayat">
            <a class="kartu-pesanan__foto" href="<?= e($detail) ?>" tabindex="-1" aria-hidden="true">
              <?php if ($foto): ?><img src="<?= e($foto) ?>" alt="" loading="lazy"><?php endif; ?>
            </a>
            <div class="kartu-riwayat__info">
              <div class="kartu-riwayat__judul">
                <p class="kartu-pesanan__nomor">No. Pesanan #<?= (int) $x['id'] ?></p>
                <span class="lencana-status lencana-status--<?= $nadaStatus($x['status']) ?>"><?= View::ikon($ikonStatus[$x['status']] ?? 'info') ?> <?= e(label('status_pesanan', $x['status'])) ?></span>
              </div>
              <p class="kartu-riwayat__tanggal"><?= View::ikon('kalender') ?> <?= e(tanggal($x['dibuat_at'])) ?> WIB</p>
              <div class="kartu-riwayat__barang">
                <?php if ($foto): ?><img src="<?= e($foto) ?>" alt="" width="56" height="56" loading="lazy"><?php endif; ?>
                <div>
                  <h2 class="kartu-pesanan__nama"><a href="<?= e($detail) ?>"><?= e($x['produk_nama']) ?></a></h2>
                  <p class="kartu-pesanan__meta">
                    <?= $ukuran !== '' ? 'Ukuran: ' . e($ukuran) . ' <span aria-hidden="true">|</span> ' : '' ?>
                    <?= $sebagaiSeller ? 'Pembeli: ' . e($x['buyer_nama']) : 'Penjual: ' . e($x['seller_nama']) ?>
                  </p>
                </div>
              </div>
            </div>
            <div class="kartu-riwayat__harga">
              <p class="kartu-pesanan__harga"><?= e(rupiah((int) $x['harga'])) ?></p>
              <a class="tautan-panah" href="<?= e($detail) ?>">Lihat detail pesanan <?= View::ikon('panah') ?></a>
            </div>
            <div class="kartu-riwayat__aksi">
              <a class="tombol tombol--garis" href="<?= e(url('/laporan/baru?pesanan=' . $x['id'])) ?>"><?= View::ikon('bendera') ?> Laporkan</a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <ul class="kartu-pesanan-daftar">
        <?php foreach ($pesanan as $x):
            $detail = url('/pesanan/' . $x['id']);
            $ukuran = ProdukModel::teksLabel($x);
            $mini = $posisiMini($x['posisi_tahap']);
        ?>
          <li class="kartu-pesanan">
            <a class="kartu-pesanan__foto" href="<?= e($detail) ?>" tabindex="-1" aria-hidden="true">
              <?php if ($x['foto_id']): ?><img src="<?= e(url('/pesanan/foto/' . $x['foto_id'])) ?>" alt="" loading="lazy"><?php endif; ?>
            </a>
            <div class="kartu-pesanan__info">
              <p class="kartu-pesanan__nomor">No. Pesanan #<?= (int) $x['id'] ?></p>
              <p class="kartu-pesanan__tanggal"><?= e(tanggal($x['dibuat_at'])) ?></p>
              <h2 class="kartu-pesanan__nama"><a href="<?= e($detail) ?>"><?= e($x['produk_nama']) ?></a></h2>
              <p class="kartu-pesanan__meta">
                <?= $ukuran !== '' ? 'Ukuran: ' . e($ukuran) . ' <span aria-hidden="true">|</span> ' : '' ?>
                <?= e(label('kondisi', $x['kondisi'])) ?> <span aria-hidden="true">|</span>
                <?= $sebagaiSeller ? 'Pembeli: ' . e($x['buyer_nama']) : 'Penjual: ' . e($x['seller_nama']) ?>
              </p>
              <p class="kartu-pesanan__harga"><?= e(rupiah((int) $x['harga'])) ?></p>
            </div>
            <div class="kartu-pesanan__status">
              <span class="lencana-status lencana-status--<?= $nadaStatus($x['status']) ?>"><?= View::ikon($ikonStatus[$x['status']] ?? 'info') ?> <?= e(label('status_pesanan', $x['status'])) ?></span>
              <?php if ($x['perlu_tanggapan']): ?><span class="penanda"><?= View::ikon('jam') ?> Perlu tanggapan Anda</span><?php endif; ?>
              <?php if ($mini !== null && $aktif): ?>
                <ol class="tahap-mini" aria-label="Tahap pesanan: <?= e($tahapMini[$mini]) ?>">
                  <?php foreach ($tahapMini as $i => $teks): ?>
                    <li class="<?= $i < $mini ? 'is-lewat' : ($i === $mini ? 'is-sekarang' : '') ?>"><span class="tahap-mini__titik"><?= $i < $mini ? View::ikon('centang') : '' ?></span><span class="tahap-mini__teks"><?= e($teks) ?></span></li>
                  <?php endforeach; ?>
                </ol>
              <?php endif; ?>
            </div>
            <div class="kartu-pesanan__aksi">
              <?php if ($x['perlu_tanggapan']): ?>
                <a class="tombol" href="<?= e($detail) ?>#tindakan"><?= View::ikon('panah') ?> Tanggapi</a>
              <?php elseif ($aktif): ?>
                <a class="tombol" href="<?= e($detail) ?>#peta"><?= View::ikon('truk') ?> Lacak pesanan</a>
              <?php endif; ?>
              <a class="tombol tombol--garis" href="<?= e($detail) ?>">Detail pesanan</a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
