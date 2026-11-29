<?php
/**
 * Layout untuk Admin: bilah atas navy, tanpa resleting (keputusan navbar Tahap 0).
 * Variabel: $judul, $menuAktif, $konten, $skrip.
 */
$akun = Auth::akun();
require __DIR__ . '/kepala_view.php';
?>
<body>
<a class="lewati" href="#konten">Langsung ke isi halaman</a>

<header class="bilah-admin">
  <div class="wadah bilah-admin__isi">
    <a class="logo" href="<?= e(url('/admin')) ?>">
      <?= View::ikon('gantungan') ?>
      <span class="logo__kata">Relova</span>
      <span class="label-mode label-mode--admin">Admin</span>
    </a>
    <nav class="bilah-admin__menu" aria-label="Menu Admin">
      <ul>
        <?php foreach (Navigasi::menuAdmin() as $item): ?>
          <li><a href="<?= e(url($item['url'])) ?>"<?= $menuAktif === $item['kunci'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php if ($akun !== null):
      $kata = preg_split('/\s+/', trim($akun['nama'])) ?: [''];
      $inisial = mb_strtoupper(mb_substr($kata[0], 0, 1) . (isset($kata[1]) ? mb_substr($kata[1], 0, 1) : ''));
    ?>
      <details class="menu-profil">
        <summary class="bilah-admin__akun" aria-label="Menu profil">
          <span class="avatar-admin" aria-hidden="true"><?= e($inisial) ?></span>
          <span class="bilah-admin__nama"><?= e($akun['nama']) ?></span>
        </summary>
        <div class="menu-profil__isi">
          <div class="menu-profil__nama"><strong><?= e($akun['nama']) ?></strong><br><span class="redup kecil"><?= e($akun['email']) ?></span></div>
          <a href="<?= e(url('/profil')) ?>"><?= View::ikon('profil') ?> Profil</a>
          <form data-api action="<?= e(url('/api/akun/keluar')) ?>" method="post">
            <button type="submit"><?= View::ikon('keluar') ?> Keluar</button>
          </form>
        </div>
      </details>
    <?php endif; ?>
  </div>
</header>

<main id="konten" class="admin-utama" tabindex="-1">
  <div class="wadah">
    <?= $konten ?>
  </div>
</main>

<?php require __DIR__ . '/bawah_view.php'; ?>
</body>
</html>
