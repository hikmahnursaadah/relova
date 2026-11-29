<?php
/** Riwayat Aktivitas Admin (FR-ADM-15, SKS 9.2). Variabel: $f, $hasil, $daftarAdmin, $halaman, $per */
$tautanObjek = static function (string $tipe, int $id): string {
    $alamat = ['akun' => '/admin/pengguna/', 'produk' => '/admin/produk/', 'pesanan' => '/admin/pesanan/', 'laporan' => '/admin/laporan/'][$tipe] ?? null;
    $teks = ucfirst($tipe) . ' #' . $id;
    return $alamat === null ? e($teks) : '<a href="' . e(url($alamat . $id)) . '">' . e($teks) . '</a>';
};
$ringkasJson = static function (?string $json): string {
    if ($json === null) {
        return '';
    }
    $data = json_decode($json, true) ?: [];
    $bagian = [];
    foreach ($data as $k => $v) {
        $bagian[] = $k . ': ' . (is_bool($v) ? ($v ? 'ya' : 'tidak') : (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)));
    }
    return implode(', ', $bagian);
};
$ikonObjek = ['akun' => 'profil', 'produk' => 'baju', 'pesanan' => 'tas', 'laporan' => 'bendera', 'struktur' => 'label'];
?>
<header class="kepala-admin kepala-admin--hias">
  <div>
    <h1>Riwayat Aktivitas</h1>
    <p>Semua tindakan Admin tercatat di sini dan tidak bisa diubah atau dihapus.</p>
  </div>
  <?= View::render('admin/ilustrasi', ['nama' => 'papan']) ?>
</header>

<section class="kartu-admin">
  <form class="saring-admin" method="get" action="<?= e(url('/admin/aktivitas')) ?>">
    <label class="sr-only" for="tindakan">Tindakan</label>
    <select id="tindakan" name="tindakan" data-kirim-saat-ubah>
      <option value="">Semua tindakan</option>
      <?php foreach (AktivitasAdminModel::TINDAKAN as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['tindakan'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
    <label class="sr-only" for="admin">Admin</label>
    <select id="admin" name="admin" data-kirim-saat-ubah>
      <option value="">Semua Admin</option>
      <?php foreach ($daftarAdmin as $a): ?><option value="<?= (int) $a['id'] ?>" <?= $f['admin'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['nama']) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="tombol tombol--kecil" type="submit">Terapkan</button></noscript>
  </form>

  <?php if (!$hasil['baris']): ?>
    <div class="kosong"><h2>Belum ada aktivitas</h2><p>Tindakan Admin akan tercatat di sini.</p></div>
  <?php else: ?>
    <ol class="jejak-admin jejak-admin--penuh">
      <?php foreach ($hasil['baris'] as $x): ?>
        <li>
          <span class="jejak-admin__ikon"><?= View::ikon($ikonObjek[$x['objek_tipe']] ?? 'info') ?></span>
          <div class="jejak-admin__isi">
            <p><strong><?= e($x['admin_nama']) ?></strong> · <?= e(AktivitasAdminModel::TINDAKAN[$x['tindakan']] ?? $x['tindakan']) ?> · <?= $tautanObjek($x['objek_tipe'], (int) $x['objek_id']) ?>
              <?php if ($x['laporan_id']): ?> · dari <a href="<?= e(url('/admin/laporan/' . $x['laporan_id'])) ?>">Laporan #<?= (int) $x['laporan_id'] ?></a><?php endif; ?></p>
            <small><?= e(tanggal($x['dibuat_at'])) ?></small>
            <?php if ($x['nilai_sebelum'] || $x['nilai_sesudah']): ?>
              <p class="jejak-admin__ubah"><?php if ($x['nilai_sebelum']): ?><span class="redup"><?= e($ringkasJson($x['nilai_sebelum'])) ?></span> → <?php endif; ?><?= e($ringkasJson($x['nilai_sesudah'])) ?></p>
            <?php endif; ?>
            <?php if ($x['alasan'] !== null): ?><p class="jejak-admin__alasan">“<?= e($x['alasan']) ?>”</p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
    <?= View::render('admin/paginasi', ['total' => $hasil['total'], 'halaman' => $halaman, 'per' => $per, 'jumlahTampil' => count($hasil['baris'])]) ?>
  <?php endif; ?>
</section>
