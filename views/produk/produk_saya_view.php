<?php
/**
 * Produk Saya (FR-PRD-07 s.d. FR-PRD-10).
 * Variabel: $produk (sudah disaring), $jumlah (per kelompok), $dipilih (kelompok tab)
 */
$kartu = [
    'semua'    => ['label' => 'Total produk',    'ket' => 'Semua listing aktif milikmu', 'ikon' => 'baju'],
    'tersedia' => ['label' => 'Tampil di katalog', 'ket' => 'Bisa dipesan pembeli',     'ikon' => 'mata'],
    'pesanan'  => ['label' => 'Dalam pesanan',   'ket' => 'Menunggu atau sedang dipesan', 'ikon' => 'jam'],
    'terjual'  => ['label' => 'Terjual',         'ket' => 'Pesanan sudah selesai',       'ikon' => 'centang'],
];
$tab = ['semua' => 'Semua', 'tersedia' => 'Tersedia', 'pesanan' => 'Dalam pesanan', 'terjual' => 'Terjual', 'disembunyikan' => 'Disembunyikan'];
$alamat = static fn (string $k): string => url('/jual/produk' . ($k === 'semua' ? '' : '?status=' . $k));
?>
<section class="panel-jual" aria-labelledby="judul-produk-saya">
  <header class="panel-jual__kepala">
    <div>
      <h1 id="judul-produk-saya">Produk Saya</h1>
      <p>Produk yang sedang dipesan atau sudah terjual tidak bisa diubah atau dihapus.</p>
    </div>
    <a class="tombol tombol--pil" href="<?= e(url('/jual/produk/baru')) ?>"><?= View::ikon('tambah') ?> Tambah produk</a>
  </header>

  <ul class="kartu-angka-deret">
    <?php foreach ($kartu as $kunci => $k): ?>
      <li>
        <a class="kartu-angka<?= $dipilih === $kunci ? ' is-pilih' : '' ?>" href="<?= e($alamat($kunci)) ?>"<?= $dipilih === $kunci ? ' aria-current="page"' : '' ?>>
          <span class="kartu-angka__label"><?= View::ikon($k['ikon']) ?> <?= e($k['label']) ?></span>
          <span class="kartu-angka__panah"><?= View::ikon('panah') ?></span>
          <strong class="kartu-angka__nilai"><?= (int) $jumlah[$kunci] ?></strong>
          <span class="kartu-angka__ket"><?= e($k['ket']) ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="bar-tabel">
    <div class="bar-tabel__kiri">
      <h2>Daftar produk</h2>
      <nav class="segmen" aria-label="Saring produk">
        <?php foreach ($tab as $kunci => $teks): ?>
          <a href="<?= e($alamat($kunci)) ?>"<?= $dipilih === $kunci ? ' aria-current="page"' : '' ?>><?= e($teks) ?> <span><?= (int) $jumlah[$kunci] ?></span></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <?php if ($produk): ?>
      <label class="cari-tabel">
        <span class="sr-only">Cari nama produk</span>
        <input type="search" placeholder="Cari nama produk" data-cari-tabel="tabel-produk" autocomplete="off">
        <?= View::ikon('cari') ?>
      </label>
    <?php endif; ?>
  </div>

  <?php if (!$produk): ?>
    <div class="kosong">
      <?php if ($dipilih === 'semua'): ?>
        <h2>Kamu belum punya produk</h2>
        <p>Unggah barang pertamamu. Siapkan foto asli dan meteran: kamu akan diminta mengisi ukuran aktual barang dalam cm.</p>
        <p><a class="tombol" href="<?= e(url('/jual/produk/baru')) ?>">Tambah produk</a></p>
      <?php else: ?>
        <?php $pesanKosong = [
            'tersedia'      => ['Belum ada produk yang tampil di katalog', 'Produk yang tersedia dan tidak disembunyikan akan muncul di sini.'],
            'pesanan'       => ['Belum ada produk yang sedang dipesan', 'Saat pembeli memesan, produknya pindah ke sini sampai pesanan berakhir.'],
            'terjual'       => ['Belum ada produk yang terjual', 'Produk dari pesanan yang selesai akan tercatat di sini.'],
            'disembunyikan' => ['Belum ada produk yang disembunyikan', 'Produk yang kamu sembunyikan dari katalog akan muncul di sini dan bisa ditampilkan kembali.'],
        ][$dipilih] ?? ['Belum ada produk di kelompok ini', '']; ?>
        <h2><?= e($pesanKosong[0]) ?></h2>
        <?php if ($pesanKosong[1] !== ''): ?><p><?= e($pesanKosong[1]) ?></p><?php endif; ?>
        <p><a class="tombol tombol--garis" href="<?= e($alamat('semua')) ?>">Lihat semua produk</a></p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="panel-tabel">
      <table class="tabel-jual" id="tabel-produk">
        <thead>
          <tr>
            <th scope="col">Produk</th>
            <th scope="col">Harga</th>
            <th scope="col">Kondisi</th>
            <th scope="col">Ditambahkan</th>
            <th scope="col">Status</th>
            <th scope="col" class="rata-kanan">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($produk as $p):
            $tersedia = $p['siklus'] === 'tersedia';
            $olehSeller = $p['visibilitas'] === 'disembunyikan' && $p['sumber_sembunyi'] === 'seller';
            $olehAdmin = $p['visibilitas'] === 'disembunyikan' && $p['sumber_sembunyi'] !== 'seller';
          ?>
            <tr data-cari="<?= e(mb_strtolower($p['nama'] . ' ' . $p['tipe_nama'])) ?>">
              <td data-judul="Produk">
                <div class="sel-produk">
                  <span class="sel-produk__foto"><?php if ($p['sampul']): ?><img src="<?= e(ProdukModel::urlFoto($p['sampul'])) ?>" alt="" loading="lazy"><?php endif; ?></span>
                  <span class="sel-produk__teks">
                    <a href="<?= e(url('/produk/' . $p['id'])) ?>"><?= e($p['nama']) ?></a>
                    <small><?= e($p['tipe_nama']) ?></small>
                  </span>
                </div>
              </td>
              <td data-judul="Harga" class="sel-harga"><?= e(rupiah((int) $p['harga'])) ?></td>
              <td data-judul="Kondisi"><?= e(label('kondisi', $p['kondisi'])) ?></td>
              <td data-judul="Ditambahkan"><?= e(tanggal($p['dibuat_at'], false)) ?></td>
              <td data-judul="Status">
                <div class="sel-status">
                  <?= View::status('siklus_produk', $p['siklus']) ?>
                  <?php if ($p['visibilitas'] === 'disembunyikan'): ?><?= View::status('visibilitas', 'disembunyikan', label('sumber_sembunyi', $p['sumber_sembunyi'])) ?><?php endif; ?>
                </div>
                <?php if ($olehAdmin): ?><p class="bantuan">Hanya Admin yang bisa menampilkannya kembali.</p><?php endif; ?>
              </td>
              <td data-judul="Aksi" class="rata-kanan">
                <?php if ($tersedia): ?>
                  <div class="aksi-ikon">
                    <a class="tombol-bulat" href="<?= e(url('/jual/produk/' . $p['id'] . '/edit')) ?>" title="Ubah produk"><?= View::ikon('pensil', 'Ubah ' . $p['nama']) ?></a>
                    <?php if ($p['visibilitas'] === 'publik'): ?>
                      <form data-api action="<?= e(url('/api/produk/' . $p['id'] . '/sembunyikan')) ?>" method="post"
                            data-konfirmasi data-konfirmasi-judul="Sembunyikan produk ini?"
                            data-konfirmasi-teks="Produk tidak akan tampil di katalog sampai kamu menampilkannya lagi."
                            data-konfirmasi-tombol="Ya, sembunyikan">
                        <button class="tombol-bulat" type="submit" title="Sembunyikan dari katalog"><?= View::ikon('mata-tutup', 'Sembunyikan ' . $p['nama']) ?></button>
                      </form>
                    <?php elseif ($olehSeller): ?>
                      <form data-api action="<?= e(url('/api/produk/' . $p['id'] . '/tampilkan')) ?>" method="post">
                        <button class="tombol-aksi" type="submit" title="Tampilkan lagi di katalog"><?= View::ikon('mata') ?> Tampilkan kembali<span class="sr-only"> <?= e($p['nama']) ?></span></button>
                      </form>
                    <?php endif; ?>
                    <form data-api action="<?= e(url('/api/produk/' . $p['id'] . '/hapus')) ?>" method="post"
                          data-konfirmasi data-konfirmasi-bahaya="ya" data-konfirmasi-judul="Hapus produk ini?"
                          data-konfirmasi-teks="Produk dihapus dari katalog dan tidak bisa ditampilkan lagi. Jika ingin menjualnya lagi nanti, kamu perlu membuat listing baru."
                          data-konfirmasi-tombol="Ya, hapus produk">
                      <button class="tombol-bulat tombol-bulat--bahaya" type="submit" title="Hapus produk"><?= View::ikon('sampah', 'Hapus ' . $p['nama']) ?></button>
                    </form>
                  </div>
                <?php else: ?>
                  <?php if ($p['siklus'] === 'terjual'): ?>
                    <a class="tombol-aksi tombol-aksi--garis" href="<?= e(url('/jual/riwayat')) ?>"><?= View::ikon('jam') ?> Lihat riwayat</a>
                  <?php else: ?>
                    <a class="tombol-aksi" href="<?= e(url('/jual/pesanan')) ?>"><?= View::ikon('tas') ?> Proses pesanan</a>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="tabel-kosong" data-kosong-untuk="tabel-produk" hidden>Tidak ada produk yang cocok dengan pencarian.</p>
    </div>
  <?php endif; ?>
</section>
