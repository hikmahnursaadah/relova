<?php
/**
 * Struktur produk: Kategori → Jenis → Tipe (FR-ADM-06, SKS 5.6).
 * Admin hanya mengatur status aktif dan urutan. Data baru ditambah developer lewat file SQL.
 * Variabel: $struktur (semua, termasuk nonaktif), $tersedia (tipe_id => jumlah produk Tersedia)
 */
$baris = static function (string $tingkat, array $x, int $jumlahTersedia, string $kelas) {
    $aktif = (bool) $x['aktif'];
    $teksKonfirmasi = $aktif
        ? 'Produk baru tidak bisa memakai pilihan ini. ' . ($jumlahTersedia > 0 ? "Ada $jumlahTersedia produk Tersedia yang tetap tampil." : 'Produk lama tetap tampil.')
        : 'Pilihan ini bisa dipakai lagi untuk produk baru.';
    ob_start(); ?>
    <tr class="<?= e($kelas) ?>">
      <th scope="row"><?= e($x['nama']) ?></th>
      <td><?= $aktif ? View::status('status_akun', 'aktif', 'Aktif') : View::status('visibilitas', 'disembunyikan', 'Nonaktif') ?></td>
      <td><?= $tingkat === 'tipe' ? (int) $jumlahTersedia : '' ?></td>
      <td>
        <form class="urutan-form" data-api action="<?= e(url('/api/admin/struktur/urutan')) ?>" method="post" novalidate>
          <input type="hidden" name="tingkat" value="<?= e($tingkat) ?>"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
          <label class="sr-only" for="urut-<?= e($tingkat . $x['id']) ?>">Urutan <?= e($x['nama']) ?></label>
          <input id="urut-<?= e($tingkat . $x['id']) ?>" name="urutan" type="number" min="0" max="999" step="1" value="<?= (int) $x['urutan'] ?>" required>
          <button class="tombol tombol--teks tombol--kecil" type="submit">Simpan</button>
        </form>
      </td>
      <td>
        <form data-api action="<?= e(url('/api/admin/struktur/aktif')) ?>" method="post"
              data-konfirmasi data-konfirmasi-judul="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($x['nama']) ?>?"
              data-konfirmasi-teks="<?= e($teksKonfirmasi) ?>" data-konfirmasi-tombol="<?= $aktif ? 'Ya, nonaktifkan' : 'Ya, aktifkan' ?>">
          <input type="hidden" name="tingkat" value="<?= e($tingkat) ?>"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
          <input type="hidden" name="aktif" value="<?= $aktif ? '0' : '1' ?>">
          <button class="tombol tombol--garis tombol--kecil" type="submit"><?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?></button>
        </form>
      </td>
    </tr>
    <?php return (string) ob_get_clean();
};
?>
<?php
$ikonKategori = static function (string $nama): string {
    $n = mb_strtolower($nama);
    return match (true) {
        str_contains($n, 'sepatu') || str_contains($n, 'alas') => 'sepatu',
        str_contains($n, 'tas') || str_contains($n, 'aksesori') => 'tas',
        str_contains($n, 'pakaian') || str_contains($n, 'baju') || str_contains($n, 'atasan') || str_contains($n, 'bawahan') => 'baju',
        default => 'label',
    };
};
?>
<header class="kepala-admin kepala-admin--hias">
  <div>
    <h1>Kategori</h1>
    <p>Atur pilihan yang aktif dan urutannya. Menambah atau mengganti nama pilihan dilakukan developer.</p>
  </div>
  <?= View::render('admin/ilustrasi', ['nama' => 'baju']) ?>
</header>

<ul class="grid-kategori-admin">
  <?php foreach ($struktur as $k):
    $jumlahTipe = 0; $jumlahTersedia = 0;
    foreach ($k['jenis'] as $j) { foreach ($j['tipe'] as $t) { $jumlahTipe++; $jumlahTersedia += $tersedia[$t['id']] ?? 0; } }
  ?>
    <li>
      <a class="kartu-kategori-admin<?= $k['aktif'] ? '' : ' is-mati' ?>" href="#kat-<?= (int) $k['id'] ?>">
        <span class="kartu-kategori-admin__ikon"><?= View::ikon($ikonKategori($k['nama'])) ?></span>
        <strong><?= e($k['nama']) ?></strong>
        <span><?= $jumlahTersedia ?> produk tersedia</span>
        <small><?= count($k['jenis']) ?> jenis · <?= $jumlahTipe ?> tipe<?= $k['aktif'] ? '' : ' · Nonaktif' ?></small>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="pesan pesan--info"><?= View::ikon('info') ?><p>Menonaktifkan tidak menyembunyikan produk lama. Pilihan nonaktif tidak muncul di form Tambah Produk dan di filter Jelajahi.</p></div>

<?php foreach ($struktur as $k): ?>
  <section class="kartu-admin kartu-admin--jarak" id="kat-<?= (int) $k['id'] ?>" aria-labelledby="judul-kat-<?= (int) $k['id'] ?>">
    <div class="kartu-admin__kepala">
      <h2 id="judul-kat-<?= (int) $k['id'] ?>"><span class="kartu-kategori-admin__ikon kartu-kategori-admin__ikon--kecil"><?= View::ikon($ikonKategori($k['nama'])) ?></span> <?= e($k['nama']) ?></h2>
    </div>
    <div class="tabel-gulir">
      <table class="tabel tabel-admin tabel-struktur">
        <thead><tr><th scope="col">Nama</th><th scope="col">Status</th><th scope="col">Produk Tersedia</th><th scope="col">Urutan</th><th scope="col">Tindakan</th></tr></thead>
        <tbody>
          <?= $baris('kategori', $k, 0, 'tingkat-kategori') ?>
          <?php foreach ($k['jenis'] as $j): ?>
            <?= $baris('jenis', $j, 0, 'tingkat-jenis') ?>
            <?php foreach ($j['tipe'] as $t): ?>
              <?= $baris('tipe', $t, $tersedia[$t['id']] ?? 0, 'tingkat-tipe') ?>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endforeach; ?>
