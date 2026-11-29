<?php
/** Daftar produk untuk Admin (FR-ADM-05). Variabel: $f, $hasil, $halaman, $per */
?>
<header class="kepala-admin kepala-admin--hias">
  <div>
    <h1>Produk</h1>
    <p>Pantau seluruh produk di Relova. Ada <?= (int) $hasil['total'] ?> produk sesuai filter.</p>
  </div>
  <?= View::render('admin/ilustrasi', ['nama' => 'tas']) ?>
</header>

<form class="saring-admin saring-admin--lepas" method="get" action="<?= e(url('/admin/produk')) ?>" role="search">
  <label class="saring-admin__cari">
    <span class="sr-only">Cari nama produk</span>
    <?= View::ikon('cari') ?>
    <input id="q" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="Cari produk">
  </label>
  <label class="sr-only" for="siklus">Siklus</label>
  <select id="siklus" name="siklus" data-kirim-saat-ubah>
    <option value="">Semua siklus</option>
    <?php foreach (daftar('siklus_produk') as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['siklus'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <label class="sr-only" for="visibilitas">Visibilitas</label>
  <select id="visibilitas" name="visibilitas" data-kirim-saat-ubah>
    <option value="">Semua visibilitas</option>
    <?php foreach (daftar('visibilitas') as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['visibilitas'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <?php if ($f['seller']): ?><input type="hidden" name="seller" value="<?= (int) $f['seller'] ?>"><?php endif; ?>
  <button class="tombol tombol--kecil" type="submit">Cari</button>
</form>

<?php if (!$hasil['baris']): ?>
  <div class="kosong"><h2>Tidak ada produk yang cocok</h2><p>Ubah filter untuk melihat produk lain.</p></div>
<?php else: ?>
  <ul class="grid-produk-admin">
    <?php foreach ($hasil['baris'] as $p): ?>
      <li class="kartu-produk-admin">
        <a class="kartu-produk-admin__foto" href="<?= e(url('/admin/produk/' . $p['id'])) ?>" tabindex="-1" aria-hidden="true">
          <?php if ($p['sampul']): ?><img src="<?= e(ProdukModel::urlFoto($p['sampul'])) ?>" alt="" loading="lazy"><?php else: ?><?= View::ikon('foto') ?><?php endif; ?>
          <?php if ($p['visibilitas'] === 'disembunyikan'): ?><span class="kartu-produk-admin__tanda"><?= View::ikon('mata-tutup') ?> Disembunyikan</span><?php endif; ?>
        </a>
        <div class="kartu-produk-admin__isi">
          <h2><a href="<?= e(url('/admin/produk/' . $p['id'])) ?>"><?= e($p['nama']) ?></a></h2>
          <p class="sel-kecil">oleh <a href="<?= e(url('/admin/pengguna/' . $p['seller_id'])) ?>"><?= e($p['seller_nama']) ?></a></p>
          <div class="kartu-produk-admin__bawah">
            <strong><?= e(rupiah((int) $p['harga'])) ?></strong>
            <a class="tombol-bulat" href="<?= e(url('/admin/produk/' . $p['id'])) ?>" title="Buka detail"><?= View::ikon('panah', 'Buka detail ' . $p['nama']) ?></a>
          </div>
          <p class="sel-status">
            <?= View::status('siklus_produk', $p['siklus']) ?>
            <?php if ($p['visibilitas'] === 'disembunyikan'): ?><?= View::status('visibilitas', 'disembunyikan', label('sumber_sembunyi', $p['sumber_sembunyi'])) ?><?php endif; ?>
          </p>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <?= View::render('admin/paginasi', ['total' => $hasil['total'], 'halaman' => $halaman, 'per' => $per, 'jumlahTampil' => count($hasil['baris'])]) ?>
<?php endif; ?>
