<?php
/**
 * Checkout multi-barang (fitur tambahan).
 * Variabel: $akun, $item, $kunci
 *
 * Pembayaran di halaman ini adalah SIMULASI: Relova tidak memproses uang.
 */
$siap = array_values(array_filter($item, static fn ($b) => $b['tersedia']));
$tidakSiap = array_values(array_filter($item, static fn ($b) => !$b['tersedia']));
$total = array_sum(array_map(static fn ($b) => (int) $b['harga'], $siap));
$b = config('batas');
?>
<div class="kepala-halaman">
  <div>
    <a class="redup kecil" href="<?= e(url('/keranjang')) ?>"><?= View::ikon('kembali') ?> Kembali ke keranjang</a>
    <h1>Checkout</h1>
    <p>Periksa data penerima dan pilih metode pembayaran. Satu checkout dapat berisi beberapa barang dari penjual berbeda.</p>
  </div>
</div>

<?php if ($tidakSiap): ?>
  <div class="pesan pesan--perhatian">
    <?= View::ikon('peringatan') ?>
    <div>
      <p class="tanpa-jarak"><strong>Barang berikut harus dihapus dari keranjang</strong> sebelum checkout karena sudah tidak tersedia:</p>
      <ul>
        <?php foreach ($tidakSiap as $x): ?>
          <li><?= e($x['nama']) ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="tanpa-jarak kecil">Hapus dari <a href="<?= e(url('/keranjang')) ?>">keranjang</a> untuk melanjutkan.</p>
    </div>
  </div>
<?php endif; ?>

