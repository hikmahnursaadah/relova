<?php
/**
 * Daftar laporan Pengguna: "Laporan Saya" dan "Melibatkan Saya" (FR-LAP-06).
 * Variabel: $tab, $laporan, $perluLain
 */
$jumlahPerlu = static fn (array $daftar): int => count(array_filter($daftar, static fn ($x) => (bool) $x['perlu_tanggapan']));
$perluSini = $jumlahPerlu($laporan);
$perluSana = $jumlahPerlu($perluLain);
$tab2 = [
    'saya'       => ['Laporan Saya', $tab === 'saya' ? $perluSini : $perluSana],
    'melibatkan' => ['Melibatkan Saya', $tab === 'melibatkan' ? $perluSini : $perluSana],
];
?>
<div class="kepala-halaman">
  <div>
    <h1>Laporan</h1>
    <p>Laporkan masalah pesanan, produk, atau pengguna lain. Admin memeriksa setiap laporan.</p>
  </div>
  <a class="tombol tombol--garis" href="<?= e(url('/laporan/baru')) ?>"><?= View::ikon('bendera') ?> Laporan lainnya</a>
</div>

<ul class="tab">
  <?php foreach ($tab2 as $kunci => [$teks, $angka]): ?>
    <li><a href="<?= e(url('/laporan' . ($kunci === 'melibatkan' ? '?tab=melibatkan' : ''))) ?>" <?= $tab === $kunci ? 'aria-current="page"' : '' ?>>
      <?= e($teks) ?><?php if ($angka > 0): ?> <span class="penanda" aria-label="<?= $angka ?> perlu tanggapan"><?= $angka ?></span><?php endif; ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if ($tab === 'saya'): ?>
  <p class="bantuan">Untuk melaporkan pesanan atau produk, buka halaman pesanan atau produknya lalu pilih "Laporkan".</p>
<?php else: ?>
  <p class="bantuan">Laporan dari pengguna lain atau Admin yang menyebut Anda. Anda bisa memberi tanggapan selama laporan belum selesai.</p>
<?php endif; ?>

<?php if (!$laporan): ?>
  <div class="kosong">
    <h2><?= $tab === 'saya' ? 'Anda belum membuat laporan' : 'Tidak ada laporan yang melibatkan Anda' ?></h2>
    <p><?= $tab === 'saya' ? 'Semoga semua transaksi Anda lancar.' : 'Laporan yang menyebut akun Anda akan muncul di sini.' ?></p>
  </div>
<?php else: ?>
  <div class="tabel-gulir">
    <table class="tabel">
      <thead><tr><th scope="col">No.</th><th scope="col">Kategori</th><th scope="col">Rujukan</th><th scope="col">Status</th><th scope="col">Diperbarui</th></tr></thead>
      <tbody>
        <?php foreach ($laporan as $l): ?>
          <tr>
            <td><a href="<?= e(url('/laporan/' . $l['id'])) ?>">#<?= (int) $l['id'] ?></a></td>
            <td><?= e(label('kategori_laporan', $l['kategori'])) ?><?= $l['sumber'] === 'admin' ? ' <span class="redup kecil">(dari Admin)</span>' : '' ?></td>
            <td><?php if ($l['pesanan_id']): ?>Pesanan #<?= (int) $l['pesanan_id'] ?> · <?= e($l['pesanan_produk']) ?>
                <?php elseif ($l['produk_id']): ?>Produk: <?= e($l['produk_nama']) ?>
                <?php else: ?><span class="redup">—</span><?php endif; ?></td>
            <td><?= View::status('status_laporan', $l['status']) ?>
              <?php if ($l['perlu_tanggapan']): ?><span class="penanda"><?= View::ikon('jam') ?> Perlu tanggapan Anda</span><?php endif; ?></td>
            <td><?= e(tanggal($l['diubah_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
