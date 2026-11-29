<?php
/**
 * Detail Pengguna untuk Admin (FR-ADM-02 s.d. FR-ADM-04).
 * Variabel: $a, $pesananAktif (PesananModel::aktifMilikAkun), $dasar (laporan Sedang Ditinjau dengan akun ini sebagai terlapor), $konflik
 */
$ditangguhkan = $a['status'] === 'ditangguhkan';
$opsiAlasan = '<div class="kolom"><label for="tangguh-kode">Alasan penangguhan</label><select id="tangguh-kode" name="alasan_kode" required data-pesan-wajib="Pilih alasan penangguhan."><option value="">Pilih alasan</option>';
foreach (daftar('alasan_penangguhan') as $k => $t) {
    $opsiAlasan .= '<option value="' . e($k) . '">' . e($t) . '</option>';
}
$opsiAlasan .= '</select><p class="galat-kolom" data-galat-untuk="alasan_kode"></p></div>';
?>
<nav class="jejak" aria-label="Lokasi halaman"><a href="<?= e(url('/admin/pengguna')) ?>"><?= View::ikon('kembali') ?> Pengguna</a></nav>

<div class="kepala-halaman">
  <div>
    <h1><?= e($a['nama']) ?></h1>
    <p><?= View::status('status_akun', $a['status']) ?> · terdaftar <?= e(tanggal($a['dibuat_at'], false)) ?></p>
  </div>
  <?php if (!$konflik): ?>
    <a class="tombol tombol--garis" href="<?= e(url('/admin/laporan/baru?akun=' . $a['id'])) ?>">Buat laporan Admin</a>
  <?php endif; ?>
</div>

