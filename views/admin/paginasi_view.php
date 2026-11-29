<?php
/**
 * Paginasi daftar Admin. Variabel: $total, $halaman, $per, $jumlahTampil (opsional).
 * Parameter alamat lain dipertahankan.
 */
$jumlah = max(1, (int) ceil($total / max(1, $per)));
$jumlahTampil ??= null;
$alamat = static function (int $h): string {
    $q = $_GET;
    $q['halaman'] = $h;
    return url(Router::pathSekarang() . '?' . http_build_query($q));
};
$tampil = array_unique(array_filter([1, $halaman - 2, $halaman - 1, $halaman, $halaman + 1, $halaman + 2, $jumlah], static fn ($h) => $h >= 1 && $h <= $jumlah));
sort($tampil);
$dari = $total > 0 ? ($halaman - 1) * $per + 1 : 0;
$sampai = $jumlahTampil !== null ? $dari + $jumlahTampil - 1 : min($total, $halaman * $per);
?>
<div class="kaki-tabel">
  <p class="sel-kecil">Menampilkan <?= $dari ?>–<?= max($dari, $sampai) ?> dari <?= (int) $total ?> data</p>
  <?php if ($jumlah > 1): ?>
    <nav aria-label="Halaman">
      <ul class="paginasi">
        <li><?php if ($halaman > 1): ?><a href="<?= e($alamat($halaman - 1)) ?>" aria-label="Halaman sebelumnya"><?= View::ikon('kembali') ?></a><?php else: ?><span class="redup" aria-hidden="true"><?= View::ikon('kembali') ?></span><?php endif; ?></li>
        <?php $sebelum = 0; foreach ($tampil as $h): ?>
          <?php if ($h - $sebelum > 1): ?><li><span aria-hidden="true">…</span></li><?php endif; ?>
          <li><?php if ($h === $halaman): ?><span aria-current="page"><?= $h ?></span><?php else: ?><a href="<?= e($alamat($h)) ?>"><?= $h ?></a><?php endif; ?></li>
        <?php $sebelum = $h; endforeach; ?>
        <li><?php if ($halaman < $jumlah): ?><a href="<?= e($alamat($halaman + 1)) ?>" aria-label="Halaman berikutnya"><?= View::ikon('panah') ?></a><?php else: ?><span class="redup" aria-hidden="true"><?= View::ikon('panah') ?></span><?php endif; ?></li>
      </ul>
    </nav>
  <?php endif; ?>
</div>
