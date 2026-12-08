<?php
/**
 * Form pemesanan (FR-PSN-01 s.d. FR-PSN-03).
 * Tata letak terinspirasi halaman Aesop: tenang, garis tipis, langkah bernomor, ringkasan di kolom kanan.
 * Variabel: $p (produk), $akun
 */
$maksCatatan = (int) config('batas.catatan_buyer_maks');
$labelUkuran = ProdukModel::teksLabel($p);
$sampul = $p['foto'][0]['path'] ?? null;
$ketMetode = [
    'pengiriman'            => ['ikon' => 'truk', 'teks' => 'Barang dikirim lewat jasa ekspedisi. Ongkos kirim disepakati dengan penjual.'],
    'serah_terima_langsung' => ['ikon' => 'rumah', 'teks' => 'Kamu dan penjual bertemu langsung di tempat yang kalian sepakati.'],
];
?>
<div class="pesan-butik">
  <nav class="jejak-butik" aria-label="Lokasi halaman">
    <a href="<?= e(url('/jelajahi')) ?>">Jelajahi</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(url('/produk/' . $p['id'])) ?>"><?= e($p['nama']) ?></a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Pesan barang</span>
  </nav>

  <header class="pesan-butik__kepala">
    <p class="pesan-butik__alis">Langkah terakhir</p>
    <h1>Pesan barang</h1>
    <p>Pesanan terkirim ke penjual. Pembayaran dan penyerahan kamu sepakati sendiri setelah penjual menerima pesanan.</p>
  </header>

  <div class="pesan-butik__tata">
    <form class="pesan-butik__form" data-api action="<?= e(url('/api/pesanan')) ?>" method="post" novalidate
          data-konfirmasi data-konfirmasi-judul="Kirim pesanan ini?"
          data-konfirmasi-teks="Produk akan ditahan untukmu sampai penjual menjawab. Kamu masih bisa membatalkan selama penjual belum menerima pesanan."
          data-konfirmasi-tombol="Ya, kirim pesanan">
      <div class="pesan" data-pesan-form hidden></div>
      <input type="hidden" name="produk_id" value="<?= (int) $p['id'] ?>">

      <section class="langkah-butik" aria-labelledby="langkah-1">
        <h2 id="langkah-1"><span class="langkah-butik__no">01</span> Metode penyerahan</h2>
        <fieldset class="pilihan-butik">
          <legend class="sr-only">Metode penyerahan</legend>
          <?php foreach (daftar('metode_penyerahan') as $nilai => $teks): $k = $ketMetode[$nilai] ?? ['ikon' => 'info', 'teks' => '']; ?>
            <label class="pilihan-butik__opsi">
              <input type="radio" name="metode_penyerahan" value="<?= e($nilai) ?>" required data-pesan-wajib="Pilih metode penyerahan.">
              <span class="pilihan-butik__ikon"><?= View::ikon($k['ikon']) ?></span>
              <span class="pilihan-butik__teks"><strong><?= e($teks) ?></strong><small><?= e($k['teks']) ?></small></span>
              <span class="pilihan-butik__tanda" aria-hidden="true"></span>
            </label>
          <?php endforeach; ?>
        </fieldset>
        <p class="bantuan">Alamat atau tempat bertemu dibicarakan lewat telepon, tidak disimpan di Relova.</p>
        <p class="galat-kolom" data-galat-untuk="metode_penyerahan"></p>
      </section>

      <section class="langkah-butik" aria-labelledby="langkah-2">
        <h2 id="langkah-2"><span class="langkah-butik__no">02</span> Catatan untuk penjual <span class="langkah-butik__opsional">Opsional</span></h2>
        <div class="kolom">
          <label for="catatan" class="sr-only">Catatan untuk penjual</label>
          <textarea id="catatan" name="catatan" rows="4" maxlength="<?= $maksCatatan ?>"
                    placeholder="Misalnya: waktu yang nyaman untuk dihubungi."></textarea>
          <p class="bantuan"><span data-hitung-untuk="catatan"></span> karakter. Jangan menulis alamat atau data pembayaran di sini.</p>
          <p class="galat-kolom" data-galat-untuk="catatan"></p>
        </div>
      </section>

      <section class="langkah-butik" aria-labelledby="langkah-3">
        <h2 id="langkah-3"><span class="langkah-butik__no">03</span> Konfirmasi</h2>
        <div class="kolom">
          <label class="pilihan pilihan-butik__setuju" for="setuju">
            <input id="setuju" name="setuju" type="checkbox" value="1" required
                   data-pesan-wajib="Centang pernyataan ini untuk melanjutkan.">
            <span>Saya mengerti bahwa Relova tidak memproses pembayaran dan tidak menjamin transaksi. Nomor telepon saya (<?= e($akun['telepon']) ?>) akan terlihat oleh penjual setelah penjual menerima pesanan.</span>
          </label>
          <p class="galat-kolom" data-galat-untuk="setuju"></p>
        </div>
        <button class="tombol tombol-butik" type="submit" data-memuat="Mengirim pesanan">Kirim pesanan</button>
        <a class="tautan-butik" href="<?= e(url('/produk/' . $p['id'])) ?>"><?= View::ikon('kembali') ?> Kembali ke produk</a>
      </section>
    </form>

    <aside class="ringkas-butik" aria-labelledby="judul-ringkas">
      <h2 id="judul-ringkas">Ringkasan pesanan</h2>
      <div class="ringkas-butik__barang">
        <span class="ringkas-butik__foto"><?php if ($sampul): ?><img src="<?= e(ProdukModel::urlFoto($sampul)) ?>" alt=""><?php endif; ?><span class="ringkas-butik__jumlah" aria-label="Jumlah 1">1</span></span>
        <div>
          <p class="ringkas-butik__nama"><?= e($p['nama']) ?></p>
          <p class="ringkas-butik__meta"><?= e($p['tipe_nama']) ?><?= $labelUkuran !== '' ? ' · ' . e($labelUkuran) : '' ?> · <?= e(label('kondisi', $p['kondisi'])) ?></p>
          <p class="ringkas-butik__meta">Penjual: <?= e($p['seller_nama']) ?></p>
        </div>
        <span class="ringkas-butik__harga"><?= e(rupiah((int) $p['harga'])) ?></span>
      </div>
      <dl class="ringkas-butik__rincian">
        <div><dt>Harga barang</dt><dd><?= e(rupiah((int) $p['harga'])) ?></dd></div>
        <div><dt>Ongkos kirim</dt><dd>Disepakati dengan penjual</dd></div>
        <div class="ringkas-butik__total"><dt>Total di Relova</dt><dd><?= e(rupiah((int) $p['harga'])) ?></dd></div>
      </dl>
      <p class="bantuan">Barang preloved hanya ada satu. Setelah pesanan terkirim, barang ditahan untukmu sampai penjual menjawab.</p>
    </aside>
  </div>

  <ul class="pita-butik" aria-label="Yang perlu kamu tahu">
    <li><?= View::ikon('telepon') ?><span><strong>Kontak terbuka setelah diterima</strong>Nomor telepon saling terlihat setelah penjual menerima pesanan.</span></li>
    <li><?= View::ikon('label') ?><span><strong>Bayar langsung ke penjual</strong>Relova hanya mencatat pesanan, tidak memproses pembayaran.</span></li>
    <li><?= View::ikon('tutup') ?><span><strong>Masih bisa dibatalkan</strong>Selama penjual belum menerima pesanan.</span></li>
  </ul>
</div>
