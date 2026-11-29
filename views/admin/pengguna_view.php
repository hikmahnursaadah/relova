<?php
/** Daftar Pengguna (FR-ADM-02). Variabel: $f, $hasil, $halaman, $per */
$inisial = static function (string $nama): string {
    $kata = preg_split('/\s+/', trim($nama)) ?: [''];
    return mb_strtoupper(mb_substr($kata[0], 0, 1) . (isset($kata[1]) ? mb_substr($kata[1], 0, 1) : ''));
};
$mulai = ($halaman - 1) * $per;
?>
<header class="kepala-admin kepala-admin--hias">
  <div>
    <h1>Pengguna</h1>
    <p>Kelola data pengguna Relova. Ada <?= (int) $hasil['total'] ?> akun sesuai filter.</p>
  </div>
  <?= View::render('admin/ilustrasi', ['nama' => 'pengguna']) ?>
</header>

<section class="kartu-admin">
  <form class="saring-admin" method="get" action="<?= e(url('/admin/pengguna')) ?>" role="search">
    <label class="saring-admin__cari">
      <span class="sr-only">Cari nama atau email</span>
      <?= View::ikon('cari') ?>
      <input id="q" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="Cari nama atau email">
    </label>
    <label class="sr-only" for="status">Status akun</label>
    <select id="status" name="status" data-kirim-saat-ubah>
      <option value="">Semua status</option>
      <option value="aktif" <?= $f['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
      <option value="ditangguhkan" <?= $f['status'] === 'ditangguhkan' ? 'selected' : '' ?>>Ditangguhkan</option>
    </select>
    <button class="tombol tombol--kecil" type="submit">Cari</button>
  </form>

  <?php if (!$hasil['baris']): ?>
    <div class="kosong"><h2>Tidak ada pengguna yang cocok</h2><p>Coba kata kunci lain.</p></div>
  <?php else: ?>
    <div class="tabel-gulir">
      <table class="tabel tabel-admin">
        <thead><tr><th scope="col">No</th><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Produk</th><th scope="col">Dilaporkan</th><th scope="col">Tanggal bergabung</th><th scope="col" class="rata-kanan">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($hasil['baris'] as $i => $a): ?>
            <tr>
              <td class="redup"><?= $mulai + $i + 1 ?></td>
              <td><span class="sel-orang"><span class="avatar-mini" aria-hidden="true"><?= e($inisial($a['nama'])) ?></span><a href="<?= e(url('/admin/pengguna/' . $a['id'])) ?>"><?= e($a['nama']) ?></a></span></td>
              <td><?= e($a['email']) ?></td>
              <td><span class="titik-label titik-label--<?= $a['status'] === 'aktif' ? 'aktif' : 'mati' ?>"><?= $a['status'] === 'aktif' ? 'Aktif' : 'Ditangguhkan' ?></span></td>
              <td><?= (int) $a['jumlah_produk'] ?></td>
              <td><?= (int) $a['jumlah_dilaporkan'] ?></td>
              <td><?= e(tanggal($a['dibuat_at'], false)) ?></td>
              <td class="rata-kanan"><a class="tombol-bulat" href="<?= e(url('/admin/pengguna/' . $a['id'])) ?>" title="Lihat detail"><?= View::ikon('mata', 'Lihat detail ' . $a['nama']) ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= View::render('admin/paginasi', ['total' => $hasil['total'], 'halaman' => $halaman, 'per' => $per, 'jumlahTampil' => count($hasil['baris'])]) ?>
  <?php endif; ?>
</section>
