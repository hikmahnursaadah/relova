<?php
/**
 * Laporan buatan Admin dari Detail Pengguna, Produk, atau Pesanan (asumsi Tahap 0).
 * Variabel: $rujukan ['jenis' => akun|produk|pesanan, 'data' => ...], $pihak (id => label, khusus pesanan)
 */
$b = config('batas.deskripsi_laporan');
$d = $rujukan['data'];
$jenis = $rujukan['jenis'];
$kategori = daftar('kategori_laporan');
unset($kategori['penerimaan_belum_dikonfirmasi']);
if ($jenis !== 'pesanan') {
    unset($kategori['masalah_pesanan'], $kategori['koreksi_pesanan'], $kategori['masalah_buyer']);
}
if ($jenis !== 'produk' && $jenis !== 'pesanan') {
    unset($kategori['masalah_produk']);
}
$kembali = ['akun' => '/admin/pengguna/', 'produk' => '/admin/produk/', 'pesanan' => '/admin/pesanan/'][$jenis] . $d['id'];
?>
<nav class="jejak" aria-label="Lokasi halaman"><a href="<?= e(url($kembali)) ?>"><?= View::ikon('kembali') ?> Kembali</a></nav>

<div class="kepala-halaman">
  <div>
    <h1>Buat laporan Admin</h1>
    <p>Laporan ini menjadi dasar tindakan Admin dan langsung berstatus Sedang Ditinjau.</p>
  </div>
</div>

<form class="form panel" data-api action="<?= e(url('/api/admin/laporan')) ?>" method="post" novalidate
      data-konfirmasi data-konfirmasi-judul="Buat laporan ini?" data-konfirmasi-teks="Terlapor bisa melihat laporan ini dan memberi tanggapan." data-konfirmasi-tombol="Ya, buat laporan">
  <div class="pesan" data-pesan-form hidden></div>
  <?php if ($jenis === 'pesanan'): ?>
    <input type="hidden" name="pesanan_id" value="<?= (int) $d['id'] ?>">
    <p>Pesanan <strong>#<?= (int) $d['id'] ?> · <?= e($d['produk_nama']) ?></strong></p>
    <fieldset class="kolom"><legend>Terlapor</legend>
      <div class="grup-pilihan">
        <label class="pilihan"><input type="radio" name="terlapor_id" value="" checked><span>Tidak ada (tentang pesanannya)</span></label>
        <?php foreach ($pihak as $id => $teks): ?>
          <label class="pilihan"><input type="radio" name="terlapor_id" value="<?= (int) $id ?>"><span><?= e($teks) ?></span></label>
        <?php endforeach; ?>
      </div>
      <p class="bantuan">Penangguhan akun hanya bisa dilakukan dari laporan yang menyebut akun itu sebagai terlapor.</p>
      <p class="galat-kolom" data-galat-untuk="terlapor_id"></p>
    </fieldset>
  <?php elseif ($jenis === 'produk'): ?>
    <input type="hidden" name="produk_id" value="<?= (int) $d['id'] ?>">
    <input type="hidden" name="terlapor_id" value="<?= (int) $d['seller_id'] ?>">
    <p>Produk <strong><?= e($d['nama']) ?></strong> · Seller <?= e($d['seller_nama']) ?> (terlapor)</p>
  <?php else: ?>
    <input type="hidden" name="terlapor_id" value="<?= (int) $d['id'] ?>">
    <p>Akun <strong><?= e($d['nama']) ?></strong> (terlapor)</p>
  <?php endif; ?>

  <div class="kolom">
    <label for="kategori">Kategori</label>
    <select id="kategori" name="kategori" required data-pesan-wajib="Pilih kategori laporan.">
      <option value="">Pilih kategori</option>
      <?php foreach ($kategori as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?>
    </select>
    <p class="galat-kolom" data-galat-untuk="kategori"></p>
  </div>
  <div class="kolom">
    <label for="deskripsi">Temuan</label>
    <textarea id="deskripsi" name="deskripsi" rows="6" required minlength="<?= $b['min'] ?>" maxlength="<?= $b['maks'] ?>"></textarea>
    <p class="bantuan"><span data-hitung-untuk="deskripsi"></span> karakter, minimal <?= $b['min'] ?>.</p>
    <p class="galat-kolom" data-galat-untuk="deskripsi"></p>
  </div>
  <div><button class="tombol" type="submit" data-memuat="Menyimpan">Buat laporan</button></div>
</form>
