<?php
/**
 * Checkout (FR-PSN-01 s.d. FR-PSN-03), tampilan gaya "priloved" (hijau sage).
 * Menggantikan tampilan pesanan/form_view.php tanpa mengubah datanya: nama field, action API,
 * konfirmasi, penghitung karakter, dan validasi tetap sama.
 * Relova tidak menyimpan alamat dan tidak memproses pembayaran (BRD 3.3), jadi:
 * - "Alamat Pengiriman" diganti Data Pemesan (nama + telepon; alamat dibicarakan lewat telepon).
 * - "Metode Pengiriman" = metode penyerahan yang sudah ada.
 * - Pembayaran hanya keterangan: dibayar langsung ke penjual.
 * Variabel: $p (produk), $akun
 */
$maksCatatan = (int) config('batas.catatan_buyer_maks');
$labelUkuran = ProdukModel::teksLabel($p);
$sampul = $p['foto'][0]['path'] ?? null;
$harga = rupiah((int) $p['harga']);
$ketMetode = [
    'pengiriman'            => ['ikon' => 'truk',  'ket' => 'Lewat jasa ekspedisi', 'biaya' => 'Ongkir disepakati'],
    'serah_terima_langsung' => ['ikon' => 'rumah', 'ket' => 'Bertemu langsung',     'biaya' => 'Tanpa ongkir'],
];
?>
<div class="pl-checkout">
  <span class="pl-blob pl-blob--kanan" aria-hidden="true"></span>
  <span class="pl-blob pl-blob--kiri" aria-hidden="true"></span>

  <header class="pl-kepala">
    <a class="pl-kembali" href="<?= e(url('/produk/' . $p['id'])) ?>" aria-label="Kembali ke produk"><?= View::ikon('kembali') ?></a>
    <div>
      <h1>Checkout <span class="pl-kilau" aria-hidden="true">✦</span></h1>
      <p>Yuk, selesaikan pesananmu! Penjual akan menjawab sebelum barang diserahkan.</p>
    </div>
    <svg class="pl-tas" viewBox="0 0 120 100" aria-hidden="true" focusable="false">
      <path d="M22 34h50l6 58H16z" fill="#E3EADF" stroke="#4F6F5A" stroke-width="2.5" stroke-linejoin="round"/>
      <path d="M34 36c0-20 26-20 26 0" fill="none" stroke="#4F6F5A" stroke-width="2.5" stroke-linecap="round"/>
      <path d="M52 44h52l6 50H46z" fill="#FFFFFF" stroke="#4F6F5A" stroke-width="2.5" stroke-linejoin="round"/>
      <path d="M66 46c0-22 26-22 26 0" fill="none" stroke="#4F6F5A" stroke-width="2.5" stroke-linecap="round"/>
      <path d="M78 80c-9-6-14-10-14-15a6 6 0 0 1 14-3 6 6 0 0 1 14 3c0 5-5 9-14 15z" fill="none" stroke="#4F6F5A" stroke-width="2.5" stroke-linejoin="round"/>
    </svg>
  </header>

  <form class="pl-tata" data-api action="<?= e(url('/api/pesanan')) ?>" method="post" novalidate
        data-konfirmasi data-konfirmasi-judul="Kirim pesanan ini?"
        data-konfirmasi-teks="Produk akan ditahan untukmu sampai penjual menjawab. Kamu masih bisa membatalkan selama penjual belum menerima pesanan."
        data-konfirmasi-tombol="Ya, kirim pesanan">
    <input type="hidden" name="produk_id" value="<?= (int) $p['id'] ?>">

    <div class="pl-kolom-kiri">
      <div class="pesan" data-pesan-form hidden></div>

      <!-- 1. Data pemesan -->
      <section class="pl-kartu" aria-labelledby="pl-langkah-1">
        <div class="pl-kartu__kepala">
          <span class="pl-no">1</span>
          <span class="pl-kartu__ikon"><?= View::ikon('profil') ?></span>
          <h2 id="pl-langkah-1">Data Pemesan</h2>
          <a class="pl-tombol-garis" href="<?= e(url('/profil#telepon')) ?>"><?= View::ikon('pensil') ?> Ubah</a>
        </div>
        <div class="pl-pemesan">
          <span class="pl-pemesan__ikon"><?= View::ikon('telepon') ?></span>
          <div>
            <p class="pl-pemesan__nama"><?= e($akun['nama']) ?></p>
            <p><?= e($akun['telepon']) ?></p>
            <p class="pl-kecil">Alamat atau tempat bertemu dibicarakan lewat telepon setelah penjual menerima pesanan. Alamat tidak disimpan di Relova.</p>
          </div>
        </div>
      </section>

      <!-- 2. Metode penyerahan -->
      <section class="pl-kartu" aria-labelledby="pl-langkah-2">
        <div class="pl-kartu__kepala">
          <span class="pl-no">2</span>
          <span class="pl-kartu__ikon"><?= View::ikon('truk') ?></span>
          <h2 id="pl-langkah-2">Metode Penyerahan</h2>
        </div>
        <fieldset class="pl-pilihan">
          <legend class="sr-only">Metode penyerahan</legend>
          <?php foreach (daftar('metode_penyerahan') as $nilai => $teks): $k = $ketMetode[$nilai] ?? ['ikon' => 'info', 'ket' => '', 'biaya' => '']; ?>
            <label class="pl-opsi">
              <input type="radio" name="metode_penyerahan" value="<?= e($nilai) ?>" required data-pesan-wajib="Pilih metode penyerahan.">
              <span class="pl-opsi__radio" aria-hidden="true"></span>
              <span class="pl-opsi__ikon"><?= View::ikon($k['ikon']) ?></span>
              <strong><?= e($teks) ?></strong>
              <small><?= e($k['ket']) ?></small>
              <span class="pl-opsi__biaya"><?= e($k['biaya']) ?></span>
            </label>
          <?php endforeach; ?>
        </fieldset>
        <p class="galat-kolom" data-galat-untuk="metode_penyerahan"></p>
      </section>

      <!-- 3. Catatan untuk penjual -->
      <section class="pl-kartu" aria-labelledby="pl-langkah-3">
        <div class="pl-kartu__kepala">
          <span class="pl-no">3</span>
          <span class="pl-kartu__ikon"><?= View::ikon('label') ?></span>
          <h2 id="pl-langkah-3">Catatan untuk Penjual <span class="pl-opsional">opsional</span></h2>
        </div>
        <div class="kolom">
          <label for="catatan" class="sr-only">Catatan untuk penjual</label>
          <textarea id="catatan" name="catatan" rows="3" maxlength="<?= $maksCatatan ?>"
                    placeholder="Misalnya: waktu yang nyaman untuk dihubungi."></textarea>
          <p class="pl-kecil"><span data-hitung-untuk="catatan"></span> karakter. Jangan menulis alamat atau data pembayaran di sini.</p>
          <p class="galat-kolom" data-galat-untuk="catatan"></p>
        </div>
      </section>
    </div>

    <!-- Ringkasan (sticky di layar lebar) -->
    <aside class="pl-ringkas" aria-labelledby="pl-judul-ringkas">
      <div class="pl-kartu__kepala pl-ringkas__kepala">
        <span class="pl-kartu__ikon"><?= View::ikon('tas') ?></span>
        <h2 id="pl-judul-ringkas">Ringkasan Pesanan</h2>
        <span class="pl-kecil">1 Produk</span>
      </div>
      <div class="pl-barang">
        <span class="pl-barang__foto"><?php if ($sampul): ?><img src="<?= e(ProdukModel::urlFoto($sampul)) ?>" alt=""><?php endif; ?></span>
        <div>
          <p class="pl-barang__nama"><?= e($p['nama']) ?></p>
          <p class="pl-kecil">Ukuran: <?= e($labelUkuran !== '' ? $labelUkuran : 'lihat ukuran aktual') ?></p>
          <p class="pl-kecil">Kondisi: <?= e(label('kondisi', $p['kondisi'])) ?> · Jumlah: 1</p>
          <p class="pl-kecil">Penjual: <?= e($p['seller_nama']) ?></p>
        </div>
        <span class="pl-barang__harga"><?= e($harga) ?></span>
      </div>
      <dl class="pl-rincian">
        <div><dt>Subtotal</dt><dd><?= e($harga) ?></dd></div>
        <div><dt>Ongkos Kirim</dt><dd>Disepakati dengan penjual</dd></div>
        <div><dt>Pembayaran</dt><dd>Langsung ke penjual</dd></div>
      </dl>
      <div class="pl-total"><span>Total di Relova</span><strong><?= e($harga) ?></strong></div>

      <div class="kolom">
        <label class="pl-setuju" for="setuju">
          <input id="setuju" name="setuju" type="checkbox" value="1" required
                 data-pesan-wajib="Centang pernyataan ini untuk melanjutkan.">
          <span>Saya mengerti bahwa Relova tidak memproses pembayaran dan tidak menjamin transaksi. Nomor telepon saya (<?= e($akun['telepon']) ?>) akan terlihat oleh penjual setelah penjual menerima pesanan.</span>
        </label>
        <p class="galat-kolom" data-galat-untuk="setuju"></p>
      </div>

      <button class="pl-tombol pl-tombol--lebar" type="submit" data-memuat="Mengirim pesanan">Kirim Pesanan <?= View::ikon('panah') ?></button>
      <p class="pl-aman"><?= View::ikon('kunci') ?> Nomor teleponmu baru terlihat setelah penjual menerima pesanan.</p>
    </aside>

    <!-- Bar bawah di HP: total + tombol kirim selalu terlihat -->
    <div class="pl-bar-bawah">
      <div><span class="pl-kecil">Total di Relova</span><strong><?= e($harga) ?></strong></div>
      <button class="pl-tombol" type="submit" data-memuat="Mengirim">Kirim Pesanan <?= View::ikon('panah') ?></button>
    </div>
  </form>
</div>
