<?php
/**
 * Jelajahi (FR-KAT-02 s.d. FR-KAT-06).
 * Variabel: $struktur, $filter, $hasil, $halaman, $jumlahHalaman, $opsiLabel, $kolomTipe
 */
$labelDipilih = $filter['label'] ?? [];
$kondisiDipilih = $filter['kondisi'] ?? [];

// Alamat halaman lain dengan filter yang sama.
$kueriDasar = $_GET;
unset($kueriDasar['halaman']);
$alamatHalaman = static fn (int $h): string => url('/jelajahi?' . http_build_query($kueriDasar + ['halaman' => $h]));

// Jumlah filter aktif, ditampilkan di bar Saring.
$jumlahUkuran = 0;
foreach ($filter['ukuran'] ?? [] as $r) {
    $jumlahUkuran += (int) (isset($r['min']) || isset($r['maks']));
}
$jumlahFilter = count($kondisiDipilih) + count($labelDipilih) + $jumlahUkuran
    + (int) !empty($filter['cakupan']) + (int) (isset($filter['harga_min']) || isset($filter['harga_maks']));
?>
<div class="kepala-halaman">
  <div>
    <h1>Jelajahi</h1>
    <p>Hanya barang yang masih tersedia yang ditampilkan.</p>
  </div>
</div>

