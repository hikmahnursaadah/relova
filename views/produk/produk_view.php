<?php
/**
 * Detail produk (FR-KAT-07 s.d. FR-KAT-10).
 * Variabel: $p, $akun, $milikSendiri, $bisaDipesan
 */
$labelUkuran = ProdukModel::teksLabel($p);
$adalahAdmin = $akun !== null && $akun['peran'] === 'admin';
$tampilPublik = $p['siklus'] === 'tersedia' && $p['visibilitas'] === 'publik';
?>
<nav class="jejak" aria-label="Lokasi halaman">
  <a href="<?= e(url('/jelajahi')) ?>">Jelajahi</a> /
  <a href="<?= e(url('/jelajahi?cakupan=k' . $p['kategori_id'])) ?>"><?= e($p['kategori_nama']) ?></a> /
  <a href="<?= e(url('/jelajahi?cakupan=j' . $p['jenis_id'])) ?>"><?= e($p['jenis_nama']) ?></a> /
  <a href="<?= e(url('/jelajahi?cakupan=t' . $p['tipe_id'])) ?>"><?= e($p['tipe_nama']) ?></a>
</nav>

<?php if (!$tampilPublik): ?>
  <div class="pesan pesan--perhatian" role="status">
    <?= View::ikon('mata-tutup') ?>
    <p>Halaman ini tidak terlihat oleh publik. Status: <?= View::status('siklus_produk', $p['siklus']) ?>
      <?php if ($p['visibilitas'] === 'disembunyikan'): ?> · <?= e(label('sumber_sembunyi', $p['sumber_sembunyi'])) ?><?php endif; ?>.</p>
  </div>
<?php endif; ?>

