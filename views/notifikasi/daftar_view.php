<?php
/**
 * Pusat notifikasi akun (fitur tambahan).
 * Variabel: $notifikasi, $belumDibaca
 */
?>
<div class="kepala-halaman">
  <div>
    <h1>Notifikasi</h1>
    <p>Pemberitahuan pesanan, pembayaran, pengiriman, dan ulasan untuk akun Anda.</p>
  </div>
  <?php if ($belumDibaca > 0): ?>
    <form data-api action="<?= e(url('/api/notifikasi/baca-semua')) ?>" method="post">
      <button class="tombol tombol--garis" type="submit"><?= View::ikon('centang') ?> Tandai semua dibaca</button>
    </form>
  <?php endif; ?>
</div>

<?php if (!$notifikasi): ?>
  <div class="kosong">
    <h2>Belum ada notifikasi</h2>
    <p>Notifikasi akan muncul saat ada pesanan baru, perubahan status, atau ulasan.</p>
  </div>
<?php else: ?>
  <ul class="daftar-ringkas">
    <?php foreach ($notifikasi as $n): $belum = $n['dibaca_at'] === null; ?>
      <li>
        <p class="tanpa-jarak">
          <strong><?= e($n['judul']) ?></strong>
          <?php if ($belum): ?><span class="penanda"><?= View::ikon('lonceng') ?> Baru</span><?php endif; ?>
        </p>
        <p class="tanpa-jarak kecil"><?= e(label('jenis_notifikasi', $n['jenis'])) ?> · <?= e(tanggal($n['dibuat_at'])) ?></p>
        <p class="tanpa-jarak"><?= e($n['isi']) ?></p>
        <div class="deret-tombol">
          <?php if ($n['tautan'] !== null && str_starts_with((string) $n['tautan'], '/')): ?>
            <a class="tautan-panah" href="<?= e(url($n['tautan'])) ?>">Buka <?= View::ikon('panah') ?></a>
          <?php endif; ?>
          <?php if ($belum): ?>
            <form data-api action="<?= e(url('/api/notifikasi/' . (int) $n['id'] . '/baca')) ?>" method="post">
              <button class="tombol tombol--garis tombol--kecil" type="submit">Tandai dibaca</button>
            </form>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
