<?php
/** Aturan Platform (SKS 4, 6, 8, 15). Angka diambil dari konfigurasi agar sama dengan aturan sistem. */
$b = config('batas');
$w = config('waktu');
?>
<article class="aturan-platform" aria-labelledby="aturan-judul">
  <header class="aturan__hero">
    <h1 id="aturan-judul">Aturan Platform</h1>
    <p>Aturan ini berlaku untuk semua akun. Pelanggaran bisa dilaporkan dan dapat berujung pada penangguhan akun.</p>
  </header>

  <section class="aturan__bagian" aria-labelledby="aturan-barang">
    <h2 id="aturan-barang">Barang yang boleh dijual</h2>
    <ul class="aturan__daftar">
      <li>Hanya pakaian, sepatu, dan aksesori fashion bekas pakai, sesuai kategori yang tersedia di form Tambah Produk.</li>
      <li>Setiap produk adalah satu barang. Jika punya barang yang sama lebih dari satu, buat produk terpisah.</li>
      <li>Foto wajib foto asli barang yang dijual, <?= (int) $b['foto_produk']['min'] ?> sampai <?= (int) $b['foto_produk']['maks'] ?> foto, JPG/PNG/WEBP maksimal 2 MB per foto.</li>
      <li>Ukuran aktual diukur langsung dari barang, dalam cm. Kondisi dan cacat ditulis jujur di deskripsi.</li>
      <li>Harga antara <?= e(rupiah($b['harga']['min'])) ?> dan <?= e(rupiah($b['harga']['maks'])) ?>.</li>
      <li>Dilarang menjual barang palsu atau tiruan, dan barang di luar kategori Relova.</li>
    </ul>
  </section>

  <section class="aturan__bagian" aria-labelledby="aturan-pesanan">
    <h2 id="aturan-pesanan">Pesanan</h2>
    <ul class="aturan__daftar">
      <li>Selama pesanan menunggu jawaban penjual, produk ditahan dan tidak bisa dipesan orang lain.</li>
      <li>Pembeli bisa membatalkan sebelum penjual menerima pesanan. Setelah diterima, pembatalan perlu persetujuan kedua pihak.</li>
      <li>Nomor telepon kedua pihak terlihat setelah penjual menerima pesanan, dan tidak lagi ditampilkan setelah pesanan berakhir.</li>
      <li>Setelah barang dikirim atau siap diserahkan, pembeli mengonfirmasi penerimaan. Jika belum ada konfirmasi setelah <?= (int) ($w['verifikasi_pengiriman_jam'] / 24) ?> hari (pengiriman) atau <?= (int) ($w['verifikasi_serah_terima_jam'] / 24) ?> hari (serah terima langsung), penjual bisa meminta Admin memverifikasi.</li>
      <li>Data barang pada pesanan dicatat saat pesanan dibuat dan tidak berubah.</li>
    </ul>
  </section>

  <section class="aturan__bagian" aria-labelledby="aturan-pembayaran">
    <h2 id="aturan-pembayaran">Pembayaran dan penyerahan</h2>
    <p><strong>Relova tidak memproses pembayaran.</strong> Sepakati cara bayar, ongkos kirim, dan cara penyerahan langsung dengan pihak lain. Jangan membagikan kode OTP, PIN, atau kata sandi kepada siapa pun.</p>
  </section>

  <section class="aturan__bagian" aria-labelledby="aturan-laporan">
    <h2 id="aturan-laporan">Laporan</h2>
    <ul class="aturan__daftar">
      <li>Laporan dibuat dari halaman pesanan, produk, atau menu Laporan. Laporan dan lampirannya tidak bisa diubah atau dihapus setelah dikirim.</li>
      <li>Admin berusaha memeriksa setiap laporan paling lambat <?= (int) $w['batas_laporan_jam'] ?> jam setelah masuk.</li>
      <li>Untuk laporan produk, nama pelapor tidak ditampilkan kepada penjual.</li>
      <li>Setiap tindakan Admin terhadap akun, produk, atau pesanan selalu berdasar laporan dan disertai alasan.</li>
    </ul>
  </section>

  <section class="aturan__bagian" aria-labelledby="aturan-penangguhan">
    <h2 id="aturan-penangguhan">Penangguhan akun</h2>
    <div>
      <p>Akun dapat ditangguhkan karena:</p>
      <ul class="aturan__daftar aturan__daftar--alasan">
        <?php foreach (daftar('alasan_penangguhan') as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
      </ul>
      <p class="aturan__penutup">Akun yang ditangguhkan tidak bisa masuk dan produknya disembunyikan. Akun bisa dipulihkan setelah pemeriksaan Admin.</p>
    </div>
  </section>
</article>