<div class="tata-produk">
  <section data-galeri aria-label="Foto produk">
    <?php $foto = $p['foto']; ?>
    <div class="galeri__utama">
      <?php if ($foto): ?>
        <img src="<?= e(ProdukModel::urlFoto($foto[0]['path'])) ?>" alt="Foto 1 dari <?= count($foto) ?>: <?= e($p['nama']) ?>">
      <?php endif; ?>
    </div>
    <?php if (count($foto) > 1): ?>
      <ul class="galeri__deret" aria-label="Pilih foto">
        <?php foreach ($foto as $i => $f): ?>
          <li>
            <button type="button" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"
                    data-besar="<?= e(ProdukModel::urlFoto($f['path'])) ?>"
                    data-alt="Foto <?= $i + 1 ?> dari <?= count($foto) ?>: <?= e($p['nama']) ?>"
                    aria-label="Tampilkan foto <?= $i + 1 ?>">
              <img src="<?= e(ProdukModel::urlFoto($f['path'])) ?>" alt="" loading="lazy">
            </button>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="galeri__hitung" aria-live="polite">Foto 1 dari <?= count($foto) ?></p>
    <?php endif; ?>
  </section>

  <section class="info-produk" aria-labelledby="judul-produk">
    <p class="redup kecil tanpa-jarak"><?= e($p['kategori_nama'] . ' · ' . $p['tipe_nama']) ?></p>
    <h1 id="judul-produk"><?= e($p['nama']) ?></h1>
    <p class="harga"><?= e(rupiah((int) $p['harga'])) ?></p>

    <dl class="fakta">
      <?php if ($labelUkuran !== ''): ?>
        <dt>Ukuran label</dt><dd><?= e($labelUkuran) ?></dd>
      <?php endif; ?>
      <dt>Kondisi</dt><dd><?= e(label('kondisi', $p['kondisi'])) ?> <span class="redup kecil">— <?= e(label('kondisi_arti', $p['kondisi'])) ?></span></dd>
      <dt>Penjual</dt><dd><a href="<?= e(url('/toko/' . $p['seller_id'])) ?>"><?= e($p['seller_nama']) ?></a>
        <?php if ($ringkasToko['jumlah_ulasan'] > 0): ?>
          <span class="redup kecil">· <?= View::ikon('bintang') ?> <?= e((string) $ringkasToko['rating']) ?>/5 (<?= (int) $ringkasToko['jumlah_ulasan'] ?> ulasan)</span>
        <?php endif; ?></dd>
      <dt>Diunggah</dt><dd><?= e(tanggal($p['dibuat_at'], false)) ?></dd>
    </dl>

    <?php if ($p['ukuran']): ?>
      <div class="kotak-ukuran">
        <table class="tabel-ukuran">
          <caption>Ukuran aktual barang</caption>
          <thead class="sr-only"><tr><th scope="col">Bagian</th><th scope="col">Ukuran</th></tr></thead>
          <tbody>
            <?php foreach ($p['ukuran'] as $u): ?>
              <tr><th scope="row"><?= e($u['nama']) ?></th><td><?= $u['nilai'] !== null ? e(angkaUkuran($u['nilai'])) . '<small>cm</small>' : '<span class="redup">—</span>' ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="bantuan">Diukur dari barangnya, bukan dari tubuh pemakai. Bandingkan dengan pakaian Anda yang ukurannya pas.</p>
      </div>
    <?php endif; ?>

    <h2>Deskripsi</h2>
    <p class="deskripsi"><?= e($p['deskripsi']) ?></p>

    <?php if ($bisaDipesan): ?>
      <div class="panel">
        <?php if ($akun === null): ?>
          <p>Masuk dulu untuk memesan barang ini.</p>
          <a class="tombol" href="<?= e(url('/masuk?kembali=' . rawurlencode('/produk/' . $p['id']))) ?>">Masuk untuk memesan</a>
        <?php else: ?>
          <div class="deret-tombol">
            <a class="tombol" href="<?= e(url('/pesan/' . $p['id'])) ?>">Pesan barang ini</a>
            <?php if (Auth::mode() === Auth::MODE_BELI): ?>
              <form data-api action="<?= e(url('/api/keranjang')) ?>" method="post">
                <input type="hidden" name="produk_id" value="<?= (int) $p['id'] ?>">
                <button class="tombol tombol--garis" type="submit"><?= View::ikon('keranjang') ?> Tambah ke keranjang</button>
              </form>
              <form data-api action="<?= e(url('/api/wishlist/' . $p['id'] . '/toggle')) ?>" method="post">
                <button class="tombol tombol--garis" type="submit"><?= View::ikon('hati') ?> <?= $diWishlist ? 'Hapus dari wishlist' : 'Simpan ke wishlist' ?></button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <p class="bantuan jarak-atas">Relova tidak memproses pembayaran. Setelah penjual menerima pesanan, nomor telepon kalian saling terbuka untuk menyepakati pembayaran dan penyerahan.</p>
      </div>
    <?php elseif ($milikSendiri): ?>
      <div class="panel">
        <button class="tombol" type="button" disabled aria-describedby="ket-milik">Pesan barang ini</button>
        <p class="bantuan jarak-atas" id="ket-milik">Anda masuk sebagai <strong><?= e($akun['email']) ?></strong>.
          Ini produk milik akun Anda sendiri, jadi tidak bisa dipesan. Kelola dari <a href="<?= e(url('/jual/produk')) ?>">Produk Saya</a>.</p>
        <?php if ($p['siklus'] === 'tersedia'): ?>
          <p class="jarak-atas"><a class="tombol tombol--garis tombol--kecil" href="<?= e(url('/jual/produk/' . $p['id'] . '/edit')) ?>">Ubah produk</a></p>
        <?php endif; ?>
      </div>
    <?php elseif ($adalahAdmin): ?>
      <p><a class="tombol tombol--garis" href="<?= e(url('/admin/produk/' . $p['id'])) ?>">Buka di halaman Admin</a></p>
    <?php endif; ?>

    <?php if ($akun !== null && $akun['peran'] === 'pengguna' && !$milikSendiri): ?>
      <p class="kecil"><a href="<?= e(url('/laporan/baru?produk=' . $p['id'])) ?>"><?= View::ikon('bendera') ?> Laporkan produk ini</a></p>
    <?php endif; ?>
  </section>
</div>
