<?php
/**
 * Form tindakan Admin yang wajib berdasar laporan (BRL-21).
 * Variabel: $aksi (URL API), $teks (label tombol), $judul, $penjelasan, $dasar (laporan Sedang Ditinjau) ATAU $laporanId,
 *           $laporanOpsional (bool, hanya untuk sembunyikan/publikasikan produk),
 *           $bahaya (bool), $tambahan (HTML kolom tambahan, opsional), $idForm
 */
$b = config('batas.keterangan_alasan');
$tambahan ??= '';
$bahaya ??= false;
$laporanOpsional ??= false;
?>
<details class="lipat">
  <summary><?= e($teks) ?></summary>
  <form class="form" data-api action="<?= e($aksi) ?>" method="post" novalidate
        data-konfirmasi data-konfirmasi-judul="<?= e($judul) ?>" data-konfirmasi-teks="<?= e($penjelasan) ?>"
        data-konfirmasi-tombol="<?= e($teks) ?>" <?= $bahaya ? 'data-konfirmasi-bahaya="ya"' : '' ?>>
    <div class="pesan" data-pesan-form hidden></div>
    <?php if (isset($laporanId)): ?>
      <input type="hidden" name="laporan_id" value="<?= (int) $laporanId ?>">
    <?php else: ?>
      <div class="kolom">
        <label for="<?= e($idForm) ?>-laporan">Laporan dasar<?= $laporanOpsional ? ' <span class="redup">(opsional)</span>' : '' ?></label>
        <select id="<?= e($idForm) ?>-laporan" name="laporan_id" <?= $laporanOpsional ? '' : 'required' ?> data-pesan-wajib="Pilih laporan yang menjadi dasar tindakan.">
          <option value=""><?= $laporanOpsional ? 'Tanpa laporan' : 'Pilih laporan yang sedang ditinjau' ?></option>
          <?php foreach ($dasar as $l): ?>
            <option value="<?= (int) $l['id'] ?>">#<?= (int) $l['id'] ?> · <?= e(label('kategori_laporan', $l['kategori'])) ?> · <?= e(label('status_laporan', $l['status'])) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="galat-kolom" data-galat-untuk="laporan_id"></p>
      </div>
    <?php endif; ?>
    <?= $tambahan ?>
    <div class="kolom">
      <label for="<?= e($idForm) ?>-alasan"><?= isset($labelAlasan) ? e($labelAlasan) : 'Alasan' ?></label>
      <textarea id="<?= e($idForm) ?>-alasan" name="<?= e($namaAlasan ?? 'alasan') ?>" rows="3" required minlength="<?= $b['min'] ?>" maxlength="<?= $b['maks'] ?>"></textarea>
      <p class="bantuan"><span data-hitung-untuk="<?= e($idForm) ?>-alasan"></span> karakter. Alasan tercatat di Riwayat Aktivitas dan tidak bisa diubah.</p>
      <p class="galat-kolom" data-galat-untuk="<?= e($namaAlasan ?? 'alasan') ?>"></p>
    </div>
    <div><button class="tombol<?= $bahaya ? ' tombol--bahaya' : '' ?>" type="submit" data-memuat="Memproses"><?= e($teks) ?></button></div>
  </form>
</details>
