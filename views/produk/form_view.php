<?php
/**
 * Form Tambah/Ubah Produk (FR-PRD-01 s.d. FR-PRD-04, FR-PRD-08).
 * Variabel: $p (null untuk produk baru), $struktur, $tipeLama (opsional)
 */
$b = config('batas');
$baru = $p === null;
$tipeLama ??= null;

// Data aturan ukuran per Tipe untuk produk-form.js.
$dataTipe = [];
foreach ($struktur as $k) {
    foreach ($k['jenis'] as $j) {
        foreach ($j['tipe'] as $t) {
            $dataTipe[$t['id']] = ['jenis_label' => $t['jenis_label'], 'kolom' => $t['kolom']];
        }
    }
}
if ($tipeLama !== null) {
    $dataTipe[(int) $tipeLama['id']] = ['jenis_label' => $tipeLama['jenis_label'], 'kolom' => $tipeLama['kolom']];
}
$nilaiUkuran = [];
foreach ($p['ukuran'] ?? [] as $u) {
    if ($u['nilai'] !== null) {
        $nilaiUkuran[$u['kode']] = angkaUkuran($u['nilai']);
    }
}
$tipeDipilih = $p !== null ? (int) $p['tipe_id'] : 0;
$jenisLabel = $tipeDipilih ? ($dataTipe[$tipeDipilih]['jenis_label'] ?? '') : '';
$aksi = $baru ? url('/api/produk') : url('/api/produk/' . $p['id'] . '/ubah');
?>
<form class="form form-produk" data-api action="<?= e($aksi) ?>" method="post" enctype="multipart/form-data" novalidate id="form-produk">
  <header class="panel-jual__kepala">
    <div>
      <h1><?= $baru ? 'Tambah produk' : 'Ubah produk' ?></h1>
      <p><?= $baru ? 'Produk langsung tampil di katalog setelah disimpan. Admin dapat memeriksanya kemudian.' : 'Perubahan langsung berlaku di halaman produk.' ?></p>
    </div>
    <div class="deret-tombol form-produk__aksi">
      <a class="tombol tombol--garis tombol--pil" href="<?= e(url('/jual/produk')) ?>">Batal</a>
      <button class="tombol tombol--pil" type="submit" data-memuat="Menyimpan"><?= $baru ? 'Simpan dan tampilkan' : 'Simpan perubahan' ?></button>
    </div>
  </header>

  <div class="pesan" data-pesan-form hidden></div>
  <script type="application/json" id="data-tipe"><?= json_encode(['tipe' => $dataTipe, 'nilai' => $nilaiUkuran], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

  <div class="form-produk__tata">
    <div class="form-produk__sisi">
      <section class="kartu-form" aria-labelledby="judul-foto">
        <h2 id="judul-foto">Foto produk</h2>
        <?php if (!$baru && $p['foto']): ?>
          <p class="kecil">Foto saat ini. Centang foto yang ingin dihapus.</p>
          <ul class="pratinjau-foto" id="foto-lama">
            <?php foreach ($p['foto'] as $i => $f): ?>
              <li>
                <span class="urutan"><?= $i + 1 ?></span>
                <img src="<?= e(ProdukModel::urlFoto($f['path'])) ?>" alt="Foto <?= $i + 1 ?>">
                <label><input type="checkbox" name="hapus_foto[]" value="<?= (int) $f['id'] ?>"> Hapus</label>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <div class="kolom">
          <label for="foto" class="zona-foto">
            <?= View::ikon('foto') ?>
            <strong><?= $baru ? 'Pilih foto barang' : 'Tambah foto' ?></strong>
            <span>Klik untuk memilih dari perangkat</span>
          </label>
          <input id="foto" name="foto[]" type="file" accept="image/jpeg,image/png,image/webp" multiple<?= $baru ? ' required' : '' ?> data-label="Foto produk"
                 data-maks-foto="<?= (int) $b['foto_produk']['maks'] ?>" data-maks-byte="<?= (int) config('batas.foto_maks_byte') ?>">
          <p class="bantuan"><?= $b['foto_produk']['min'] ?>–<?= $b['foto_produk']['maks'] ?> foto asli barang, JPG/PNG/WEBP, masing-masing maksimal 2 MB. Foto pertama menjadi sampul.</p>
          <p class="galat-kolom" data-galat-untuk="foto"></p>
        </div>
        <ul class="pratinjau-foto" id="foto-baru" aria-label="Pratinjau foto baru"></ul>
      </section>

      <section class="kartu-form" aria-labelledby="judul-status">
        <div class="kartu-form__judul">
          <h2 id="judul-status">Status</h2>
          <span class="titik-status<?= !$baru && ($p['visibilitas'] ?? 'publik') !== 'publik' ? ' titik-status--mati' : '' ?>" aria-hidden="true"></span>
        </div>
        <?php if ($baru): ?>
          <p class="status-baris"><?= View::status('visibilitas', 'publik', 'Publik') ?> Langsung tampil di katalog</p>
          <p class="bantuan">Kamu bisa menyembunyikannya kapan saja dari Produk Saya.</p>
        <?php else: ?>
          <p class="status-baris">
            <?= View::status('siklus_produk', $p['siklus']) ?>
            <?= $p['visibilitas'] === 'disembunyikan' ? View::status('visibilitas', 'disembunyikan', label('sumber_sembunyi', $p['sumber_sembunyi'])) : View::status('visibilitas', 'publik') ?>
          </p>
          <p class="bantuan">Tampilkan atau sembunyikan produk dari halaman Produk Saya.</p>
        <?php endif; ?>
      </section>

      <section class="kartu-form" aria-labelledby="judul-detail">
        <h2 id="judul-detail">Detail produk</h2>
      <div class="kolom">
        <label for="tipe_id">Tipe <span class="wajib" aria-hidden="true">*</span></label>
        <select id="tipe_id" name="tipe_id" required data-label="Tipe">
          <option value="">Pilih tipe</option>
          <?php foreach ($struktur as $k): ?>
            <?php foreach ($k['jenis'] as $j): ?>
              <optgroup label="<?= e($k['nama'] . ' — ' . $j['nama']) ?>">
                <?php foreach ($j['tipe'] as $t): ?>
                  <option value="<?= $t['id'] ?>"<?= $tipeDipilih === $t['id'] ? ' selected' : '' ?>><?= e($t['nama']) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if ($tipeLama !== null): ?>
            <optgroup label="Tipe lama (tidak dipakai untuk produk baru)">
              <option value="<?= (int) $tipeLama['id'] ?>" selected><?= e($tipeLama['kategori_nama'] . ' — ' . $tipeLama['nama']) ?></option>
            </optgroup>
          <?php endif; ?>
        </select>
        <p class="bantuan">Kolom ukuran di bawah menyesuaikan Tipe yang dipilih.</p>
        <p class="galat-kolom" data-galat-untuk="tipe_id"></p>
      </div>
      </section>
    </div>

    <div class="form-produk__utama">
      <nav class="tab-garis" aria-label="Bagian form">
        <a href="#bagian-umum" aria-current="true">Umum</a>
        <a href="#bagian-ukuran">Ukuran</a>
      </nav>

      <section class="kartu-form" id="bagian-umum" aria-labelledby="judul-umum">
        <h2 id="judul-umum">Umum</h2>
        <div class="kolom">
          <label for="nama">Nama produk <span class="wajib" aria-hidden="true">*</span></label>
          <input id="nama" name="nama" type="text" required minlength="<?= $b['nama_produk']['min'] ?>" maxlength="<?= $b['nama_produk']['maks'] ?>"
                 value="<?= e($p['nama'] ?? '') ?>" placeholder="Contoh: Kemeja linen krem lengan panjang">
          <p class="galat-kolom" data-galat-untuk="nama"></p>
        </div>
        <div class="kolom">
          <label for="deskripsi">Deskripsi <span class="wajib" aria-hidden="true">*</span></label>
          <textarea id="deskripsi" name="deskripsi" required minlength="<?= $b['deskripsi_produk']['min'] ?>" maxlength="<?= $b['deskripsi_produk']['maks'] ?>"
                    placeholder="Bahan, warna, cara pemakaian sebelumnya, dan kekurangan yang terlihat (noda, benang lepas, warna pudar)."><?= e($p['deskripsi'] ?? '') ?></textarea>
          <p class="bantuan">Tuliskan kekurangan atau cacat yang terlihat. <span data-hitung-untuk="deskripsi"></span></p>
          <p class="galat-kolom" data-galat-untuk="deskripsi"></p>
        </div>
      </section>

      <section class="kartu-form" aria-labelledby="judul-harga">
        <h2 id="judul-harga">Harga &amp; kondisi</h2>
        <div class="kolom">
          <label for="harga">Harga (Rp) <span class="wajib" aria-hidden="true">*</span></label>
          <div class="isian-awalan"><span aria-hidden="true">Rp</span><input id="harga" name="harga" type="number" required step="1" min="<?= $b['harga']['min'] ?>" max="<?= $b['harga']['maks'] ?>"
                 value="<?= e($p['harga'] ?? '') ?>" inputmode="numeric"></div>
          <p class="bantuan">Angka bulat tanpa titik, <?= e(rupiah($b['harga']['min'])) ?> sampai <?= e(rupiah($b['harga']['maks'])) ?>.</p>
          <p class="galat-kolom" data-galat-untuk="harga"></p>
        </div>
        <fieldset class="pilihan-ubin">
          <legend>Kondisi <span class="wajib" aria-hidden="true">*</span></legend>
          <?php foreach (daftar('kondisi') as $nilai => $teks): ?>
            <label class="pilihan ubin">
              <input type="radio" name="kondisi" value="<?= e($nilai) ?>" required data-label="Kondisi"<?= ($p['kondisi'] ?? '') === $nilai ? ' checked' : '' ?>>
              <span><strong><?= e($teks) ?></strong><small><?= e(label('kondisi_arti', $nilai)) ?></small></span>
            </label>
          <?php endforeach; ?>
          <p class="galat-kolom" data-galat-untuk="kondisi"></p>
        </fieldset>
      </section>

      <section class="kartu-form" id="bagian-ukuran" aria-labelledby="judul-ukuran">
        <h2 id="judul-ukuran">Ukuran</h2>
        <fieldset id="bagian-label"<?= $jenisLabel === '' || $jenisLabel === 'tidak_ada' ? ' hidden' : '' ?>>
          <legend>Ukuran label</legend>
          <div data-label-jenis="label"<?= $jenisLabel !== 'label' ? ' hidden' : '' ?>>
            <div class="kolom">
              <label for="ukuran_label">Tulisan ukuran di label barang</label>
              <input id="ukuran_label" name="ukuran_label" type="text" maxlength="<?= $b['ukuran_label_maks'] ?>" value="<?= e($p['ukuran_label'] ?? '') ?>" placeholder="Contoh: M, XL, 28" data-label="Ukuran label">
              <p class="galat-kolom" data-galat-untuk="ukuran_label"></p>
            </div>
            <label class="pilihan"><input type="checkbox" name="tanpa_label" value="1" id="tanpa_label"<?= !empty($p['tanpa_label']) ? ' checked' : '' ?>> <span>Tanpa Label Ukuran (label sudah hilang atau tidak ada)</span></label>
          </div>
          <div data-label-jenis="eu"<?= $jenisLabel !== 'eu' ? ' hidden' : '' ?>>
            <div class="kolom">
              <label for="ukuran_eu">Ukuran sepatu (EU)</label>
              <input id="ukuran_eu" name="ukuran_eu" type="number" step="0.5" min="<?= $b['ukuran_eu']['min'] ?>" max="<?= $b['ukuran_eu']['maks'] ?>"
                     value="<?= e(isset($p['ukuran_eu']) ? (string) (float) $p['ukuran_eu'] : '') ?>" data-label="Ukuran sepatu EU"
                     data-pesan-langkah="Ukuran EU hanya boleh bulat atau setengah, misalnya 38 atau 38,5.">
              <p class="bantuan">Jika label asli memakai ukuran US atau UK, tuliskan di Deskripsi.</p>
              <p class="galat-kolom" data-galat-untuk="ukuran_eu"></p>
            </div>
          </div>
        </fieldset>
        <fieldset>
          <legend>Ukuran aktual (cm)</legend>
          <p class="bantuan">Ukur barangnya langsung saat diletakkan rata, bukan tubuh pemakai. Semua kolom wajib diisi.</p>
          <div class="dua-kolom" id="kolom-ukuran" aria-live="polite">
            <?php if ($tipeDipilih && !empty($dataTipe[$tipeDipilih]['kolom'])): ?>
              <?php foreach ($dataTipe[$tipeDipilih]['kolom'] as $kolom): $nama = 'ukuran[' . $kolom['kode'] . ']'; ?>
                <div class="kolom">
                  <label for="ukuran-<?= e($kolom['kode']) ?>"><?= e($kolom['nama']) ?></label>
                  <div class="isian-dengan-satuan">
                    <input id="ukuran-<?= e($kolom['kode']) ?>" name="<?= e($nama) ?>" type="text" inputmode="decimal" required
                           pattern="\d{1,3}([.,]\d)?" data-pesan-pola="Isi angka dalam cm, misalnya 52 atau 52,5." value="<?= e($nilaiUkuran[$kolom['kode']] ?? '') ?>">
                    <span>cm</span>
                  </div>
                  <p class="galat-kolom" data-galat-untuk="<?= e($nama) ?>"></p>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p class="redup kecil">Pilih Tipe dulu untuk menampilkan kolom ukuran.</p>
            <?php endif; ?>
          </div>
        </fieldset>
      </section>

      <div class="deret-tombol form-produk__aksi-bawah">
        <button class="tombol" type="submit" data-memuat="Menyimpan"><?= $baru ? 'Simpan dan tampilkan' : 'Simpan perubahan' ?></button>
        <a class="tombol tombol--garis" href="<?= e(url('/jual/produk')) ?>">Batal</a>
      </div>
    </div>
  </div>
</form>
