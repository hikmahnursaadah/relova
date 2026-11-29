<?php
/**
 * Dasbor Admin (FR-ADM-01).
 * Variabel: $r (ringkasan), $mendesak (laporan Menunggu Pemeriksaan terlama), $grafik (12 bulan), $aktivitas (5 terbaru)
 */
$lap = $r['laporan'];
$akun = Auth::akun();
$namaDepan = preg_split('/\s+/', trim($akun['nama'] ?? 'Admin'))[0] ?: 'Admin';
$hariIni = tanggal(date('Y-m-d H:i:s'), false);
$NAMA_HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
// Rupiah ringkas untuk kartu angka, misalnya Rp 125,5 jt.
$rupiahRingkas = static function (int $n): string {
    return match (true) {
        $n >= 1_000_000_000 => 'Rp ' . str_replace('.', ',', (string) round($n / 1_000_000_000, 1)) . ' M',
        $n >= 1_000_000     => 'Rp ' . str_replace('.', ',', (string) round($n / 1_000_000, 1)) . ' jt',
        default             => rupiah($n),
    };
};
$angka = [
    ['label' => 'Total pengguna',   'nilai' => number_format($r['pengguna'], 0, ',', '.'), 'ket' => $r['ditangguhkan'] . ' ditangguhkan', 'ikon' => 'profil', 'url' => '/admin/pengguna'],
    ['label' => 'Total pesanan',    'nilai' => number_format($r['pesanan'], 0, ',', '.'),  'ket' => $r['pesanan_aktif'] . ' masih berjalan', 'ikon' => 'tas', 'url' => '/admin/pesanan'],
    ['label' => 'Total produk',     'nilai' => number_format($r['produk'], 0, ',', '.'),   'ket' => $r['produk_tampil'] . ' tampil di katalog', 'ikon' => 'baju', 'url' => '/admin/produk'],
    ['label' => 'Transaksi selesai', 'nilai' => $rupiahRingkas($r['nilai_selesai']), 'judul' => rupiah($r['nilai_selesai']),                'ket' => $r['pesanan_selesai'] . ' pesanan selesai', 'ikon' => 'grafik', 'url' => '/admin/pesanan?status=selesai'],
];
$ikonObjek = ['akun' => 'profil', 'produk' => 'baju', 'pesanan' => 'tas', 'laporan' => 'bendera', 'struktur' => 'label'];
?>
<section class="sambutan-admin" aria-labelledby="judul-dasbor">
  <div class="sambutan-admin__isi">
    <header class="kepala-admin kepala-admin--hias">
      <div>
        <h1 id="judul-dasbor">Halo, <?= e($namaDepan) ?>! <span class="kilau" aria-hidden="true">✦</span></h1>
        <p>Selamat datang kembali di panel Relova. Angka dihitung saat halaman ini dibuka.</p>
        <p class="chip-tanggal"><?= View::ikon('kalender') ?> <?= e($NAMA_HARI[(int) date('w')] . ', ' . $hariIni) ?></p>
      </div>
      <?= View::render('admin/ilustrasi', ['nama' => 'tas']) ?>
    </header>

    <?php if ($r['lewat_batas'] > 0): ?>
      <div class="pesan pesan--galat" role="alert">
        <?= View::ikon('peringatan') ?>
        <p><strong><?= $r['lewat_batas'] ?> laporan</strong> sudah lebih dari <?= (int) config('waktu.batas_laporan_jam') ?> jam menunggu pemeriksaan. <a href="<?= e(url('/admin/laporan?status=menunggu_pemeriksaan')) ?>">Periksa sekarang</a></p>
      </div>
    <?php endif; ?>

    <ul class="angka-admin">
      <?php foreach ($angka as $a): ?>
        <li>
          <a class="angka-admin__kartu" href="<?= e(url($a['url'])) ?>">
            <span class="angka-admin__ikon"><?= View::ikon($a['ikon']) ?></span>
            <strong<?= isset($a['judul']) ? ' title="' . e($a['judul']) . '"' : '' ?>><?= e($a['nilai']) ?></strong>
            <span class="angka-admin__label"><?= e($a['label']) ?></span>
            <span class="angka-admin__ket"><?= e($a['ket']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="dasbor-admin__baris">
      <section class="kartu-admin" aria-labelledby="judul-grafik">
        <div class="kartu-admin__kepala">
          <h2 id="judul-grafik">Grafik transaksi selesai</h2>
          <div class="segmen segmen--kecil" role="group" aria-label="Rentang grafik" data-rentang-grafik>
            <button type="button" data-bulan="3">3 bulan</button>
            <button type="button" data-bulan="6">6 bulan</button>
            <button type="button" data-bulan="12" aria-pressed="true">1 tahun</button>
          </div>
        </div>
        <div class="grafik" data-grafik>
          <script type="application/json" data-grafik-data><?= json_encode($grafik, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
          <svg class="grafik__svg" role="img" aria-label="Grafik nilai pesanan selesai per bulan" data-grafik-svg></svg>
          <div class="grafik__tip" data-grafik-tip hidden></div>
        </div>
        <p class="sel-kecil">Nilai harga pesanan yang selesai. Pembayaran tetap terjadi langsung antara pembeli dan penjual.</p>
        <table class="sr-only">
          <caption>Pesanan selesai per bulan</caption>
          <thead><tr><th scope="col">Bulan</th><th scope="col">Pesanan</th><th scope="col">Nilai</th></tr></thead>
          <tbody><?php foreach ($grafik as $g): ?><tr><td><?= e($g['label']) ?></td><td><?= (int) $g['jumlah'] ?></td><td><?= e(rupiah($g['nilai'])) ?></td></tr><?php endforeach; ?></tbody>
        </table>
      </section>

      <section class="kartu-admin" aria-labelledby="judul-aktivitas">
        <div class="kartu-admin__kepala">
          <h2 id="judul-aktivitas">Aktivitas terbaru</h2>
          <a class="tautan-panah" href="<?= e(url('/admin/aktivitas')) ?>">Lihat semua <?= View::ikon('panah') ?></a>
        </div>
        <?php if (!$aktivitas): ?>
          <p class="redup kecil">Belum ada tindakan Admin yang tercatat.</p>
        <?php else: ?>
          <ul class="jejak-admin">
            <?php foreach ($aktivitas as $x): ?>
              <li>
                <span class="jejak-admin__ikon"><?= View::ikon($ikonObjek[$x['objek_tipe']] ?? 'info') ?></span>
                <span>
                  <strong><?= e(AktivitasAdminModel::TINDAKAN[$x['tindakan']] ?? $x['tindakan']) ?> · <?= e(ucfirst($x['objek_tipe'])) ?> #<?= (int) $x['objek_id'] ?></strong>
                  <small><?= e($x['admin_nama']) ?> · <?= e(tanggal($x['dibuat_at'])) ?></small>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <div class="dasbor-admin__baris dasbor-admin__baris--rata">
      <section class="kartu-admin" aria-labelledby="judul-laporan">
        <div class="kartu-admin__kepala">
          <h2 id="judul-laporan">Laporan</h2>
          <a class="tautan-panah" href="<?= e(url('/admin/laporan')) ?>">Buka antrean <?= View::ikon('panah') ?></a>
        </div>
        <ul class="status-admin">
          <?php foreach (array_keys(daftar('status_laporan')) as $s): ?>
            <li><a href="<?= e(url('/admin/laporan?status=' . $s)) ?>"><strong><?= (int) $lap[$s] ?></strong><span><?= e(label('status_laporan', $s)) ?></span></a></li>
          <?php endforeach; ?>
          <li><a href="<?= e(url('/admin/pesanan?status=menunggu_verifikasi_admin')) ?>"><strong><?= (int) $r['verifikasi'] ?></strong><span>Pesanan menunggu verifikasi</span></a></li>
          <li><a href="<?= e(url('/admin/produk?visibilitas=disembunyikan')) ?>"><strong><?= (int) $r['produk_moderasi'] ?></strong><span>Produk disembunyikan Admin</span></a></li>
        </ul>
      </section>

      <section class="kartu-admin" aria-labelledby="judul-antrean">
        <div class="kartu-admin__kepala"><h2 id="judul-antrean">Antrean terlama</h2></div>
        <?php if (!$mendesak): ?>
          <p class="redup kecil">Tidak ada laporan yang menunggu pemeriksaan.</p>
        <?php else: ?>
          <ul class="jejak-admin">
            <?php foreach ($mendesak as $l): ?>
              <li>
                <span class="jejak-admin__ikon"><?= View::ikon('bendera') ?></span>
                <span>
                  <a href="<?= e(url('/admin/laporan/' . $l['id'])) ?>"><strong>#<?= (int) $l['id'] ?> · <?= e(label('kategori_laporan', $l['kategori'])) ?></strong></a>
                  <small><?= e(tanggal($l['dibuat_at'])) ?>
                    <?php if ($l['lewat_batas']): ?> · <span class="teks-gagal">Melewati batas waktu</span><?php endif; ?>
                    <?php if ($l['konflik_kepentingan']): ?> · Konflik kepentingan<?php endif; ?></small>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  </div>
</section>
