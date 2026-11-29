<?php
/**
 * Detail produk untuk Admin (FR-ADM-05, SKS 5.3).
 * Variabel: $p, $riwayat, $dasar, $laporan, $pesanan, $konflik
 */
$sumberAdmin = in_array($p['sumber_sembunyi'], AdminModel::SUMBER_ADMIN, true);
$bisaDisembunyikan = $p['siklus'] !== 'dihapus' && !$sumberAdmin;
$bisaDihapus = in_array($p['siklus'], ['tersedia', 'terjual'], true);
$labelUkuran = ProdukModel::teksLabel($p);
?>
<nav class="jejak" aria-label="Lokasi halaman"><a href="<?= e(url('/admin/produk')) ?>"><?= View::ikon('kembali') ?> Produk</a></nav>

<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Produk #<?= (int) $p['id'] ?> · <?= e($p['kategori_nama'] . ' · ' . $p['jenis_nama'] . ' · ' . $p['tipe_nama']) ?></p>
    <h1><?= e($p['nama']) ?></h1>
    <p><?= View::status('siklus_produk', $p['siklus']) ?>
      <?= $p['visibilitas'] === 'publik' ? View::status('visibilitas', 'publik') : View::status('visibilitas', 'disembunyikan', label('sumber_sembunyi', $p['sumber_sembunyi'])) ?></p>
  </div>
  <?php if (!$konflik && $p['siklus'] !== 'dihapus'): ?>
    <a class="tombol tombol--garis" href="<?= e(url('/admin/laporan/baru?produk=' . $p['id'])) ?>">Buat laporan Admin</a>
  <?php endif; ?>
</div>

