<?php /** Halaman Masuk (kartu kaca di atas latar bukit). Variabel: $kembali */ ?>
<div class="auth">
  <div class="kartu-kaca auth__panel">
  <?= View::render('akun/sambut', ['mode' => 'masuk']) ?>
  <section class="auth__form" aria-labelledby="judul-masuk">
    <h1 id="judul-masuk">Masuk</h1>
    <p class="kartu-kaca__sub">Selamat datang kembali! Masuk ke akun Relova kamu. Admin juga masuk dari sini.</p>

    <form class="form form-kaca" data-api action="<?= e(url('/api/akun/masuk')) ?>" method="post" novalidate>
      <div class="pesan" data-pesan-form hidden></div>
      <input type="hidden" name="kembali" value="<?= e($kembali) ?>">

      <div class="kolom">
        <label for="email" class="sr-only">Email</label>
        <div class="isian-kaca">
          <input id="email" name="email" type="email" autocomplete="email" required maxlength="<?= (int) config('batas.email_maks') ?>" placeholder="Email" data-label="Email">
          <?= View::ikon('profil') ?>
        </div>
        <p class="galat-kolom" data-galat-untuk="email"></p>
      </div>

      <div class="kolom">
        <label for="password" class="sr-only">Password</label>
        <div class="isian-kaca">
          <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Password" data-label="Password">
          <button type="button" class="isian-kaca__lihat" data-lihat-sandi="password" aria-pressed="false" aria-label="Tampilkan password">
            <span data-ikon-sandi="tutup"><?= View::ikon('mata-tutup') ?></span><span data-ikon-sandi="buka" hidden><?= View::ikon('mata') ?></span>
          </button>
        </div>
        <p class="galat-kolom" data-galat-untuk="password"></p>
      </div>

      <button class="tombol tombol-kaca" type="submit" data-memuat="Memeriksa">Masuk</button>
      <p class="kartu-kaca__tautan">Belum punya akun? <a href="<?= e(url('/daftar')) ?>">Daftar</a></p>
      <p class="kartu-kaca__catatan">Lupa password? Hubungi pengelola Relova untuk mengatur ulang password kamu.</p>
    </form>
  </section>
  </div>
</div>
