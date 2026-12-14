<?php
/**
 * Form ulasan pembeli (fitur tambahan). Hanya untuk pesanan Selesai yang belum diulas.
 * Variabel: $p
 */
?>
<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Pesanan #<?= (int) $p['id'] ?></p>
    <h1>Beri Ulasan</h1>
    <p><?= e($p['produk_nama']) ?> dari <?= e($p['seller_nama']) ?></p>
  </div>
  <a class="tombol tombol--garis" href="<?= e(url('/pesanan/' . (int) $p['id'])) ?>"><?= View::ikon('kembali') ?> Kembali ke pesanan</a>
</div>

<div class="pesan pesan--info">
  <?= View::ikon('info') ?>
  <p>Ulasan hanya bisa diberikan sekali untuk setiap pesanan Selesai. Penilaian Anda membantu pembeli lain.</p>
</div>

<form class="form" data-api action="<?= e(url('/api/pesanan/' . (int) $p['id'] . '/ulasan')) ?>" method="post" novalidate>
  <div class="pesan" data-pesan-form hidden></div>

  <fieldset class="kolom">
    <legend>Nilai</legend>
    <div class="grup-pilihan">
      <?php for ($i = 1; $i <= 5; $i++): ?>
        <label class="pilihan">
          <input type="radio" name="rating" value="<?= $i ?>" required data-pesan-wajib="Pilih nilai ulasan.">
          <span><?= $i ?> bintang</span>
        </label>
      <?php endfor; ?>
    </div>
    <p class="galat-kolom" data-galat-untuk="rating"></p>
  </fieldset>

  <div class="kolom">
    <label for="komentar">Komentar <span class="redup">(opsional)</span></label>
    <textarea id="komentar" name="komentar" rows="4" maxlength="<?= (int) config('batas.komentar_ulasan.maks') ?>"
              placeholder="Ceritakan kondisi barang dan pengalaman bertransaksi."></textarea>
    <p class="bantuan"><span data-hitung-untuk="komentar"></span> karakter.</p>
    <p class="galat-kolom" data-galat-untuk="komentar"></p>
  </div>

  <div><button class="tombol" type="submit" data-memuat="Menyimpan">Kirim ulasan</button></div>
</form>
