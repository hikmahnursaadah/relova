<?php
/**
 * Profil Saya (FR-AKN-06 s.d. FR-AKN-10): identitas, informasi akun, laporan, dan pengaturan akun.
 * Pengguna melihat panel samping akun (layar lebar). Laporan diringkas di sini.
 * Variabel: $akun, $pesananAktif, $perluTelepon, $kembali, $laporan ['saya' => [...], 'melibatkan' => [...]], $menuAktif
 */
$b = config('batas');
$adalahPengguna = $akun['peran'] === 'pengguna';
$modeSekarang = Auth::mode();
$fotoSekarang = !empty($akun['foto_profil']) ? url(config('url.upload_profil') . '/' . $akun['foto_profil']) : null;
$inisial = '';
foreach (array_slice(preg_split('/\s+/', trim($akun['nama'])) ?: [], 0, 2) as $kata) {
    $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
}

// Laporan terbaru dari kedua tab, paling baru diperbarui di atas.
$laporanTerbaru = array_merge(
    array_map(static fn ($l) => $l + ['tab' => 'saya'], $laporan['saya']),
    array_map(static fn ($l) => $l + ['tab' => 'melibatkan'], $laporan['melibatkan'])
);
usort($laporanTerbaru, static fn ($a, $b) => strcmp($b['diubah_at'], $a['diubah_at']));
$JUMLAH_LAPORAN_DITAMPILKAN = 3;
$laporanTerbaru = array_slice($laporanTerbaru, 0, $JUMLAH_LAPORAN_DITAMPILKAN);
$perluLaporan = count(array_filter(array_merge($laporan['saya'], $laporan['melibatkan']), static fn ($l) => (bool) $l['perlu_tanggapan']));
?>
<div>
  <section class="daftar-pesanan" aria-labelledby="judul-profil">
    <header class="kepala-pesanan">
      <svg class="kepala-pesanan__kilau" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M8 22h9M12 12l6 6M22 6v9"/></svg>
      <div>
        <h1 id="judul-profil">Profil Saya</h1>
        <p>Kelola informasi akun kamu di sini, ya!</p>
      </div>
    </header>

    <?php if ($perluTelepon): ?>
      <div class="pesan pesan--perhatian" role="alert">
        <?= View::ikon('telepon') ?>
        <p>Lengkapi nomor telepon dan persetujuannya dulu. Nomor ini dibutuhkan sebelum Anda memesan atau mengunggah produk.</p>
      </div>
    <?php endif; ?>

    <div class="grid-profil">
      <?php /* ---------- Identitas ---------- */ ?>
      <section class="kartu-profil kartu-profil--identitas" aria-label="Identitas">
        <div class="avatar avatar--besar" data-avatar>
          <?php if ($fotoSekarang): ?>
            <img src="<?= e($fotoSekarang) ?>" alt="Foto profil Anda" width="148" height="148" data-avatar-gambar>
          <?php else: ?>
            <span class="avatar__inisial" aria-hidden="true" data-avatar-inisial><?= e($inisial) ?></span>
            <img src="" alt="Pratinjau foto profil" width="148" height="148" data-avatar-gambar hidden>
          <?php endif; ?>
          <label for="foto_profil" class="avatar__kamera" title="<?= $fotoSekarang ? 'Ganti foto' : 'Tambah foto' ?>">
            <?= View::ikon('foto') ?><span class="sr-only"><?= $fotoSekarang ? 'Ganti foto profil' : 'Tambah foto profil' ?></span>
          </label>
        </div>
        <p class="kartu-profil__nama"><?= e($akun['nama']) ?></p>
        <p class="kartu-profil__email"><?= e($akun['email']) ?></p>
        <p class="chip-anggota">
          <?= View::ikon('gantungan') ?>
          <?= $adalahPengguna ? ($modeSekarang === Auth::MODE_JUAL ? 'Penjual · Mode Jual' : 'Member Relova · Mode Beli') : 'Admin Relova' ?>
        </p>
      </section>

      <?php /* ---------- Informasi akun ---------- */ ?>
      <section class="kartu-profil kartu-profil--info" aria-labelledby="judul-info">
        <header class="kartu-profil__kepala">
          <?= View::ikon('profil') ?>
          <h2 id="judul-info">Informasi Akun</h2>
          <a class="tombol tombol--garis tombol--kecil" href="#ubah-profil" data-buka-lipat="ubah-profil"><?= View::ikon('label') ?> Ubah profil</a>
        </header>
        <dl class="baris-info">
          <div><dt><?= View::ikon('profil') ?> Nama lengkap</dt><dd><?= e($akun['nama']) ?></dd></div>
          <div><dt><?= View::ikon('info') ?> Email</dt><dd><?= e($akun['email']) ?> <span class="lencana-kunci"><?= View::ikon('kunci') ?> Terkunci</span></dd></div>
          <?php if ($adalahPengguna): ?>
            <div><dt><?= View::ikon('telepon') ?> Nomor telepon</dt>
              <dd><?= !empty($akun['telepon']) ? e($akun['telepon']) : '<span class="redup">Belum diisi</span>' ?>
                <a class="tautan-panah" href="#telepon" data-buka-lipat="telepon">Ubah</a></dd></div>
          <?php endif; ?>
          <div><dt><?= View::ikon('kalender') ?> Tanggal bergabung</dt><dd><?= e(tanggal($akun['dibuat_at'], false)) ?></dd></div>
        </dl>

        <details class="lipat-profil" id="ubah-profil">
          <summary>Ubah nama dan foto</summary>
          <form class="form" data-api action="<?= e(url('/api/akun/profil')) ?>" method="post" enctype="multipart/form-data" novalidate>
            <div class="pesan" data-pesan-form hidden></div>
            <div class="kolom">
              <label for="nama">Nama</label>
              <input id="nama" name="nama" type="text" required value="<?= e($akun['nama']) ?>"
                     minlength="<?= $b['nama_akun']['min'] ?>" maxlength="<?= $b['nama_akun']['maks'] ?>" autocomplete="name">
              <p class="bantuan"><?= $b['nama_akun']['min'] ?>–<?= $b['nama_akun']['maks'] ?> karakter.</p>
              <p class="galat-kolom" data-galat-untuk="nama"></p>
            </div>
            <div class="kolom">
              <span class="label">Foto profil <span class="redup">(opsional)</span></span>
              <input id="foto_profil" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-foto-profil>
              <p class="tanpa-jarak"><label for="foto_profil" class="tautan-foto"><?= View::ikon('foto') ?> <span data-foto-teks><?= $fotoSekarang ? 'Pilih foto lain' : 'Pilih foto' ?></span></label></p>
              <p class="bantuan">JPG, PNG, atau WEBP, maksimal 2 MB.</p>
              <p class="galat-kolom" data-galat-untuk="foto_profil"></p>
            </div>
            <div><button class="tombol" type="submit" data-memuat="Menyimpan">Simpan profil</button></div>
          </form>
        </details>
      </section>

      <?php if ($adalahPengguna): ?>
      <?php /* ---------- Laporan ---------- */ ?>
      <section class="kartu-profil" id="laporan" aria-labelledby="judul-laporan-profil">
        <header class="kartu-profil__kepala">
          <?= View::ikon('bendera') ?>
          <h2 id="judul-laporan-profil">Laporan</h2>
          <a class="tombol tombol--garis tombol--kecil" href="<?= e(url('/laporan')) ?>">Kelola laporan</a>
        </header>
        <div class="ringkas-laporan">
          <a href="<?= e(url('/laporan')) ?>"><strong><?= count($laporan['saya']) ?></strong><span>Laporan saya</span></a>
          <a href="<?= e(url('/laporan?tab=melibatkan')) ?>"><strong><?= count($laporan['melibatkan']) ?></strong><span>Melibatkan saya</span></a>
          <?php if ($perluLaporan > 0): ?><span class="penanda"><?= View::ikon('jam') ?> <?= $perluLaporan ?> perlu tanggapan</span><?php endif; ?>
        </div>
        <?php if ($laporanTerbaru): ?>
          <ul class="daftar-baris-profil">
            <?php foreach ($laporanTerbaru as $l): ?>
              <li><a href="<?= e(url('/laporan/' . $l['id'])) ?>">
                <span class="daftar-baris-profil__teks">
                  <strong>#<?= (int) $l['id'] ?> · <?= e(label('kategori_laporan', $l['kategori'])) ?></strong>
                  <span class="redup kecil"><?= $l['tab'] === 'saya' ? 'Dibuat oleh Anda' : 'Melibatkan Anda' ?> · <?= e(tanggal($l['diubah_at'])) ?></span>
                </span>
                <?= View::status('status_laporan', $l['status']) ?>
                <?= View::ikon('panah') ?>
              </a></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="redup kecil">Belum ada laporan. Untuk melaporkan pesanan atau produk, buka halamannya lalu pilih "Laporkan".</p>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <?php /* ---------- Pengaturan akun ---------- */ ?>
      <section class="kartu-profil" aria-labelledby="judul-pengaturan">
        <header class="kartu-profil__kepala">
          <?= View::ikon('kunci') ?>
          <h2 id="judul-pengaturan">Pengaturan Akun</h2>
        </header>
        <div class="daftar-pengaturan">
          <?php if ($adalahPengguna): ?>
            <details class="lipat-profil" id="telepon" <?= $perluTelepon ? 'open' : '' ?>>
              <summary><?= View::ikon('telepon') ?> Nomor telepon</summary>
              <p class="redup kecil">Relova tidak punya chat. Pembeli dan penjual saling menghubungi lewat nomor ini setelah penjual menerima pesanan.</p>
              <?php if ($pesananAktif > 0 && !empty($akun['telepon'])): ?>
                <div class="pesan pesan--perhatian">
                  <?= View::ikon('peringatan') ?>
                  <p>Anda punya <?= (int) $pesananAktif ?> pesanan aktif. Jika nomor diganti, pesanan itu tetap menampilkan nomor lama, karena nomor dicatat saat pesanan dibuat.</p>
                </div>
              <?php endif; ?>
              <form class="form" data-api data-setelah="tetap" action="<?= e(url('/api/akun/telepon')) ?>" method="post" novalidate>
                <div class="pesan" data-pesan-form hidden></div>
                <input type="hidden" name="kembali" value="<?= e($kembali !== '/' ? $kembali : '') ?>">
                <div class="kolom">
                  <label for="telepon-isian">Nomor telepon aktif</label>
                  <input id="telepon-isian" name="telepon" type="tel" required autocomplete="tel" value="<?= e($akun['telepon'] ?? '') ?>"
                         placeholder="+6281234567890" maxlength="22">
                  <p class="bantuan">Diawali tanda + dan kode negara, misalnya +62 untuk Indonesia atau +65 untuk Singapura.</p>
                  <p class="galat-kolom" data-galat-untuk="telepon"></p>
                </div>
                <div class="kolom">
                  <label class="pilihan" for="setuju">
                    <input id="setuju" name="setuju" type="checkbox" value="1" required <?= !empty($akun['telepon_setuju_at']) ? 'checked' : '' ?>
                           data-pesan-wajib="Centang persetujuan berbagi nomor untuk menyimpan nomor ini.">
                    <span>Saya setuju nomor ini dipakai untuk komunikasi pesanan dan hanya terlihat oleh pihak dalam pesanan, setelah penjual menerima pesanan. Nomor tidak ditampilkan kepada publik. Saya bertanggung jawab memastikan nomor ini aktif.</span>
                  </label>
                  <p class="galat-kolom" data-galat-untuk="setuju"></p>
                </div>
                <div><button class="tombol" type="submit" data-memuat="Menyimpan">Simpan nomor</button></div>
              </form>
            </details>
          <?php endif; ?>

          <details class="lipat-profil" id="keamanan">
            <summary><?= View::ikon('kunci') ?> Ubah kata sandi</summary>
            <form class="form" data-api data-setelah="tetap" action="<?= e(url('/api/akun/password')) ?>" method="post" novalidate>
              <div class="pesan" data-pesan-form hidden></div>
              <div class="kolom">
                <label for="password_lama">Password saat ini</label>
                <input id="password_lama" name="password_lama" type="password" autocomplete="current-password" required>
                <p class="galat-kolom" data-galat-untuk="password_lama"></p>
              </div>
              <div class="kolom">
                <label for="password_baru">Password baru</label>
                <input id="password_baru" name="password_baru" type="password" autocomplete="new-password" required
                       minlength="<?= $b['password']['min'] ?>" maxlength="<?= $b['password']['maks'] ?>">
                <p class="bantuan"><?= $b['password']['min'] ?>–<?= $b['password']['maks'] ?> karakter.</p>
                <p class="galat-kolom" data-galat-untuk="password_baru"></p>
              </div>
              <div class="kolom">
                <label for="ulangi_password">Ulangi password baru</label>
                <input id="ulangi_password" name="ulangi_password" type="password" autocomplete="new-password" required>
                <p class="galat-kolom" data-galat-untuk="ulangi_password"></p>
              </div>
              <div><button class="tombol" type="submit" data-memuat="Menyimpan">Ganti password</button></div>
            </form>
          </details>

          <?php if ($adalahPengguna):
              $keJual = $modeSekarang === Auth::MODE_BELI; ?>
            <form class="baris-pengaturan" data-api action="<?= e(url('/api/akun/mode')) ?>" method="post">
              <input type="hidden" name="mode" value="<?= $keJual ? Auth::MODE_JUAL : Auth::MODE_BELI ?>">
              <button type="submit"><?= View::ikon($keJual ? 'label' : 'tas') ?> Pindah ke <?= $keJual ? 'Mode Jual' : 'Mode Beli' ?> <?= View::ikon('panah') ?></button>
            </form>
          <?php endif; ?>
          <form class="baris-pengaturan" data-api action="<?= e(url('/api/akun/keluar')) ?>" method="post"
                data-konfirmasi data-konfirmasi-judul="Keluar dari akun?" data-konfirmasi-teks="Anda perlu masuk lagi untuk memesan atau mengelola produk." data-konfirmasi-tombol="Ya, keluar">
            <button type="submit"><?= View::ikon('keluar') ?> Keluar akun <?= View::ikon('panah') ?></button>
          </form>
        </div>
      </section>
    </div>
  </section>
</div>
