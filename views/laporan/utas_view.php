<?php
/**
 * Bagian bersama: deskripsi awal, lampiran, dan utas tanggapan laporan.
 * Dipakai oleh laporan/detail (Pengguna) dan admin/laporan_detail (Admin).
 * Variabel: $l (dari LaporanModel::detailUntuk)
 */
$adalahAdmin = $l['peran_saya'] === 'admin';
$sebutPeran = static function (string $peran) use ($l): string {
    if ($peran === 'admin') {
        return 'Admin';
    }
    if ($peran === 'terlapor' && $l['kategori'] === 'koreksi_pesanan') {
        return 'Pihak lain';
    }
    return $peran === 'pelapor' ? 'Pelapor' : 'Terlapor';
};
$nama = static function (?string $nama, string $peran) use ($l, $adalahAdmin, $sebutPeran): string {
    $teks = $sebutPeran($peran);
    if ($peran === 'admin') {
        // Nama Admin hanya terlihat oleh sesama Admin.
        return $adalahAdmin && $nama !== null ? $teks . ' · ' . $nama : $teks;
    }
    if ($peran === $l['peran_saya']) {
        return $teks . ' (Anda)';
    }
    return $nama === null ? $teks . ' (identitas disembunyikan)' : $teks . ' · ' . $nama;
};
$lampiran = static function (array $daftar) use ($adalahAdmin): void {
    if (!$daftar) {
        return;
    }
    echo '<ul class="deret-lampiran">';
    foreach ($daftar as $f) {
        $u = url('/laporan/lampiran/' . $f['id']);
        echo '<li' . ($f['tidak_relevan'] ? ' data-tidak-relevan' : '') . '>';
        echo '<a href="' . e($u) . '" target="_blank" rel="noopener"><img src="' . e($u) . '" alt="Lampiran ' . (int) $f['id'] . '" loading="lazy"></a>';
        if ($f['tidak_relevan']) {
            echo '<span class="kecil redup">Ditandai tidak relevan</span>';
        }
        if ($adalahAdmin) {
            echo '<div class="deret-tombol">';
            foreach (['tidak_relevan' => ['Tandai tidak relevan', 'Batalkan tanda'], 'akses_dibatasi' => ['Batasi akses', 'Buka akses']] as $kunci => [$pasang, $lepas]) {
                $aktif = (bool) $f[$kunci];
                echo '<form data-api action="' . e(url('/api/admin/lampiran/' . $f['id'] . '/tandai')) . '" method="post">'
                   . '<input type="hidden" name="penanda" value="' . e($kunci) . '"><input type="hidden" name="nilai" value="' . ($aktif ? '0' : '1') . '">'
                   . '<button class="tombol tombol--teks tombol--kecil" type="submit">' . e($aktif ? $lepas : $pasang) . '</button></form>';
            }
            echo '</div>';
            if ($f['akses_dibatasi']) {
                echo '<span class="kecil redup">Hanya Admin dan pengunggah yang bisa melihat</span>';
            }
        }
        echo '</li>';
    }
    echo '</ul>';
};
?>
<section class="panel" aria-labelledby="judul-isi">
  <h2 id="judul-isi">Isi laporan</h2>
  <p class="redup kecil tanpa-jarak"><?= e($nama($l['pelapor_nama'], $l['sumber'] === 'admin' ? 'admin' : 'pelapor')) ?> · <?= e(tanggal($l['dibuat_at'])) ?></p>
  <p class="utas__isi"><?= e($l['deskripsi']) ?></p>
  <?php $lampiran($l['lampiran_awal']); ?>
</section>

<section class="panel" aria-labelledby="judul-utas">
  <h2 id="judul-utas">Tanggapan</h2>
  <?php if (!$l['tanggapan']): ?>
    <p class="redup">Belum ada tanggapan.</p>
  <?php else: ?>
    <ol class="utas">
      <?php foreach ($l['tanggapan'] as $t): ?>
        <li data-peran="<?= e($t['peran']) ?>" data-jenis="<?= e($t['jenis']) ?>">
          <div class="utas__kepala">
            <span><?= e($nama($t['pengirim_nama'], $t['peran'])) ?>
              <?php if ($t['jenis'] === 'permintaan_informasi'): ?> · <strong>Meminta informasi dari <?= e(['pelapor' => 'Pelapor', 'terlapor' => $sebutPeran('terlapor'), 'keduanya' => 'kedua pihak'][$t['ditujukan_ke']]) ?></strong><?php endif; ?>
              <?php if ($t['jenis'] === 'catatan_pemeriksaan'): ?> · <strong>Catatan pemeriksaan (hanya Admin)</strong><?php endif; ?>
              <?php if ($t['jenis'] === 'hasil'): ?> · <strong>Keputusan</strong><?php endif; ?>
            </span>
            <time datetime="<?= e($t['dibuat_at']) ?>"><?= e(tanggal($t['dibuat_at'])) ?></time>
          </div>
          <p class="utas__isi"><?= e($t['isi']) ?></p>
          <?php $lampiran($t['lampiran']); ?>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
