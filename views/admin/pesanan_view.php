<?php
/** Daftar pesanan untuk Admin (FR-ADM-07). Variabel: $status, $hasil, $halaman, $per */
$nada = static fn (string $s): string => match (true) {
    $s === 'selesai' => 'berhasil',
    in_array($s, ['ditolak', 'dibatalkan', 'tidak_dapat_diverifikasi'], true) => 'gagal',
    in_array($s, ['menunggu_konfirmasi', 'menunggu_persetujuan_pembatalan', 'menunggu_verifikasi_admin'], true) => 'perhatian',
    default => 'proses',
};
$mulai = ($halaman - 1) * $per;
?>
<header class="kepala-admin kepala-admin--hias">
  <div>
    <h1>Pesanan</h1>
    <p>Pantau pesanan di Relova. Perubahan status oleh Admin dilakukan dari halaman laporan yang merujuk pesanan.</p>
  </div>
  <?= View::render('admin/ilustrasi', ['nama' => 'kotak']) ?>
</header>

<section class="kartu-admin">
  <div class="kartu-admin__kepala">
    <h2><?= (int) $hasil['total'] ?> pesanan</h2>
    <form class="saring-admin saring-admin--ringkas" method="get" action="<?= e(url('/admin/pesanan')) ?>">
      <label class="sr-only" for="status">Status pesanan</label>
      <select id="status" name="status" data-kirim-saat-ubah>
        <option value="">Semua status</option>
        <?php foreach (daftar('status_pesanan') as $k => $t): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="tombol tombol--kecil" type="submit">Terapkan</button></noscript>
    </form>
  </div>

  <?php if (!$hasil['baris']): ?>
    <div class="kosong"><h2>Tidak ada pesanan</h2><p>Belum ada pesanan dengan status ini.</p></div>
  <?php else: ?>
    <div class="tabel-gulir">
      <table class="tabel tabel-admin">
        <thead><tr><th scope="col">No</th><th scope="col">Kode</th><th scope="col">Produk</th><th scope="col">Pembeli</th><th scope="col">Penjual</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Diperbarui</th><th scope="col" class="rata-kanan">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($hasil['baris'] as $i => $p): ?>
            <tr>
              <td class="redup"><?= $mulai + $i + 1 ?></td>
              <td><a href="<?= e(url('/admin/pesanan/' . $p['id'])) ?>"><strong>#<?= (int) $p['id'] ?></strong></a></td>
              <td><?= e($p['produk_nama']) ?></td>
              <td><?= e($p['buyer_nama']) ?></td>
              <td><?= e($p['seller_nama']) ?></td>
              <td class="sel-harga"><?= e(rupiah((int) $p['harga'])) ?></td>
              <td><span class="lencana-tabel lencana-tabel--<?= e($nada($p['status'])) ?>"><?= e(label('status_pesanan', $p['status'])) ?></span></td>
              <td class="sel-tanggal"><?= e(tanggal($p['diubah_at'], false)) ?></td>
              <td class="rata-kanan"><a class="tombol-bulat" href="<?= e(url('/admin/pesanan/' . $p['id'])) ?>" title="Lihat detail"><?= View::ikon('mata', 'Lihat pesanan #' . $p['id']) ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= View::render('admin/paginasi', ['total' => $hasil['total'], 'halaman' => $halaman, 'per' => $per, 'jumlahTampil' => count($hasil['baris'])]) ?>
  <?php endif; ?>
</section>
