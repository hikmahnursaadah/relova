<?php
/**
 * Layout untuk Pengunjung dan Pengguna (Mode Beli / Mode Jual).
 * Variabel: $judul, $menuAktif, $konten, $skrip, $kelasBody (opsional, kelas untuk <body>).
 */
$akun = Auth::akun();
$menu = Navigasi::menuUtama();
$modeBeli = $menu['jenis'] === 'beli';
$jumlahKeranjang = 0;
$jumlahWishlist = 0;
$jumlahNotif = 0;
if ($akun !== null && $akun['peran'] === 'pengguna') {
    if ($modeBeli) {
        $jumlahKeranjang = KeranjangModel::jumlah((int) $akun['id']);
        $jumlahWishlist = WishlistModel::jumlah((int) $akun['id']);
    }
    $jumlahNotif = NotifikasiModel::jumlahBelumDibaca((int) $akun['id']);
}
$skrip = array_merge(['navbar'], $skrip);
require __DIR__ . '/kepala_view.php';
?>
<body<?= !empty($kelasBody) ? ' class="' . e($kelasBody) . '"' : '' ?>>
<a class="lewati" href="#konten">Langsung ke isi halaman</a>

<header class="navbar" data-navbar data-terbuka="false" data-mode="<?= e($menu['jenis']) ?>">
  <!-- Filter riak kaca (Liquid Glass). Dipakai lewat CSS hanya di browser yang mendukungnya. -->
  <svg class="kaca-filter" aria-hidden="true" focusable="false">
    <filter id="kaca-cair" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
      <feTurbulence type="fractalNoise" baseFrequency="0.006 0.018" numOctaves="2" seed="11" result="riak"/>
      <feGaussianBlur in="riak" stdDeviation="2.5" result="riak-halus"/>
      <feDisplacementMap in="SourceGraphic" in2="riak-halus" scale="42" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
  </svg>
  <div class="wadah">
    <div class="navbar__pil">
      <a class="logo" href="<?= e(url('/')) ?>">
        <?= View::ikon('gantungan') ?>
        <span class="logo__kata">Relova</span>
        <?php if ($menu['jenis'] === 'jual'): ?><span class="label-mode">Mode Jual</span><?php endif; ?>
      </a>

      <div class="navbar__menu" id="menu-utama">
        <nav aria-label="Menu utama">
          <ul class="menu-resleting">
            <?php foreach ($menu['item'] as $item): ?>
              <li>
                <a href="<?= e(url($item['url'])) ?>"<?= $menuAktif === $item['kunci'] ? ' aria-current="page"' : '' ?>>
                  <span class="tag"><?= e($item['label']) ?><?php if (!empty($item['angka'])): ?> <span class="angka" title="Perlu tanggapan Anda"><?= (int) $item['angka'] ?><span class="sr-only"> perlu tanggapan</span></span><?php endif; ?></span>
                </a>
              </li>
            <?php endforeach; ?>
            <?php if ($akun === null): /* di layar sempit tombol Masuk/Daftar pindah ke dalam menu */ ?>
              <li class="pemisah khusus-sempit" aria-hidden="true"></li>
              <li class="khusus-sempit"><a href="<?= e(url('/masuk')) ?>"><span class="tag">Masuk</span></a></li>
              <li class="khusus-sempit"><a href="<?= e(url('/daftar')) ?>"><span class="tag">Daftar akun</span></a></li>
            <?php endif; ?>
          </ul>
        </nav>
        <svg class="resleting-sisi" aria-hidden="true" focusable="false" data-resleting-sisi></svg>
      </div>

      <div class="aksi-kanan">
        <a class="tombol-ikon" href="<?= e(url('/jelajahi#cari')) ?>"><?= View::ikon('cari', 'Cari produk') ?></a>
        <?php if ($akun !== null && $akun['peran'] === 'pengguna'): ?>
          <?php if ($modeBeli): ?>
            <a class="tombol-ikon" href="<?= e(url('/keranjang')) ?>" aria-label="Keranjang<?= $jumlahKeranjang > 0 ? ', ' . (int) $jumlahKeranjang . ' barang' : '' ?>">
              <?= View::ikon('keranjang') ?>
              <?php if ($jumlahKeranjang > 0): ?><span class="lencana-ikon" aria-hidden="true"><?= (int) $jumlahKeranjang ?></span><?php endif; ?>
            </a>
            <a class="tombol-ikon" href="<?= e(url('/wishlist')) ?>" aria-label="Wishlist<?= $jumlahWishlist > 0 ? ', ' . (int) $jumlahWishlist . ' barang' : '' ?>">
              <?= View::ikon('hati') ?>
              <?php if ($jumlahWishlist > 0): ?><span class="lencana-ikon" aria-hidden="true"><?= (int) $jumlahWishlist ?></span><?php endif; ?>
            </a>
          <?php endif; ?>
          <a class="tombol-ikon" href="<?= e(url('/notifikasi')) ?>" aria-label="Notifikasi<?= $jumlahNotif > 0 ? ', ' . (int) $jumlahNotif . ' belum dibaca' : '' ?>">
            <?= View::ikon('lonceng') ?>
            <?php if ($jumlahNotif > 0): ?><span class="lencana-ikon" aria-hidden="true"><?= (int) $jumlahNotif ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
        <?php if ($akun === null): ?>
          <a class="tombol tombol--garis tombol--kecil tombol--pil khusus-lebar" href="<?= e(url('/masuk')) ?>">Masuk</a>
          <a class="tombol tombol--kecil tombol--pil khusus-lebar" href="<?= e(url('/daftar')) ?>">Daftar</a>
        <?php else: ?>
          <details class="menu-profil">
            <summary class="tombol-ikon" aria-label="Menu profil<?= $menu['laporanPerlu'] > 0 ? ' (ada laporan yang perlu ditanggapi)' : '' ?>">
              <?= View::ikon('profil') ?>
              <?php if ($menu['laporanPerlu'] > 0): ?><span class="titik-tanda" aria-hidden="true"></span><?php endif; ?>
            </summary>
            <div class="menu-profil__isi">
              <div class="menu-profil__nama"><strong><?= e($akun['nama']) ?></strong><br><span class="redup kecil"><?= e($akun['email']) ?></span></div>
              <a href="<?= e(url('/profil')) ?>"><?= View::ikon('profil') ?> Profil
                <?php if ($menu['laporanPerlu'] > 0): ?><span class="angka" title="Laporan yang perlu ditanggapi"><?= (int) $menu['laporanPerlu'] ?><span class="sr-only"> laporan perlu ditanggapi</span></span><?php endif; ?></a>
              <?php if ($akun['peran'] === 'pengguna'): ?>
                <?php if ($modeBeli): ?>
                  <a href="<?= e(url('/keranjang')) ?>"><?= View::ikon('keranjang') ?> Keranjang<?php if ($jumlahKeranjang > 0): ?><span class="angka"><?= (int) $jumlahKeranjang ?></span><?php endif; ?></a>
                  <a href="<?= e(url('/wishlist')) ?>"><?= View::ikon('hati') ?> Wishlist<?php if ($jumlahWishlist > 0): ?><span class="angka"><?= (int) $jumlahWishlist ?></span><?php endif; ?></a>
                <?php endif; ?>
                <a href="<?= e(url('/notifikasi')) ?>"><?= View::ikon('lonceng') ?> Notifikasi<?php if ($jumlahNotif > 0): ?><span class="angka"><?= (int) $jumlahNotif ?></span><?php endif; ?></a>
              <?php endif; ?>
              <a href="<?= e(url('/bantuan')) ?>"><?= View::ikon('info') ?> Bantuan</a>
              <a href="<?= e(url('/tentang')) ?>"><?= View::ikon('label') ?> Tentang Relova</a>
              <a href="<?= e(url('/aturan')) ?>"><?= View::ikon('bendera') ?> Aturan Platform</a>
              <form data-api action="<?= e(url('/api/akun/keluar')) ?>" method="post">
                <button type="submit"><?= View::ikon('keluar') ?> Keluar</button>
              </form>
            </div>
          </details>
        <?php endif; ?>
      </div>

      <button type="button" class="tombol-hamburger" aria-controls="menu-utama" aria-expanded="false" aria-label="Buka menu" data-tombol-menu>
        <span data-ikon="buka" class="ikon-wadah"><?= View::ikon('garis-tiga') ?></span>
        <span data-ikon="tutup" class="ikon-wadah"><?= View::ikon('tutup') ?></span>
      </button>
    </div>
  </div>
  <script>
    /* Keadaan awal dipasang sebelum halaman tampil, supaya tidak berkedip.
       Layar lebar: menu terbuka bila sesi ini sudah pernah membukanya. Layar sempit: selalu tertutup. */
    (function (n) {
      var sempit = window.matchMedia('(max-width: 960px)').matches;
      n.dataset.terbuka = !sempit && sessionStorage.getItem('relova:resleting') === 'terbuka' ? 'true' : 'false';
    })(document.currentScript.closest('.navbar'));
  </script>
</header>

<main id="konten" tabindex="-1">
  <div class="wadah">
    <?= $konten ?>
  </div>
</main>

<footer class="kaki">
  <div class="wadah kaki__isi">
    <ul>
      <li><a href="<?= e(url('/tentang')) ?>">Tentang Relova</a></li>
      <li><a href="<?= e(url('/aturan')) ?>">Aturan Platform</a></li>
      <li><a href="<?= e(url('/bantuan')) ?>">Bantuan</a></li>
    </ul>
    <p>Relova hanya mencatat pesanan. Pembayaran dan penyerahan barang dilakukan langsung antara pembeli dan penjual.</p>
  </div>
</footer>

<?php $pakaiGerak = true; require __DIR__ . '/bawah_view.php'; ?>
</body>
</html>