<div class="tata-detail">
  <div>
    <section class="panel" aria-labelledby="judul-data">
      <h2 id="judul-data">Data produk</h2>
      <?php if ($p['foto']): ?>
        <div data-galeri class="galeri-pesanan">
          <div class="galeri__utama"><img src="<?= e(ProdukModel::urlFoto($p['foto'][0]['path'])) ?>" alt="Foto 1 dari <?= count($p['foto']) ?>"></div>
          <?php if (count($p['foto']) > 1): ?>
            <ul class="galeri__deret" aria-label="Pilih foto">
              <?php foreach ($p['foto'] as $i => $f): ?>
                <li><button type="button" aria-current="<?= $i === 0 ? 'true' : 'false' ?>" data-besar="<?= e(ProdukModel::urlFoto($f['path'])) ?>" data-alt="Foto <?= $i + 1 ?>" aria-label="Tampilkan foto <?= $i + 1 ?>"><img src="<?= e(ProdukModel::urlFoto($f['path'])) ?>" alt="" loading="lazy"></button></li>
              <?php endforeach; ?>
            </ul>
            <p class="galeri__hitung" aria-live="polite">Foto 1 dari <?= count($p['foto']) ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <dl class="fakta">
        <dt>Seller</dt><dd><a href="<?= e(url('/admin/pengguna/' . $p['seller_id'])) ?>"><?= e($p['seller_nama']) ?></a></dd>
        <dt>Harga</dt><dd><?= e(rupiah((int) $p['harga'])) ?></dd>
        <?php if ($labelUkuran !== ''): ?><dt>Ukuran label</dt><dd><?= e($labelUkuran) ?></dd><?php endif; ?>
        <dt>Kondisi</dt><dd><?= e(label('kondisi', $p['kondisi'])) ?></dd>
        <dt>Diunggah</dt><dd><?= e(tanggal($p['dibuat_at'])) ?></dd>
      </dl>
      <h3>Deskripsi</h3>
      <p class="deskripsi"><?= e($p['deskripsi']) ?></p>
      <?php if ($p['ukuran']): ?>
        <table class="tabel-ukuran"><caption>Ukuran aktual</caption><tbody>
          <?php foreach ($p['ukuran'] as $u): ?><tr><th scope="row"><?= e($u['nama']) ?></th><td><?= $u['nilai'] !== null ? e(angkaUkuran($u['nilai'])) . '<small>cm</small>' : '—' ?></td></tr><?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-riwayat">
      <h2 id="judul-riwayat">Riwayat visibilitas</h2>
      <?php if (!$riwayat): ?><p class="redup">Belum pernah disembunyikan.</p><?php else: ?>
        <ol class="linimasa">
          <?php foreach ($riwayat as $r): ?>
            <li>
              <strong><?= e(label('visibilitas', $r['visibilitas_sesudah'])) ?><?= $r['sumber'] ? ' · ' . e(label('sumber_sembunyi', $r['sumber'])) : '' ?></strong>
              <div class="linimasa__waktu"><?= e(tanggal($r['dibuat_at'])) ?> · <?= e(ucfirst($r['pelaku_peran'])) ?><?= $r['pelaku_nama'] ? ' · ' . e($r['pelaku_nama']) : '' ?>
                <?php if ($r['laporan_id']): ?> · laporan <a href="<?= e(url('/admin/laporan/' . $r['laporan_id'])) ?>">#<?= (int) $r['laporan_id'] ?></a><?php endif; ?></div>
              <?php if ($r['alasan']): ?><p class="linimasa__alasan"><?= e($r['alasan']) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </div>

  <div>
    <section class="panel" aria-labelledby="judul-tindakan">
      <h2 id="judul-tindakan">Tindakan</h2>
      <?php if ($p['siklus'] === 'dihapus'): ?>
        <p class="redup">Produk sudah dihapus. Datanya disimpan untuk riwayat.</p>
      <?php elseif ($konflik): ?>
        <div class="pesan pesan--perhatian"><?= View::ikon('peringatan') ?><p>Produk ini milik akun pribadi Anda. Tindakan harus dilakukan Admin lain.</p></div>
      <?php else: ?>
        <?php if ($bisaDisembunyikan): ?>
          <?= View::render('admin/tindakan', [
              'aksi' => url('/api/admin/produk/' . $p['id'] . '/sembunyikan'), 'teks' => 'Sembunyikan produk', 'idForm' => 'sembunyi',
              'judul' => 'Sembunyikan produk ini?', 'penjelasan' => 'Produk tidak tampil di katalog. Seller tidak bisa memublikasikannya kembali sendiri.',
              'dasar' => $dasar, 'laporanOpsional' => true,
          ]) ?>
        <?php endif; ?>
        <?php if ($sumberAdmin): ?>
          <?= View::render('admin/tindakan', [
              'aksi' => url('/api/admin/produk/' . $p['id'] . '/tampilkan'), 'teks' => 'Publikasikan kembali', 'idForm' => 'tampil',
              'judul' => 'Publikasikan produk ini lagi?', 'penjelasan' => 'Produk kembali terlihat di katalog jika statusnya Tersedia dan akun Seller aktif.',
              'dasar' => $dasar, 'laporanOpsional' => true,
          ]) ?>
        <?php endif; ?>
        <?php if (!$bisaDihapus): ?>
          <p class="bantuan">Produk ini sedang dalam pesanan aktif, jadi belum bisa dihapus. Putuskan pesanannya lewat laporan terlebih dahulu.</p>
        <?php elseif (!$dasar): ?>
          <p class="bantuan">Menghapus produk wajib berdasar laporan yang sedang ditinjau. Buat laporan Admin, lalu mulai tinjau.</p>
        <?php else: ?>
          <?= View::render('admin/tindakan', [
              'aksi' => url('/api/admin/produk/' . $p['id'] . '/hapus'), 'teks' => 'Hapus produk', 'idForm' => 'hapus',
              'judul' => 'Hapus produk ini?', 'penjelasan' => 'Produk dihapus dari katalog secara permanen. Data tetap disimpan untuk riwayat.',
              'dasar' => $dasar, 'bahaya' => true,
          ]) ?>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-laporan">
      <h2 id="judul-laporan">Laporan</h2>
      <?php if (!$laporan): ?><p class="redup">Tidak ada laporan.</p><?php else: ?>
        <ul class="daftar-ringkas">
          <?php foreach ($laporan as $l): ?>
            <li><a href="<?= e(url('/admin/laporan/' . $l['id'])) ?>">#<?= (int) $l['id'] ?> · <?= e(label('kategori_laporan', $l['kategori'])) ?></a> <?= View::status('status_laporan', $l['status']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="judul-pesanan">
      <h2 id="judul-pesanan">Pesanan</h2>
      <?php if (!$pesanan): ?><p class="redup">Belum pernah dipesan.</p><?php else: ?>
        <ul class="daftar-ringkas">
          <?php foreach ($pesanan as $x): ?>
            <li><a href="<?= e(url('/admin/pesanan/' . $x['id'])) ?>">#<?= (int) $x['id'] ?> · <?= e($x['buyer_nama']) ?></a> <?= View::status('status_pesanan', $x['status']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
