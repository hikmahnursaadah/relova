<?php
/**
 * Kolom foto lampiran beserta aturan dan persetujuannya (SKS 8.6, FR-LAP-05, FR-LAP-06).
 * Variabel: $idKolom (id unik input file)
 */
$maksFoto = (int) config('batas.foto_lampiran_maks');
?>
<div class="kolom">
  <label for="<?= e($idKolom) ?>">Foto pendukung <span class="redup">(opsional, maksimal <?= $maksFoto ?>)</span></label>
  <input id="<?= e($idKolom) ?>" name="foto[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
         data-maks-file="<?= $maksFoto ?>" data-wajib-setuju="<?= e($idKolom) ?>-setuju">
  <p class="bantuan">JPG, PNG, atau WEBP, maksimal 2 MB per foto. Boleh: foto kondisi atau kerusakan barang, kemasan, resi pengiriman, bukti serah terima.</p>
  <div class="pesan pesan--perhatian">
    <?= View::ikon('peringatan') ?>
    <p><strong>Jangan unggah</strong> bukti transfer atau pembayaran, tangkapan layar saldo, informasi rekening, atau data kartu pembayaran. Relova tidak memverifikasi pembayaran.</p>
  </div>
  <label class="pilihan" for="<?= e($idKolom) ?>-setuju">
    <input id="<?= e($idKolom) ?>-setuju" name="setuju_lampiran" type="checkbox" value="1" data-pesan-wajib="Centang pernyataan ini sebelum mengirim foto.">
    <span>Foto yang saya kirim tidak berisi bukti pembayaran atau data keuangan.</span>
  </label>
  <p class="galat-kolom" data-galat-untuk="setuju_lampiran"></p>
  <p class="galat-kolom" data-galat-untuk="foto"></p>
</div>
