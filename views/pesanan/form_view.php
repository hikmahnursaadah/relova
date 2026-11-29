<?php
/**
 * Form pemesanan (FR-PSN-01 s.d. FR-PSN-03).
 * Variabel: $p (produk), $akun
 */
$maksCatatan = (int) config('batas.catatan_buyer_maks');
$labelUkuran = ProdukModel::teksLabel($p);
$sampul = $p['foto'][0]['path'] ?? null;
?>
<nav class="jejak" aria-label="Lokasi halaman">
  <a href="<?= e(url('/produk/' . $p['id'])) ?>"><?= View::ikon('kembali') ?> Kembali ke produk</a>
</nav>

<div class="kepala-halaman">
  <div>
    <h1>Pesan barang</h1>
    <p>Pesanan baru terkirim ke penjual. Pembayaran dan penyerahan Anda sepakati sendiri setelah penjual menerima pesanan.</p>
  </div>
</div>

<div class="tata-detail">
  <form class="form panel" data-api action="<?= e(url('/api/pesanan')) ?>" method="post" novalidate
        data-konfirmasi data-konfirmasi-judul="Kirim pesanan ini?"
        data-konfirmasi-teks="Produk akan ditahan untuk Anda sampai penjual menjawab. Anda masih bisa membatalkan selama penjual belum menerima pesanan."
        data-konfirmasi-tombol="Ya, kirim pesanan">
    <div class="pesan" data-pesan-form hidden></div>
    <input type="hidden" name="produk_id" value="<?= (int) $p['id'] ?>">

    <fieldset class="kolom">
      <legend>Metode penyerahan</legend>
      <div class="grup-pilihan">
        <?php foreach (daftar('metode_penyerahan') as $nilai => $teks): ?>
          <label class="pilihan">
            <input type="radio" name="metode_penyerahan" value="<?= e($nilai) ?>" required
                   data-pesan-wajib="Pilih metode penyerahan.">
            <span><?= e($teks) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <p class="bantuan">Pengiriman: barang dikirim lewat jasa ekspedisi. Serah Terima Langsung: Anda dan penjual bertemu. Alamat atau tempat bertemu dibicarakan lewat telepon, tidak disimpan di Relova.</p>
      <p class="galat-kolom" data-galat-untuk="metode_penyerahan"></p>
    </fieldset>

    <div class="kolom">
      <label for="catatan">Catatan untuk penjual <span class="redup">(opsional)</span></label>
      <textarea id="catatan" name="catatan" rows="4" maxlength="<?= $maksCatatan ?>"
                placeholder="Misalnya: waktu yang nyaman untuk dihubungi."></textarea>
      <p class="bantuan"><span data-hitung-untuk="catatan"></span> karakter. Jangan menulis alamat atau data pembayaran di sini.</p>
      <p class="galat-kolom" data-galat-untuk="catatan"></p>
    </div>

    <div class="kolom">
      <label class="pilihan" for="setuju">
        <input id="setuju" name="setuju" type="checkbox" value="1" required
               data-pesan-wajib="Centang pernyataan ini untuk melanjutkan.">
        <span>Saya mengerti bahwa Relova tidak memproses pembayaran dan tidak menjamin transaksi. Nomor telepon saya (<?= e($akun['telepon']) ?>) akan terlihat oleh penjual setelah penjual menerima pesanan.</span>
      </label>
      <p class="galat-kolom" data-galat-untuk="setuju"></p>
    </div>

    <div><button class="tombol" type="submit" data-memuat="Mengirim pesanan">Kirim pesanan</button></div>
  </form>

  <aside class="panel" aria-labelledby="judul-ringkas">
    <h2 id="judul-ringkas">Barang yang dipesan</h2>
    <?php if ($sampul): ?>
      <img class="sampul-ringkas" src="<?= e(ProdukModel::urlFoto($sampul)) ?>" alt="<?= e($p['nama']) ?>">
    <?php endif; ?>
    <p class="tanpa-jarak"><strong><?= e($p['nama']) ?></strong></p>
    <p class="harga"><?= e(rupiah((int) $p['harga'])) ?></p>
    <dl class="fakta">
      <dt>Tipe</dt><dd><?= e($p['tipe_nama']) ?></dd>
      <?php if ($labelUkuran !== ''): ?><dt>Ukuran label</dt><dd><?= e($labelUkuran) ?></dd><?php endif; ?>
      <dt>Kondisi</dt><dd><?= e(label('kondisi', $p['kondisi'])) ?></dd>
      <dt>Penjual</dt><dd><?= e($p['seller_nama']) ?></dd>
    </dl>
    <p class="bantuan">Harga belum termasuk ongkos kirim. Ongkos kirim, jika ada, disepakati langsung dengan penjual.</p>
  </aside>
</div>
