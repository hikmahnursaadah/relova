<?php
/** Halaman Daftar (FR-AKN-01), kartu kaca seperti halaman Masuk. */
$b = config('batas');
?>
<div class="auth">
  <div class="kartu-kaca auth__panel">
  <?= View::render('akun/sambut', ['mode' => 'daftar']) ?>
  <section class="auth__form" aria-labelledby="judul-daftar">
    <h1 id="judul-daftar">Daftar</h1>
    <p class="kartu-kaca__sub">Satu akun untuk membeli dan menjual. Nomor telepon baru diminta saat kamu akan memesan atau mengunggah produk.</p>

    <form class="form form-kaca" data-api action="<?= e(url('/api/akun/daftar')) ?>" method="post" novalidate>
      <div class="pesan" data-pesan-form hidden></div>

      <div class="kolom">
        <label for="nama" class="sr-only">Nama</label>
        <div class="isian-kaca">
          <input id="nama" name="nama" type="text" autocomplete="name" required placeholder="Nama" data-label="Nama"
                 minlength="<?= $b['nama_akun']['min'] ?>" maxlength="<?= $b['nama_akun']['maks'] ?>" aria-describedby="bantuan-nama">
          <?= View::ikon('profil') ?>
        </div>
        <p class="bantuan" id="bantuan-nama">Nama ini terlihat oleh pembeli atau penjual dalam pesanan.</p>
        <p class="galat-kolom" data-galat-untuk="nama"></p>
      </div>

      <div class="kolom">
        <label for="email" class="sr-only">Email</label>
        <div class="isian-kaca">
          <input id="email" name="email" type="email" autocomplete="email" required maxlength="<?= $b['email_maks'] ?>" placeholder="Email" data-label="Email">
          <?= View::ikon('info') ?>
        </div>
        <p class="galat-kolom" data-galat-untuk="email"></p>
      </div>

      <div class="kolom">
        <label for="password" class="sr-only">Password</label>
        <div class="isian-kaca">
          <input id="password" name="password" type="password" autocomplete="new-password" required placeholder="Password" data-label="Password"
                 minlength="<?= $b['password']['min'] ?>" maxlength="<?= $b['password']['maks'] ?>" aria-describedby="bantuan-password">
          <button type="button" class="isian-kaca__lihat" data-lihat-sandi="password" aria-pressed="false" aria-label="Tampilkan password">
            <span data-ikon-sandi="tutup"><?= View::ikon('mata-tutup') ?></span><span data-ikon-sandi="buka" hidden><?= View::ikon('mata') ?></span>
          </button>
        </div>
        <p class="bantuan" id="bantuan-password"><?= $b['password']['min'] ?>–<?= $b['password']['maks'] ?> karakter.</p>
        <p class="galat-kolom" data-galat-untuk="password"></p>
      </div>

      <div class="kolom">
        <label for="ulangi_password" class="sr-only">Ulangi password</label>
        <div class="isian-kaca">
          <input id="ulangi_password" name="ulangi_password" type="password" autocomplete="new-password" required placeholder="Ulangi password" data-label="Ulangi password">
          <button type="button" class="isian-kaca__lihat" data-lihat-sandi="ulangi_password" aria-pressed="false" aria-label="Tampilkan ulangi password">
            <span data-ikon-sandi="tutup"><?= View::ikon('mata-tutup') ?></span><span data-ikon-sandi="buka" hidden><?= View::ikon('mata') ?></span>
          </button>
        </div>
        <p class="galat-kolom" data-galat-untuk="ulangi_password"></p>
      </div>

      <button class="tombol tombol-kaca" type="submit" data-memuat="Membuat akun">Buat akun</button>
      <p class="kartu-kaca__tautan">Sudah punya akun? <a href="<?= e(url('/masuk')) ?>">Masuk</a></p>
    </form>
  </section>
  </div>
</div>
