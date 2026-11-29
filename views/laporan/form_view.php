<?php
/**
 * Form laporan baru (FR-LAP-01 s.d. FR-LAP-04, SKS 8.2).
 * Variabel: $pesanan, $produk, $pilihan (kategori => null|alasan tidak bisa), $terpilih
 */
$b = config('batas');
?>
<div class="kepala-halaman">
  <div>
    <h1>Buat laporan</h1>
    <p>Tulis kejadiannya dengan jelas. Laporan tidak bisa diubah setelah dikirim, tetapi Anda bisa menambah tanggapan.</p>
  </div>
</div>

<div class="tata-detail">
  <form class="form panel" data-api action="<?= e(url('/api/laporan')) ?>" method="post" enctype="multipart/form-data" novalidate
        data-konfirmasi data-konfirmasi-judul="Kirim laporan ini?"
        data-konfirmasi-teks="Laporan akan diperiksa Admin. Isi laporan dan lampiran tidak bisa diubah atau dihapus setelah dikirim."
        data-konfirmasi-tombol="Ya, kirim laporan">
    <div class="pesan" data-pesan-form hidden></div>
    <?php if ($pesanan): ?><input type="hidden" name="pesanan_id" value="<?= (int) $pesanan['id'] ?>"><?php endif; ?>
    <?php if ($produk): ?><input type="hidden" name="produk_id" value="<?= (int) $produk['id'] ?>"><?php endif; ?>

    <fieldset class="kolom">
      <legend>Kategori</legend>
      <div class="daftar-pilihan">
        <?php foreach ($pilihan as $kunci => $alasan): ?>
          <label class="pilihan<?= $alasan !== null ? ' pilihan--mati' : '' ?>">
            <input type="radio" name="kategori" value="<?= e($kunci) ?>" required <?= $alasan !== null ? 'disabled' : '' ?>
                   <?= $terpilih === $kunci ? 'checked' : '' ?> data-pesan-wajib="Pilih kategori laporan.">
            <span><?= e(label('kategori_laporan', $kunci)) ?><?php if ($alasan !== null): ?><br><span class="bantuan"><?= e($alasan) ?></span><?php endif; ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (array_key_exists('penerimaan_belum_dikonfirmasi', $pilihan) && $pilihan['penerimaan_belum_dikonfirmasi'] === null): ?>
        <p class="bantuan">"Penerimaan Belum Dikonfirmasi" langsung mengubah status pesanan menjadi Menunggu Verifikasi Admin. Lampirkan bukti pengiriman atau serah terima.</p>
      <?php endif; ?>
      <p class="galat-kolom" data-galat-untuk="kategori"></p>
    </fieldset>

    <div class="kolom">
      <label for="deskripsi">Apa yang terjadi?</label>
      <textarea id="deskripsi" name="deskripsi" rows="7" required minlength="<?= $b['deskripsi_laporan']['min'] ?>" maxlength="<?= $b['deskripsi_laporan']['maks'] ?>"
                data-pesan-wajib="Tulis deskripsi laporan."></textarea>
      <p class="bantuan"><span data-hitung-untuk="deskripsi"></span> karakter, minimal <?= $b['deskripsi_laporan']['min'] ?>. Sebutkan waktu kejadian dan apa yang sudah disepakati.</p>
      <p class="galat-kolom" data-galat-untuk="deskripsi"></p>
    </div>

    <?= View::render('laporan/lampiran', ['idKolom' => 'foto']) ?>

    <div><button class="tombol" type="submit" data-memuat="Mengirim laporan">Kirim laporan</button></div>
  </form>

  <aside class="panel" aria-labelledby="judul-rujukan">
    <h2 id="judul-rujukan">Yang dilaporkan</h2>
    <?php if ($pesanan): ?>
      <p class="tanpa-jarak"><strong>Pesanan #<?= (int) $pesanan['id'] ?></strong></p>
      <p class="tanpa-jarak"><?= e($pesanan['produk_nama']) ?></p>
      <p><?= View::status('status_pesanan', $pesanan['status']) ?></p>
      <p><a href="<?= e(url('/pesanan/' . $pesanan['id'])) ?>">Lihat pesanan</a></p>
    <?php elseif ($produk): ?>
      <p class="tanpa-jarak"><strong><?= e($produk['nama']) ?></strong></p>
      <p class="bantuan">Untuk laporan produk, nama Anda tidak ditampilkan kepada penjual.</p>
      <p><a href="<?= e(url('/produk/' . $produk['id'])) ?>">Lihat produk</a></p>
    <?php else: ?>
      <p>Laporan umum tanpa rujukan. Untuk masalah pesanan atau produk, buat laporan dari halaman pesanan atau produknya agar Admin bisa langsung memeriksa datanya.</p>
    <?php endif; ?>
  </aside>
</div>