<form class="tata-detail" data-api action="<?= e(url('/api/checkout')) ?>" method="post" novalidate
      data-konfirmasi data-konfirmasi-judul="Buat pesanan sekarang?"
      data-konfirmasi-teks="Setiap barang akan ditahan untuk Anda dan penjual akan menerima pesanan. Pembayaran di Relova hanya simulasi; pembayaran sungguhan tetap disepakati langsung dengan penjual."
      data-konfirmasi-tombol="Ya, buat pesanan">
  <input type="hidden" name="idempotency_key" value="<?= e($kunci) ?>">

  <div>
    <div class="pesan" data-pesan-form hidden></div>

    <section class="panel" aria-labelledby="judul-penerima">
      <h2 id="judul-penerima">1. Data Penerima</h2>
      <div class="form">
        <div class="kolom">
          <label for="nama_penerima">Nama penerima</label>
          <input id="nama_penerima" name="nama_penerima" type="text" required
                 minlength="<?= (int) $b['nama_penerima']['min'] ?>" maxlength="<?= (int) $b['nama_penerima']['maks'] ?>"
                 value="<?= e($akun['nama']) ?>" data-pesan-wajib="Isi nama penerima.">
          <p class="galat-kolom" data-galat-untuk="nama_penerima"></p>
        </div>
        <div class="kolom">
          <label for="telepon_penerima">Nomor telepon penerima</label>
          <input id="telepon_penerima" name="telepon_penerima" type="tel" required
                 value="<?= e($akun['telepon']) ?>" placeholder="+6281234567890"
                 data-pesan-wajib="Isi nomor telepon penerima.">
          <p class="bantuan">Tulis lengkap dengan kode negara, diawali tanda +.</p>
          <p class="galat-kolom" data-galat-untuk="telepon_penerima"></p>
        </div>
      </div>
    </section>

    <section class="panel" aria-labelledby="judul-alamat">
      <h2 id="judul-alamat">2. Alamat Pengiriman</h2>
      <p class="bantuan">Untuk serah terima langsung, alamat ini dipakai sebagai patokan tempat bertemu. Data hanya disimpan untuk pesanan ini.</p>
      <div class="form">
        <div class="kolom">
          <label for="alamat">Alamat</label>
          <textarea id="alamat" name="alamat" rows="3" required
                    minlength="<?= (int) $b['alamat']['min'] ?>" maxlength="<?= (int) $b['alamat']['maks'] ?>"
                    data-pesan-wajib="Isi alamat penerima."></textarea>
          <p class="galat-kolom" data-galat-untuk="alamat"></p>
        </div>
        <div class="kolom">
          <label for="kota">Kota / kabupaten</label>
          <input id="kota" name="kota" type="text" required
                 minlength="<?= (int) $b['kota']['min'] ?>" maxlength="<?= (int) $b['kota']['maks'] ?>"
                 data-pesan-wajib="Isi kota atau kabupaten.">
          <p class="galat-kolom" data-galat-untuk="kota"></p>
        </div>
        <div class="kolom">
          <label for="kode_pos">Kode pos</label>
          <input id="kode_pos" name="kode_pos" type="text" inputmode="numeric" required
                 minlength="<?= (int) $b['kode_pos']['min'] ?>" maxlength="<?= (int) $b['kode_pos']['maks'] ?>"
                 data-pesan-wajib="Isi kode pos.">
          <p class="galat-kolom" data-galat-untuk="kode_pos"></p>
        </div>
      </div>
    </section>

    <section class="panel" aria-labelledby="judul-penyerahan">
      <h2 id="judul-penyerahan">3. Metode Penyerahan</h2>
      <div class="grup-pilihan">
        <?php foreach (daftar('metode_penyerahan') as $nilai => $teks): ?>
          <label class="pilihan">
            <input type="radio" name="metode_penyerahan" value="<?= e($nilai) ?>" required data-pesan-wajib="Pilih metode penyerahan.">
            <span><?= e($teks) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <p class="galat-kolom" data-galat-untuk="metode_penyerahan"></p>
    </section>

    <section class="panel" aria-labelledby="judul-pembayaran">
      <h2 id="judul-pembayaran">4. Metode Pembayaran (Simulasi)</h2>
      <div class="pesan pesan--info">
        <?= View::ikon('info') ?>
        <p><strong>SIMULASI.</strong> Relova tidak memproses uang sungguhan. Pilihan ini hanya dicatat sebagai simulasi dan tidak mengubah status pesanan. Pembayaran nyata tetap disepakati langsung dengan penjual.</p>
      </div>
      <div class="grup-pilihan">
        <?php foreach (daftar('metode_pembayaran') as $nilai => $teks): ?>
          <label class="pilihan">
            <input type="radio" name="metode_pembayaran" value="<?= e($nilai) ?>" required data-pesan-wajib="Pilih metode pembayaran.">
            <span><?= e($teks) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <p class="galat-kolom" data-galat-untuk="metode_pembayaran"></p>
    </section>

    <section class="panel" aria-labelledby="judul-catatan">
      <h2 id="judul-catatan">5. Catatan untuk Penjual <span class="redup">(opsional)</span></h2>
      <div class="kolom">
        <label for="catatan" class="sr-only">Catatan untuk penjual</label>
        <textarea id="catatan" name="catatan" rows="3" maxlength="<?= (int) config('batas.catatan_buyer_maks') ?>"
                  placeholder="Misalnya: waktu yang nyaman untuk dihubungi."></textarea>
        <p class="bantuan"><span data-hitung-untuk="catatan"></span> karakter.</p>
        <p class="galat-kolom" data-galat-untuk="catatan"></p>
      </div>
    </section>
  </div>

  <aside>
    <section class="panel" aria-labelledby="judul-ringkas">
      <h2 id="judul-ringkas">Ringkasan Checkout</h2>
      <p class="redup kecil"><?= count($siap) ?> barang</p>
      <ul class="daftar-ringkas">
        <?php foreach ($siap as $x): ?>
          <li>
            <strong><?= e($x['nama']) ?></strong><br>
            <span class="redup kecil">Penjual: <?= e($x['seller_nama']) ?></span>
            <span class="kartu-pesanan__harga"><?= e(rupiah((int) $x['harga'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <dl class="fakta">
        <dt>Subtotal</dt><dd><?= e(rupiah((int) $total)) ?></dd>
        <dt>Ongkos kirim</dt><dd>Disepakati dengan penjual</dd>
        <dt>Pembayaran</dt><dd>Simulasi di aplikasi</dd>
      </dl>
      <p class="total"><strong>Total di Relova: <?= e(rupiah((int) $total)) ?></strong></p>

      <div class="kolom">
        <label class="pilihan">
          <input type="checkbox" name="setuju" value="1" required data-pesan-wajib="Centang pernyataan ini untuk melanjutkan.">
          <span>Saya mengerti pembayaran di Relova hanya simulasi, dan Relova tidak menjamin transaksi. Nomor telepon saya akan terlihat oleh penjual setelah pesanan diterima.</span>
        </label>
        <p class="galat-kolom" data-galat-untuk="setuju"></p>
      </div>

      <button class="tombol tombol--lebar" type="submit" data-memuat="Membuat pesanan">Buat pesanan <?= View::ikon('panah') ?></button>
    </section>
  </aside>
</form>
