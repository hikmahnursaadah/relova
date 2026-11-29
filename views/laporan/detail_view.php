<?php
/**
 * Detail laporan untuk pelapor atau terlapor (FR-LAP-07 s.d. FR-LAP-09).
 * Variabel: $l
 */
$b = config('batas');
$sebagai = $l['peran_saya'] === 'pelapor' ? 'pelapor' : ($l['kategori'] === 'koreksi_pesanan' ? 'pihak lain' : 'terlapor');
?>
<nav class="jejak" aria-label="Lokasi halaman">
  <a href="<?= e(url('/laporan' . ($l['peran_saya'] === 'terlapor' ? '?tab=melibatkan' : ''))) ?>"><?= View::ikon('kembali') ?> Laporan</a>
</nav>

<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Laporan #<?= (int) $l['id'] ?> · Anda sebagai <?= e($sebagai) ?></p>
    <h1><?= e(label('kategori_laporan', $l['kategori'])) ?></h1>
    <p><?= View::status('status_laporan', $l['status']) ?>
      <?php if ($l['perlu_tanggapan']): ?><span class="penanda"><?= View::ikon('jam') ?> Perlu tanggapan Anda</span><?php endif; ?></p>
  </div>
</div>

<div class="tata-detail">
  <div>
    <?php if ($l['perlu_tanggapan']): ?>
      <div class="pesan pesan--perhatian" role="status">
        <?= View::ikon('info') ?>
        <p>Admin meminta informasi tambahan dari Anda. Balas lewat kolom tanggapan di bawah.</p>
      </div>
    <?php endif; ?>

    <?php require __DIR__ . '/utas_view.php'; ?>

    <?php if ($l['bisa_ditanggapi']): ?>
      <section class="panel" aria-labelledby="judul-tanggapi">
        <h2 id="judul-tanggapi">Kirim tanggapan</h2>
        <form class="form" data-api action="<?= e(url('/api/laporan/' . $l['id'] . '/tanggapan')) ?>" method="post" enctype="multipart/form-data" novalidate>
          <div class="pesan" data-pesan-form hidden></div>
          <div class="kolom">
            <label for="isi">Tanggapan</label>
            <textarea id="isi" name="isi" rows="4" required maxlength="<?= $b['tanggapan_laporan']['maks'] ?>" data-pesan-wajib="Tulis tanggapan Anda."></textarea>
            <p class="bantuan"><span data-hitung-untuk="isi"></span> karakter. Tanggapan tidak bisa diubah atau dihapus setelah dikirim.</p>
            <p class="galat-kolom" data-galat-untuk="isi"></p>
          </div>
          <?= View::render('laporan/lampiran', ['idKolom' => 'foto']) ?>
          <div><button class="tombol" type="submit" data-memuat="Mengirim">Kirim tanggapan</button></div>
        </form>
      </section>
    <?php else: ?>
      <div class="pesan pesan--info"><?= View::ikon('info') ?><p>Laporan sudah <?= e(mb_strtolower(label('status_laporan', $l['status']))) ?>. Tanggapan baru tidak bisa dikirim.</p></div>
    <?php endif; ?>
  </div>

  <aside>
    <section class="panel" aria-labelledby="judul-ringkas">
      <h2 id="judul-ringkas">Ringkasan</h2>
      <dl class="fakta">
        <dt>Dibuat</dt><dd><?= e(tanggal($l['dibuat_at'])) ?></dd>
        <dt>Sumber</dt><dd><?= $l['sumber'] === 'admin' ? 'Admin' : 'Pengguna' ?></dd>
        <?php if ($l['pesanan_id']): ?>
          <dt>Pesanan</dt><dd><a href="<?= e(url('/pesanan/' . $l['pesanan_id'])) ?>">#<?= (int) $l['pesanan_id'] ?> · <?= e($l['pesanan_produk']) ?></a><br><?= View::status('status_pesanan', $l['pesanan_status']) ?></dd>
        <?php elseif ($l['produk_id']): ?>
          <dt>Produk</dt><dd><?= e($l['produk_nama']) ?></dd>
        <?php endif; ?>
        <?php if ($l['terlapor_nama'] && $l['peran_saya'] === 'pelapor'): ?>
          <dt><?= $l['kategori'] === 'koreksi_pesanan' ? 'Pihak lain' : 'Terlapor' ?></dt><dd><?= e($l['terlapor_nama']) ?></dd>
        <?php endif; ?>
        <?php if ($l['hasil_kode']): ?>
          <dt>Hasil verifikasi</dt><dd><?= e(label('hasil_laporan', $l['hasil_kode'])) ?></dd>
        <?php endif; ?>
      </dl>
      <?php if ($l['anonim']): ?><p class="bantuan">Untuk laporan produk, identitas pelapor tidak ditampilkan kepada penjual.</p><?php endif; ?>
    </section>
  </aside>
</div>