<form method="get" action="<?= e(url('/jelajahi')) ?>" id="form-jelajahi">
  <div class="bar-cari">
    <label class="sr-only" for="cari">Cari nama produk</label>
    <input id="cari" type="search" name="q" value="<?= e($filter['q'] ?? '') ?>" placeholder="Cari nama produk, misalnya kemeja linen" maxlength="100">
    <button class="tombol" type="submit"><?= View::ikon('cari') ?> Cari</button>
  </div>

  <div class="bar-saring" role="group" aria-label="Saring barang">
    <span class="bar-saring__judul"><?= View::ikon('garis-tiga') ?> Saring<?php if ($jumlahFilter > 0): ?> <span class="angka" aria-label="<?= $jumlahFilter ?> filter aktif"><?= $jumlahFilter ?></span><?php endif; ?></span>

    <label class="sr-only" for="cakupan">Kategori, jenis, atau tipe</label>
    <select id="cakupan" name="cakupan" class="pil-pilih<?= !empty($filter['cakupan']) ? ' is-aktif' : '' ?>" data-kirim-otomatis>
      <option value="">Semua kategori</option>
      <?php foreach ($struktur as $k): ?>
        <option value="k<?= $k['id'] ?>"<?= ($filter['cakupan'] ?? '') === 'k' . $k['id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
        <?php foreach ($k['jenis'] as $j): ?>
          <option value="j<?= $j['id'] ?>"<?= ($filter['cakupan'] ?? '') === 'j' . $j['id'] ? ' selected' : '' ?>>&nbsp;&nbsp;<?= e($j['nama']) ?></option>
          <?php foreach ($j['tipe'] as $t): ?>
            <option value="t<?= $t['id'] ?>"<?= ($filter['cakupan'] ?? '') === 't' . $t['id'] ? ' selected' : '' ?>>&nbsp;&nbsp;&nbsp;&nbsp;<?= e($t['nama']) ?></option>
          <?php endforeach; ?>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </select>

    <details class="pil-saring<?= $kondisiDipilih ? ' is-aktif' : '' ?>">
      <summary>Kondisi<?php if ($kondisiDipilih): ?> <span class="angka"><?= count($kondisiDipilih) ?></span><?php endif; ?> <?= View::ikon('panah') ?></summary>
      <div class="pil-saring__panel">
        <fieldset>
          <legend>Kondisi</legend>
          <?php foreach (daftar('kondisi') as $nilai => $teks): ?>
            <label class="pilihan"><input type="checkbox" name="kondisi[]" value="<?= e($nilai) ?>"<?= in_array($nilai, $kondisiDipilih, true) ? ' checked' : '' ?>> <span><?= e($teks) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <button class="tombol tombol--kecil" type="submit">Terapkan</button>
      </div>
    </details>

    <?php $adaHarga = isset($filter['harga_min']) || isset($filter['harga_maks']); ?>
    <details class="pil-saring<?= $adaHarga ? ' is-aktif' : '' ?>">
      <summary>Harga<?php if ($adaHarga): ?> <span class="angka">1</span><?php endif; ?> <?= View::ikon('panah') ?></summary>
      <div class="pil-saring__panel">
        <fieldset>
          <legend>Harga (Rp)</legend>
          <div class="dua-kolom">
            <div class="kolom"><label for="harga_min" class="kecil">Dari</label><input id="harga_min" name="harga_min" type="number" min="0" step="1000" value="<?= e($filter['harga_min'] ?? '') ?>"></div>
            <div class="kolom"><label for="harga_maks" class="kecil">Sampai</label><input id="harga_maks" name="harga_maks" type="number" min="0" step="1000" value="<?= e($filter['harga_maks'] ?? '') ?>"></div>
          </div>
        </fieldset>
        <button class="tombol tombol--kecil" type="submit">Terapkan</button>
      </div>
    </details>

    <details class="pil-saring<?= $labelDipilih ? ' is-aktif' : '' ?>">
      <summary>Ukuran label<?php if ($labelDipilih): ?> <span class="angka"><?= count($labelDipilih) ?></span><?php endif; ?> <?= View::ikon('panah') ?></summary>
      <div class="pil-saring__panel">
        <fieldset>
          <legend>Ukuran label</legend>
          <?php if ($opsiLabel): ?>
            <div class="grup-pilihan">
              <?php foreach ($opsiLabel as $o): ?>
                <label class="pilihan"><input type="checkbox" name="label[]" value="<?= e($o['nilai']) ?>"<?= in_array($o['nilai'], $labelDipilih, true) ? ' checked' : '' ?>> <span><?= e($o['label']) ?></span></label>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="bantuan">Belum ada ukuran label di cakupan ini.</p>
          <?php endif; ?>
        </fieldset>
        <?php if ($opsiLabel): ?><button class="tombol tombol--kecil" type="submit">Terapkan</button><?php endif; ?>
      </div>
    </details>

    <details class="pil-saring<?= $jumlahUkuran ? ' is-aktif' : '' ?>">
      <summary>Ukuran aktual<?php if ($jumlahUkuran): ?> <span class="angka"><?= $jumlahUkuran ?></span><?php endif; ?> <?= View::ikon('panah') ?></summary>
      <div class="pil-saring__panel pil-saring__panel--lebar">
        <fieldset>
          <legend>Ukuran aktual (cm)</legend>
          <?php if ($kolomTipe): ?>
            <?php foreach ($kolomTipe as $kolom): $r = $filter['ukuran'][$kolom['id']] ?? []; ?>
              <div class="kolom">
                <span class="label kecil"><?= e($kolom['nama']) ?></span>
                <div class="dua-kolom">
                  <input type="number" step="0.5" min="0" max="300" name="ukuran[<?= $kolom['id'] ?>][min]" value="<?= e(isset($r['min']) ? angkaUkuran($r['min']) : '') ?>" aria-label="<?= e($kolom['nama']) ?> dari" placeholder="dari">
                  <input type="number" step="0.5" min="0" max="300" name="ukuran[<?= $kolom['id'] ?>][maks]" value="<?= e(isset($r['maks']) ? angkaUkuran($r['maks']) : '') ?>" aria-label="<?= e($kolom['nama']) ?> sampai" placeholder="sampai">
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="bantuan">Pilih satu Tipe di Kategori (misalnya Kemeja) untuk menyaring berdasarkan ukuran aktual, karena setiap Tipe punya ukuran yang berbeda.</p>
          <?php endif; ?>
        </fieldset>
        <?php if ($kolomTipe): ?><button class="tombol tombol--kecil" type="submit">Terapkan</button><?php endif; ?>
      </div>
    </details>

    <?php if ($jumlahFilter > 0): ?>
      <a class="bar-saring__hapus" href="<?= e(url('/jelajahi')) ?>" title="Hapus semua filter"><?= View::ikon('tutup') ?> Hapus</a>
    <?php endif; ?>

    <label class="pil-urut" for="urut"><span>Urutkan</span>
    <select id="urut" name="urut" class="pil-pilih" data-kirim-saat-ubah>
      <option value="terbaru"<?= $filter['urut'] === 'terbaru' ? ' selected' : '' ?>>Terbaru</option>
      <option value="termurah"<?= $filter['urut'] === 'termurah' ? ' selected' : '' ?>>Termurah</option>
      <option value="termahal"<?= $filter['urut'] === 'termahal' ? ' selected' : '' ?>>Termahal</option>
    </select>
    </label>
    <noscript><button class="tombol tombol--kecil" type="submit">Terapkan</button></noscript>
  </div>

  <div class="tata-jelajahi">
    <section aria-labelledby="judul-hasil">
      <div class="ringkas-hasil">
        <h2 id="judul-hasil" class="tanpa-jarak"><?= number_format($hasil['total'], 0, ',', '.') ?> barang</h2>
        <?php if ($jumlahHalaman > 1): ?><span class="redup kecil">Halaman <?= $halaman ?> dari <?= $jumlahHalaman ?></span><?php endif; ?>
      </div>

      <?php if ($hasil['baris']): ?>
        <div class="katalog">
          <?php foreach ($hasil['baris'] as $item): ?>
            <?= View::render('produk/kartu', ['item' => $item]) ?>
          <?php endforeach; ?>
        </div>
        <?php if ($jumlahHalaman > 1): ?>
          <nav aria-label="Halaman hasil">
            <ul class="paginasi">
              <?php for ($h = 1; $h <= $jumlahHalaman; $h++): ?>
                <li><?php if ($h === $halaman): ?><span aria-current="page"><?= $h ?></span><?php else: ?><a href="<?= e($alamatHalaman($h)) ?>"><?= $h ?></a><?php endif; ?></li>
              <?php endfor; ?>
            </ul>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="kosong">
          <h2>Tidak ada barang yang cocok</h2>
          <p>Coba longgarkan filter, misalnya hapus rentang ukuran atau harga, atau cari dengan kata yang lebih umum.</p>
          <p><a class="tombol tombol--garis" href="<?= e(url('/jelajahi')) ?>">Tampilkan semua barang</a></p>
        </div>
      <?php endif; ?>
    </section>
  </div>
</form>
