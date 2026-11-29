<?php
/** Antrean laporan Admin (FR-LAP-10, SKS 15.5). Variabel: $f, $hasil, $jumlah, $halaman, $per */
$akun = Auth::akun();
?>
<header class="kepala-admin kepala-admin--hias">
  <div>
    <h1>Laporan</h1>
    <p>Diurutkan dari yang paling lama menunggu. Batas pemeriksaan <?= (int) config('waktu.batas_laporan_jam') ?> jam.</p>
  </div>
  <?= View::render('admin/ilustrasi', ['nama' => 'laporan']) ?>
</header>

<?php $ikonStatus = ['menunggu_pemeriksaan' => 'jam', 'sedang_ditinjau' => 'cari', 'menunggu_informasi' => 'info', 'tuntas' => 'centang', 'ditutup' => 'tutup']; ?>
<ul class="angka-admin angka-admin--status">
  <li><a class="angka-admin__kartu<?= $f['status'] === '' && !$f['semua'] ? ' is-pilih' : '' ?>" href="<?= e(url('/admin/laporan')) ?>"<?= $f['status'] === '' && !$f['semua'] ? ' aria-current="page"' : '' ?>>
    <span class="angka-admin__ikon"><?= View::ikon('bendera') ?></span><strong><?= (int) $jumlah['menunggu_pemeriksaan'] + (int) $jumlah['sedang_ditinjau'] + (int) $jumlah['menunggu_informasi'] ?></strong><span class="angka-admin__label">Aktif (belum selesai)</span></a></li>
  <?php foreach (daftar('status_laporan') as $k => $t): ?>
    <li><a class="angka-admin__kartu<?= $f['status'] === $k ? ' is-pilih' : '' ?>" href="<?= e(url('/admin/laporan?status=' . $k)) ?>"<?= $f['status'] === $k ? ' aria-current="page"' : '' ?>>
      <span class="angka-admin__ikon"><?= View::ikon($ikonStatus[$k] ?? 'info') ?></span><strong><?= (int) $jumlah[$k] ?></strong><span class="angka-admin__label"><?= e($t) ?></span></a></li>
  <?php endforeach; ?>
  <li><a class="angka-admin__kartu<?= $f['semua'] && $f['status'] === '' ? ' is-pilih' : '' ?>" href="<?= e(url('/admin/laporan?semua=1')) ?>"<?= $f['semua'] && $f['status'] === '' ? ' aria-current="page"' : '' ?>>
    <span class="angka-admin__ikon"><?= View::ikon('garis-tiga') ?></span><strong><?= array_sum(array_map('intval', $jumlah)) ?></strong><span class="angka-admin__label">Semua laporan</span></a></li>
</ul>

<section class="kartu-admin">
<div class="kartu-admin__kepala">
<h2><?= (int) $hasil['total'] ?> laporan</h2>
<form class="saring-admin saring-admin--ringkas" method="get" action="<?= e(url('/admin/laporan')) ?>">
  <?php if ($f['status'] !== ''): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
  <?php if ($f['semua']): ?><input type="hidden" name="semua" value="1"><?php endif; ?>
  <label class="sr-only" for="kategori">Kategori</label>
  <select id="kategori" name="kategori" data-kirim-saat-ubah>
    <option value="">Semua kategori</option>
    <?php foreach (daftar('kategori_laporan') as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['kategori'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <noscript><button class="tombol tombol--kecil" type="submit">Terapkan</button></noscript>
</form>
</div>

<?php if (!$hasil['baris']): ?>
  <div class="kosong"><h2>Antrean kosong</h2><p>Tidak ada laporan dengan filter ini.</p></div>
<?php else: ?>
  <div class="tabel-gulir">
    <table class="tabel tabel-admin">
      <thead><tr><th scope="col">No.</th><th scope="col">Kategori</th><th scope="col">Pelapor</th><th scope="col">Terlapor</th><th scope="col">Status</th><th scope="col">Masuk</th><th scope="col">Penanda</th></tr></thead>
      <tbody>
        <?php foreach ($hasil['baris'] as $l): $konflikSaya = LaporanModel::adaKonflikUntuk($akun, $l); ?>
          <tr>
            <td><a href="<?= e(url('/admin/laporan/' . $l['id'])) ?>"><strong>#<?= (int) $l['id'] ?></strong></a></td>
            <td><?= e(label('kategori_laporan', $l['kategori'])) ?></td>
            <td><?= $l['sumber'] === 'admin' ? 'Admin · ' . e($l['pelapor_nama']) : e($l['pelapor_nama']) ?></td>
            <td><?= $l['terlapor_nama'] !== null ? e($l['terlapor_nama']) : '<span class="redup">—</span>' ?></td>
            <td><?= View::status('status_laporan', $l['status']) ?></td>
            <td><?= e(tanggal($l['dibuat_at'])) ?></td>
            <td>
              <?php if ($l['lewat_batas']): ?><span class="status status--gagal">Melewati Batas Waktu</span><?php endif; ?>
              <?php if ($konflikSaya): ?><span class="status status--perhatian">Melibatkan akun Anda</span>
              <?php elseif ($l['konflik_kepentingan']): ?><span class="status status--netral">Melibatkan akun Admin</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= View::render('admin/paginasi', ['total' => $hasil['total'], 'halaman' => $halaman, 'per' => $per, 'jumlahTampil' => count($hasil['baris'])]) ?>
<?php endif; ?>
</section>