<?php if ($ditangguhkan && $pesananAktif): ?>
  <div class="pesan pesan--perhatian" role="status">
    <?= View::ikon('peringatan') ?>
    <div>
      <p class="tanpa-jarak"><strong><?= count($pesananAktif) ?> pesanan aktif</strong> milik akun ini perlu ditinjau. Putuskan dilanjutkan atau dibatalkan dari laporan penangguhannya.</p>
      <ul class="daftar-ringkas">
        <?php foreach ($pesananAktif as $p): ?>
          <li><a href="<?= e(url('/admin/pesanan/' . $p['id'])) ?>">#<?= (int) $p['id'] ?> · <?= e($p['produk_nama']) ?></a>
            <span><span class="redup kecil"><?= (int) $p['buyer_id'] === (int) $a['id'] ? 'Sebagai Buyer' : 'Sebagai Seller' ?></span> <?= View::status('status_pesanan', $p['status']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>

<div class="tata-detail">
  <div>
    <section class="panel" aria-labelledby="judul-data">
      <h2 id="judul-data">Data akun</h2>
      <dl class="fakta">
        <dt>Email</dt><dd><?= e($a['email']) ?></dd>
        <dt>Telepon</dt><dd><?= $a['telepon'] ? e($a['telepon']) : '<span class="redup">Hanya terlihat saat ada laporan aktif yang melibatkan akun ini</span>' ?></dd>
        <dt>Produk</dt><dd><?= count($a['produk']) ?></dd>
        <dt>Pesanan aktif</dt><dd><?= count($pesananAktif) ?></dd>
      </dl>
    </section>

    <section class="panel" aria-labelledby="judul-pesanan">
      <h2 id="judul-pesanan">Pesanan</h2>
      <?php if (!$a['pesanan']): ?><p class="redup">Belum ada pesanan.</p><?php else: ?>
        <ul class="daftar-ringkas">
          <?php foreach ($a['pesanan'] as $p): ?>
            <li><a href="<?= e(url('/admin/pesanan/' . $p['id'])) ?>">#<?= (int) $p['id'] ?> · <?= e($p['produk_nama']) ?></a>
              <span><span class="redup kecil"><?= (int) $p['buyer_id'] === (int) $a['id'] ? 'Sebagai Buyer' : 'Sebagai Seller' ?></span> <?= View::status('status_pesanan', $p['status']) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-produk">
      <h2 id="judul-produk">Produk</h2>
      <?php if (!$a['produk']): ?><p class="redup">Belum ada produk.</p><?php else: ?>
        <ul class="daftar-ringkas">
          <?php foreach ($a['produk'] as $p): ?>
            <li><a href="<?= e(url('/admin/produk/' . $p['id'])) ?>"><?= e($p['nama']) ?></a>
              <span><?= View::status('siklus_produk', $p['siklus']) ?><?php if ($p['visibilitas'] === 'disembunyikan'): ?> <?= View::status('visibilitas', 'disembunyikan', label('sumber_sembunyi', $p['sumber_sembunyi'])) ?><?php endif; ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <div>
    <section class="panel" aria-labelledby="judul-tindakan">
      <h2 id="judul-tindakan">Tindakan</h2>
      <?php if ($konflik): ?>
        <div class="pesan pesan--perhatian"><?= View::ikon('peringatan') ?><p>Ini akun pribadi Anda. Tindakan terhadap akun ini harus dilakukan Admin lain.</p></div>
      <?php elseif (!$dasar): ?>
        <p class="redup">Belum ada laporan Sedang Ditinjau yang menyebut akun ini sebagai terlapor. Penangguhan dan pemulihan wajib berdasar laporan: buat laporan Admin atau tinjau laporan yang ada, lalu kembali ke sini.</p>
      <?php elseif ($ditangguhkan): ?>
        <?= View::render('admin/tindakan', [
            'aksi' => url('/api/admin/pengguna/' . $a['id'] . '/pulihkan'), 'teks' => 'Pulihkan akun', 'idForm' => 'pulihkan',
            'judul' => 'Pulihkan akun ini?', 'penjelasan' => 'Akun bisa masuk lagi. Produknya tetap tersembunyi; periksa dan publikasikan kembali satu per satu.',
            'dasar' => $dasar,
        ]) ?>
      <?php else: ?>
        <?php if ($pesananAktif): ?>
          <p class="bantuan">Akun ini punya <?= count($pesananAktif) ?> pesanan aktif. Setelah ditangguhkan, pesanan itu ditinjau dari laporan yang sama.</p>
        <?php endif; ?>
        <?= View::render('admin/tindakan', [
            'aksi' => url('/api/admin/pengguna/' . $a['id'] . '/tangguhkan'), 'teks' => 'Tangguhkan akun', 'idForm' => 'tangguh',
            'judul' => 'Tangguhkan akun ini?', 'penjelasan' => 'Akun langsung keluar dan tidak bisa masuk. Produk Tersedia miliknya disembunyikan dari katalog.',
            'dasar' => $dasar, 'bahaya' => true, 'tambahan' => $opsiAlasan, 'namaAlasan' => 'keterangan', 'labelAlasan' => 'Keterangan',
        ]) ?>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-laporan">
      <h2 id="judul-laporan">Laporan</h2>
      <?php if (!$a['laporan']): ?><p class="redup">Tidak ada laporan.</p><?php else: ?>
        <ul class="daftar-ringkas">
          <?php foreach ($a['laporan'] as $l): ?>
            <li><a href="<?= e(url('/admin/laporan/' . $l['id'])) ?>">#<?= (int) $l['id'] ?> · <?= e(label('kategori_laporan', $l['kategori'])) ?></a>
              <span><span class="redup kecil"><?= (int) $l['terlapor_id'] === (int) $a['id'] ? 'Terlapor' : 'Pelapor' ?></span> <?= View::status('status_laporan', $l['status']) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-tangguh">
      <h2 id="judul-tangguh">Riwayat penangguhan</h2>
      <?php if (!$a['penangguhan']): ?><p class="redup">Belum pernah ditangguhkan.</p><?php else: ?>
        <ol class="linimasa">
          <?php foreach ($a['penangguhan'] as $t): ?>
            <li>
              <strong><?= e(label('alasan_penangguhan', $t['alasan'])) ?></strong>
              <div class="linimasa__waktu"><?= e(tanggal($t['ditangguhkan_at'])) ?> · oleh <?= e($t['admin_nama']) ?> · laporan <a href="<?= e(url('/admin/laporan/' . $t['laporan_id'])) ?>">#<?= (int) $t['laporan_id'] ?></a></div>
              <p class="linimasa__alasan"><?= e($t['keterangan']) ?></p>
              <?php if ($t['dipulihkan_at']): ?><p class="linimasa__alasan">Dipulihkan <?= e(tanggal($t['dipulihkan_at'])) ?> oleh <?= e($t['pemulih_nama']) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </div>
</div>
