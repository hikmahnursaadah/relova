<?php
/**
 * Detail pesanan untuk Buyer, Seller, dan Admin (FR-PSN-06 s.d. FR-PSN-17, SKS 6.6, 6.7).
 * Variabel: $p (dari PesananModel::detailUntuk), $akun, $laporan (laporan yang terkait dan boleh dilihat)
 */
$peran = $p['peran_saya'];
$adalahAdmin = $peran === 'admin';
$status = $p['status'];
$aktif = in_array($status, daftar('status_pesanan_aktif'), true);
$pengajuan = $p['pengajuan'];
$idSaya = (int) $akun['id'];
$sayaDiminta = $pengajuan !== null && (int) $pengajuan['diminta_id'] === $idSaya;
$sayaPengaju = $pengajuan !== null && (int) $pengajuan['pengaju_id'] === $idSaya;
$api = static fn (string $aksi): string => url('/api/pesanan/' . $p['id'] . '/' . $aksi);
$b = config('batas.keterangan_alasan');
$sekarang = time();
$bolehVerifikasi = $p['boleh_verifikasi_pada'] !== null && $sekarang >= $p['boleh_verifikasi_pada'];
$tautanLaporan = static fn (int $id): string => url(($adalahAdmin ? '/admin/laporan/' : '/laporan/') . $id);

$teksPelaku = static function (array $r) use ($tautanLaporan): string {
    return match ($r['pelaku_peran']) {
        'buyer'  => 'Oleh Buyer',
        'seller' => 'Oleh Seller',
        'sistem' => 'Otomatis oleh sistem' . ($r['laporan_id'] ? ', dari laporan <a href="' . e($tautanLaporan((int) $r['laporan_id'])) . '">#' . (int) $r['laporan_id'] . '</a>' : ''),
        'admin'  => 'Diputuskan Admin melalui laporan <a href="' . e($tautanLaporan((int) $r['laporan_id'])) . '">#' . (int) $r['laporan_id'] . '</a>',
    };
};

$labelUkuran = ProdukModel::teksLabel($p);
$peta = PesananModel::peta($p);
$ikonTahap = ['menunggu_konfirmasi' => 'tas', 'diterima' => 'centang', 'diproses' => 'label', 'dikirim' => 'truk', 'selesai' => 'rumah'];
$lawan = $peran === 'buyer'
    ? ['peran' => 'Penjual', 'nama' => $p['seller_nama'], 'telepon' => $p['seller_telepon']]
    : ['peran' => 'Pembeli', 'nama' => $p['buyer_nama'], 'telepon' => $p['buyer_telepon']];
?>
<nav class="jejak" aria-label="Lokasi halaman">
  <?php if ($adalahAdmin): ?>
    <a href="<?= e(url('/admin/pesanan')) ?>"><?= View::ikon('kembali') ?> Semua pesanan</a>
  <?php elseif ($peran === 'seller'): ?>
    <a href="<?= e(url($aktif ? '/jual/pesanan' : '/jual/riwayat')) ?>"><?= View::ikon('kembali') ?> <?= $aktif ? 'Pesanan Masuk' : 'Riwayat Penjualan' ?></a>
  <?php else: ?>
    <a href="<?= e(url($aktif ? '/pesanan' : '/pesanan/riwayat')) ?>"><?= View::ikon('kembali') ?> <?= $aktif ? 'Pesanan Saya' : 'Riwayat Pesanan' ?></a>
  <?php endif; ?>
</nav>

<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Pesanan #<?= (int) $p['id'] ?> · dibuat <?= e(tanggal($p['dibuat_at'])) ?></p>
    <h1><?= e($p['produk_nama']) ?></h1>
    <p><?= View::status('status_pesanan', $status) ?>
      <?php if ($p['perlu_tanggapan']): ?><span class="penanda"><?= View::ikon('jam') ?> Perlu tanggapan Anda</span><?php endif; ?></p>
  </div>
</div>

<section class="peta-pesanan" id="peta" aria-labelledby="judul-peta">
  <div class="peta-pesanan__kepala">
    <h2 id="judul-peta">Peta pesanan</h2>
    <p>No. Pesanan #<?= (int) $p['id'] ?></p>
  </div>
  <ol class="peta">
    <?php foreach ($peta['tahap'] as $t):
        $ikon = match ($t['keadaan']) {
            'selesai' => 'centang',
            'gagal' => 'tutup',
            default => $ikonTahap[$t['status']] ?? 'info',
        };
    ?>
      <li class="peta__tahap is-<?= e($t['keadaan']) ?>" <?= $t['keadaan'] === 'sekarang' ? 'aria-current="step"' : '' ?>>
        <span class="peta__ikon"><?= View::ikon($ikon) ?></span>
        <div class="peta__teks">
          <strong class="peta__judul"><?= e($t['judul']) ?></strong>
          <span class="peta__waktu"><?= $t['waktu'] ? e(tanggal($t['waktu'])) : 'Belum' ?></span>
          <p class="peta__ket"><?= e($t['ket']) ?></p>
          <?php if ($t['keadaan'] === 'sekarang'): ?>
            <span class="peta__sekarang"><?= e($peta['catatan'] ?? 'Status saat ini') ?></span>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
  <dl class="peta__info">
    <div><dt><?= View::ikon('kalender') ?>Dipesan</dt><dd><?= e(tanggal($p['dibuat_at'])) ?></dd></div>
    <div><dt><?= View::ikon('truk') ?>Metode penyerahan</dt><dd><?= e(label('metode_penyerahan', $p['metode_penyerahan'])) ?></dd></div>
    <?php if ($status === 'dikirim' && $p['boleh_verifikasi_pada'] !== null): ?>
      <div><dt><?= View::ikon('jam') ?>Batas konfirmasi pembeli</dt><dd><?= e(tanggal(date('Y-m-d H:i:s', $p['boleh_verifikasi_pada']))) ?></dd></div>
    <?php endif; ?>
  </dl>
</section>

<div class="tata-detail">
  <div>
    <?php /* ---------- Tindakan ---------- */ ?>
    <?php if (!$adalahAdmin && $aktif): ?>
      <section class="panel" id="tindakan" aria-labelledby="judul-tindakan">
        <h2 id="judul-tindakan">Langkah berikutnya</h2>

        <?php if ($status === 'menunggu_persetujuan_pembatalan' && $pengajuan !== null): ?>
          <div class="pesan pesan--perhatian">
            <?= View::ikon('peringatan') ?>
            <div>
              <p class="tanpa-jarak"><strong><?= $sayaPengaju ? 'Anda' : e($peran === 'buyer' ? 'Penjual' : 'Pembeli') ?></strong> mengajukan pembatalan pada <?= e(tanggal($pengajuan['dibuat_at'])) ?>.</p>
              <p class="tanpa-jarak">Alasan: <?= e(label('alasan_pembatalan', $pengajuan['alasan'])) ?><?= $pengajuan['keterangan'] ? ' — ' . e($pengajuan['keterangan']) : '' ?></p>
              <p class="tanpa-jarak redup kecil">Status sebelum pengajuan: <?= e(label('status_pesanan', $pengajuan['status_sebelum'])) ?>.</p>
            </div>
          </div>
          <div class="deret-tombol">
            <?php if ($sayaDiminta): ?>
              <form data-api action="<?= e($api('setujui-pembatalan')) ?>" method="post"
                    data-konfirmasi data-konfirmasi-bahaya="ya" data-konfirmasi-judul="Setujui pembatalan?"
                    data-konfirmasi-teks="Pesanan akan dibatalkan dan tidak bisa dilanjutkan lagi. Produk kembali tersedia di katalog."
                    data-konfirmasi-tombol="Ya, batalkan pesanan">
                <button class="tombol tombol--bahaya" type="submit">Setujui pembatalan</button>
              </form>
              <form data-api action="<?= e($api('tolak-pembatalan')) ?>" method="post"
                    data-konfirmasi data-konfirmasi-judul="Tolak pengajuan pembatalan?"
                    data-konfirmasi-teks="Pesanan kembali ke status <?= e(label('status_pesanan', $pengajuan['status_sebelum'])) ?> dan dilanjutkan."
                    data-konfirmasi-tombol="Ya, lanjutkan pesanan">
                <button class="tombol tombol--garis" type="submit">Tolak, lanjutkan pesanan</button>
              </form>
            <?php elseif ($sayaPengaju): ?>
              <p class="redup">Menunggu jawaban pihak lain. Pesanan tidak dibatalkan sebelum mereka setuju.</p>
              <form data-api action="<?= e($api('tarik-pembatalan')) ?>" method="post"
                    data-konfirmasi data-konfirmasi-judul="Tarik pengajuan pembatalan?"
                    data-konfirmasi-teks="Pesanan kembali ke status <?= e(label('status_pesanan', $pengajuan['status_sebelum'])) ?>."
                    data-konfirmasi-tombol="Ya, tarik pengajuan">
                <button class="tombol tombol--garis" type="submit">Tarik pengajuan</button>
              </form>
            <?php endif; ?>
          </div>

        <?php elseif ($peran === 'seller'): ?>
          <?php if ($status === 'menunggu_konfirmasi'): ?>
            <p>Pembeli menunggu jawaban Anda. Setelah Anda menerima, nomor telepon kalian saling terlihat dan produk tidak lagi tampil di katalog.</p>
            <div class="deret-tombol">
              <form data-api action="<?= e($api('terima')) ?>" method="post"
                    data-konfirmasi data-konfirmasi-judul="Terima pesanan ini?"
                    data-konfirmasi-teks="Nomor telepon Anda akan terlihat oleh pembeli. Hubungi pembeli untuk menyepakati pembayaran dan penyerahan."
                    data-konfirmasi-tombol="Ya, terima pesanan">
                <button class="tombol" type="submit"><?= View::ikon('centang') ?> Terima pesanan</button>
              </form>
              <form data-api action="<?= e($api('tolak')) ?>" method="post"
                    data-konfirmasi data-konfirmasi-bahaya="ya" data-konfirmasi-judul="Tolak pesanan ini?"
                    data-konfirmasi-teks="Pesanan berakhir dan tidak bisa dibuka lagi. Produk kembali tersedia untuk pembeli lain."
                    data-konfirmasi-tombol="Ya, tolak pesanan">
                <button class="tombol tombol--garis" type="submit">Tolak</button>
              </form>
            </div>
          <?php elseif ($status === 'diterima'): ?>
            <p>Hubungi pembeli lewat telepon. Setelah pembayaran dan cara penyerahan disepakati, tandai pesanan sebagai Diproses.</p>
            <form data-api action="<?= e($api('proses')) ?>" method="post"
                  data-konfirmasi data-konfirmasi-judul="Tandai sebagai Diproses?"
                  data-konfirmasi-teks="Lakukan ini setelah Anda dan pembeli sepakat soal pembayaran dan penyerahan."
                  data-konfirmasi-tombol="Ya, tandai Diproses">
              <button class="tombol" type="submit">Tandai Diproses</button>
            </form>
          <?php elseif ($status === 'diproses'): ?>
            <p>Setelah barang dikirim atau siap diserahkan, tandai di sini. Pembeli lalu diminta mengonfirmasi penerimaan.</p>
            <form data-api action="<?= e($api('kirim')) ?>" method="post"
                  data-konfirmasi data-konfirmasi-judul="Tandai Dikirim / Siap Diserahkan?"
                  data-konfirmasi-teks="Waktu tunggu konfirmasi pembeli mulai dihitung sejak saat ini."
                  data-konfirmasi-tombol="Ya, tandai">
              <button class="tombol" type="submit">Tandai Dikirim / Siap Diserahkan</button>
            </form>
          <?php elseif ($status === 'dikirim'): ?>
            <p>Menunggu pembeli mengonfirmasi bahwa barang sudah diterima.</p>
            <?php if ($bolehVerifikasi): ?>
              <p>Pembeli belum mengonfirmasi dalam batas waktu. Anda bisa meminta Admin memverifikasi penerimaan.</p>
              <a class="tombol tombol--garis" href="<?= e(url('/laporan/baru?pesanan=' . $p['id'] . '&kategori=penerimaan_belum_dikonfirmasi')) ?>">Ajukan verifikasi penerimaan</a>
            <?php elseif ($p['boleh_verifikasi_pada'] !== null): ?>
              <p class="bantuan">Jika belum ada konfirmasi, Anda bisa meminta verifikasi Admin mulai <?= e(tanggal(date('Y-m-d H:i:s', $p['boleh_verifikasi_pada']))) ?>.</p>
            <?php endif; ?>
          <?php elseif ($status === 'menunggu_verifikasi_admin'): ?>
            <p>Admin sedang memeriksa laporan verifikasi penerimaan. Pembeli masih bisa mengonfirmasi penerimaan selama pemeriksaan.</p>
          <?php endif; ?>

        <?php else: /* buyer */ ?>
          <?php if ($status === 'menunggu_konfirmasi'): ?>
            <p>Menunggu penjual menerima pesanan. Selama belum diterima, Anda bisa membatalkannya.</p>
            <form data-api action="<?= e($api('batal')) ?>" method="post"
                  data-konfirmasi data-konfirmasi-bahaya="ya" data-konfirmasi-judul="Batalkan pesanan?"
                  data-konfirmasi-teks="Pesanan berakhir dan produk kembali tersedia untuk pembeli lain."
                  data-konfirmasi-tombol="Ya, batalkan">
              <button class="tombol tombol--garis" type="submit">Batalkan pesanan</button>
            </form>
          <?php elseif ($status === 'diterima' || $status === 'diproses'): ?>
            <p>Hubungi penjual lewat telepon untuk menyepakati pembayaran dan penyerahan. Status diperbarui oleh penjual.</p>
          <?php elseif ($status === 'dikirim' || $status === 'menunggu_verifikasi_admin'): ?>
            <p><?= $status === 'dikirim'
                ? 'Penjual menandai barang sudah dikirim atau siap diserahkan. Konfirmasi setelah barang benar-benar Anda terima.'
                : 'Penjual meminta Admin memverifikasi penerimaan. Jika barang sudah Anda terima, konfirmasi sekarang.' ?></p>
            <form data-api action="<?= e($api('konfirmasi-terima')) ?>" method="post"
                  data-konfirmasi data-konfirmasi-judul="Barang sudah Anda terima?"
                  data-konfirmasi-teks="Pesanan menjadi Selesai dan tidak bisa diubah lagi. Jika ada masalah dengan barang, buat laporan sebelum mengonfirmasi."
                  data-konfirmasi-tombol="Ya, sudah saya terima">
              <button class="tombol" type="submit"><?= View::ikon('centang') ?> Konfirmasi barang diterima</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($status === 'diterima' || $status === 'diproses'): ?>
          <details class="lipat">
            <summary>Ajukan pembatalan</summary>
            <p class="bantuan">Pembatalan setelah pesanan diterima perlu persetujuan pihak lain.</p>
            <form class="form" data-api action="<?= e($api('ajukan-pembatalan')) ?>" method="post" novalidate
                  data-konfirmasi data-konfirmasi-judul="Kirim pengajuan pembatalan?"
                  data-konfirmasi-teks="Pesanan menunggu jawaban pihak lain. Anda bisa menarik pengajuan selama belum dijawab."
                  data-konfirmasi-tombol="Ya, ajukan">
              <div class="pesan" data-pesan-form hidden></div>
              <div class="kolom">
                <label for="alasan">Alasan</label>
                <select id="alasan" name="alasan" required data-pesan-wajib="Pilih alasan pembatalan.">
                  <option value="">Pilih alasan</option>
                  <?php foreach (daftar('alasan_pembatalan') as $nilai => $teks): ?>
                    <option value="<?= e($nilai) ?>"><?= e($teks) ?></option>
                  <?php endforeach; ?>
                </select>
                <p class="galat-kolom" data-galat-untuk="alasan"></p>
              </div>
              <div class="kolom">
                <label for="keterangan">Keterangan <span class="redup">(wajib untuk "Lainnya")</span></label>
                <textarea id="keterangan" name="keterangan" rows="3" minlength="<?= $b['min'] ?>" maxlength="<?= $b['maks'] ?>"></textarea>
                <p class="bantuan"><span data-hitung-untuk="keterangan"></span> karakter, minimal <?= $b['min'] ?> jika diisi.</p>
                <p class="galat-kolom" data-galat-untuk="keterangan"></p>
              </div>
              <div><button class="tombol tombol--garis" type="submit" data-memuat="Mengirim">Kirim pengajuan</button></div>
            </form>
          </details>
        <?php endif; ?>
      </section>
    <?php elseif (!$adalahAdmin): ?>
      <div class="pesan pesan--info">
        <?= View::ikon('info') ?>
        <p>Pesanan sudah berakhir dengan status <strong><?= e(label('status_pesanan', $status)) ?></strong>. Datanya tersimpan sebagai riwayat dan tidak bisa diubah.</p>
      </div>
    <?php endif; ?>

    <?php /* ---------- Data pesanan (snapshot) ---------- */ ?>
    <section class="panel" aria-labelledby="judul-snapshot">
      <h2 id="judul-snapshot">Data saat pesanan dibuat</h2>
      <p class="bantuan">Data ini dicatat saat pesanan dibuat dan tidak berubah walaupun produk atau profil diubah kemudian.</p>
      <?php if ($p['foto']): ?>
        <div data-galeri class="galeri-pesanan">
          <div class="galeri__utama">
            <img src="<?= e(url('/pesanan/foto/' . $p['foto'][0]['id'])) ?>" alt="Foto 1 dari <?= count($p['foto']) ?>: <?= e($p['produk_nama']) ?>">
          </div>
          <?php if (count($p['foto']) > 1): ?>
            <ul class="galeri__deret" aria-label="Pilih foto">
              <?php foreach ($p['foto'] as $i => $f): $u = url('/pesanan/foto/' . $f['id']); ?>
                <li><button type="button" aria-current="<?= $i === 0 ? 'true' : 'false' ?>" data-besar="<?= e($u) ?>"
                            data-alt="Foto <?= $i + 1 ?> dari <?= count($p['foto']) ?>: <?= e($p['produk_nama']) ?>"
                            aria-label="Tampilkan foto <?= $i + 1 ?>"><img src="<?= e($u) ?>" alt="" loading="lazy"></button></li>
              <?php endforeach; ?>
            </ul>
            <p class="galeri__hitung" aria-live="polite">Foto 1 dari <?= count($p['foto']) ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <dl class="fakta">
        <dt>Harga</dt><dd><strong><?= e(rupiah((int) $p['harga'])) ?></strong></dd>
        <dt>Kategori</dt><dd><?= e($p['kategori_nama'] . ' · ' . $p['jenis_nama'] . ' · ' . $p['tipe_nama']) ?></dd>
        <?php if ($labelUkuran !== ''): ?><dt>Ukuran label</dt><dd><?= e($labelUkuran) ?></dd><?php endif; ?>
        <dt>Kondisi</dt><dd><?= e(label('kondisi', $p['kondisi'])) ?></dd>
        <dt>Penyerahan</dt><dd><?= e(label('metode_penyerahan', $p['metode_penyerahan'])) ?></dd>
        <dt>Catatan pembeli</dt><dd><?= $p['catatan_buyer'] !== null ? e($p['catatan_buyer']) : '<span class="redup">Tidak ada</span>' ?></dd>
      </dl>
      <?php if ($p['ukuran']): ?>
        <table class="tabel-ukuran">
          <caption>Ukuran aktual barang</caption>
          <thead class="sr-only"><tr><th scope="col">Bagian</th><th scope="col">Ukuran</th></tr></thead>
          <tbody>
            <?php foreach ($p['ukuran'] as $u): ?>
              <tr><th scope="row"><?= e($u['nama_kolom']) ?></th><td><?= e(angkaUkuran($u['nilai'])) ?><small>cm</small></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>

  <div>
    <?php /* ---------- Kontak ---------- */ ?>
    <section class="panel" aria-labelledby="judul-kontak">
      <h2 id="judul-kontak">Kontak</h2>
      <?php if ($adalahAdmin): ?>
        <dl class="fakta">
          <dt>Pembeli</dt><dd><?= e($p['buyer_nama']) ?><?= $p['buyer_telepon'] ? '<br><a href="tel:' . e($p['buyer_telepon']) . '">' . e($p['buyer_telepon']) . '</a>' : '' ?></dd>
          <dt>Penjual</dt><dd><?= e($p['seller_nama']) ?><?= $p['seller_telepon'] ? '<br><a href="tel:' . e($p['seller_telepon']) . '">' . e($p['seller_telepon']) . '</a>' : '' ?></dd>
        </dl>
        <?php if (!$p['buyer_telepon']): ?><p class="bantuan">Nomor telepon hanya terlihat oleh Admin saat ada laporan aktif yang merujuk pesanan ini.</p><?php endif; ?>
      <?php else: ?>
        <p class="tanpa-jarak"><?= e($lawan['peran']) ?>: <strong><?= e($lawan['nama']) ?></strong></p>
        <?php if ($lawan['telepon']): ?>
          <p class="kontak"><?= View::ikon('telepon') ?> <a href="tel:<?= e($lawan['telepon']) ?>"><?= e($lawan['telepon']) ?></a></p>
          <p class="bantuan">Relova tidak punya chat. Gunakan nomor ini untuk menyepakati pembayaran dan penyerahan. Jangan membagikannya ke orang lain.</p>
        <?php elseif ($status === 'menunggu_konfirmasi'): ?>
          <p class="bantuan">Nomor telepon terlihat setelah penjual menerima pesanan.</p>
        <?php else: ?>
          <p class="bantuan">Nomor telepon tidak lagi ditampilkan karena pesanan sudah berakhir.</p>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <?php /* ---------- Pembayaran simulasi & pengiriman (fitur tambahan) ---------- */ ?>
    <?php if ($tambahan['checkout'] !== null):
        $c = $tambahan['checkout'];
        $bayar = $tambahan['pembayaran'];
        $kirim = $tambahan['pengiriman'];
    ?>
      <section class="panel" aria-labelledby="judul-pengiriman">
        <h2 id="judul-pengiriman">Pengiriman &amp; Pembayaran</h2>
        <p class="bantuan">Data penerima dan pembayaran untuk checkout <?= e($c['kode']) ?>.</p>
        <dl class="fakta">
          <dt>Penerima</dt><dd><?= e($c['nama_penerima']) ?><br><?= e($c['telepon_penerima']) ?></dd>
          <dt>Alamat</dt><dd><?= e($c['alamat']) ?><br><?= e($c['kota'] . ' ' . $c['kode_pos']) ?></dd>
          <dt>Metode bayar</dt><dd><?= e(label('metode_pembayaran', $c['metode_pembayaran'])) ?></dd>
          <?php if ($c['catatan']): ?><dt>Catatan</dt><dd><?= e($c['catatan']) ?></dd><?php endif; ?>
        </dl>

        <?php if ($bayar !== null): ?>
          <p class="tanpa-jarak"><strong>Status pembayaran:</strong> <?= View::status('status_pembayaran', $bayar['status']) ?></p>
          <p class="bantuan"><?= View::ikon('info') ?> Pembayaran ini <strong>SIMULASI</strong>. Relova tidak memproses uang sungguhan; pembayaran tetap disepakati langsung dengan penjual.</p>
          <?php if ($bayar['metode'] === 'cod'): ?>
            <p class="bantuan">COD: bayar langsung saat barang diterima.</p>
          <?php elseif ($bayar['status'] === 'menunggu' && $peran === 'buyer' && $aktif): ?>
            <form data-api action="<?= e($api('bayar-simulasi')) ?>" method="post"
                  data-konfirmasi data-konfirmasi-judul="Tandai pembayaran simulasi?"
                  data-konfirmasi-teks="Tanda ini hanya catatan di aplikasi. Tidak ada uang yang dipindahkan dan status pesanan tidak berubah."
                  data-konfirmasi-tombol="Ya, tandai sudah dibayar">
              <button class="tombol tombol--garis tombol--kecil" type="submit">Tandai sudah dibayar (simulasi)</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($c['metode_penyerahan'] === 'pengiriman'): ?>
          <?php if ($kirim !== null && ($kirim['kurir'] !== null || $kirim['nomor_resi'] !== null)): ?>
            <dl class="fakta">
              <?php if ($kirim['kurir']): ?><dt>Kurir</dt><dd><?= e($kirim['kurir']) ?></dd><?php endif; ?>
              <?php if ($kirim['nomor_resi']): ?><dt>Nomor resi</dt><dd><?= e($kirim['nomor_resi']) ?></dd><?php endif; ?>
              <dt>Status kirim</dt><dd><?= e(label('status_pengiriman', $kirim['status'])) ?></dd>
            </dl>
          <?php endif; ?>
          <?php if ($peran === 'seller' && in_array($status, ['diterima', 'diproses', 'dikirim'], true)): ?>
            <details class="lipat">
              <summary>Isi data pengiriman</summary>
              <form class="form" data-api action="<?= e($api('pengiriman')) ?>" method="post" novalidate>
                <div class="pesan" data-pesan-form hidden></div>
                <div class="kolom">
                  <label for="kurir">Kurir</label>
                  <input id="kurir" name="kurir" type="text" required maxlength="<?= (int) config('batas.kurir.maks') ?>" value="<?= e($kirim['kurir'] ?? '') ?>" data-pesan-wajib="Isi nama kurir.">
                  <p class="galat-kolom" data-galat-untuk="kurir"></p>
                </div>
                <div class="kolom">
                  <label for="nomor_resi">Nomor resi <span class="redup">(opsional)</span></label>
                  <input id="nomor_resi" name="nomor_resi" type="text" maxlength="<?= (int) config('batas.nomor_resi.maks') ?>" value="<?= e($kirim['nomor_resi'] ?? '') ?>">
                  <p class="galat-kolom" data-galat-untuk="nomor_resi"></p>
                </div>
                <div><button class="tombol tombol--garis" type="submit">Simpan data pengiriman</button></div>
              </form>
            </details>
          <?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php /* ---------- Ulasan (fitur tambahan) ---------- */ ?>
    <?php if ($tambahan['ulasan'] !== null): $u = $tambahan['ulasan']; ?>
      <section class="panel" aria-labelledby="judul-ulasan">
        <h2 id="judul-ulasan">Ulasan pembeli</h2>
        <p class="tanpa-jarak"><?= View::ikon('bintang') ?> <strong><?= (int) $u['rating'] ?>/5</strong> · <?= e(tanggal($u['dibuat_at'])) ?></p>
        <?php if ($u['komentar']): ?><p><?= e($u['komentar']) ?></p><?php endif; ?>
      </section>
    <?php elseif ($bisaUlas): ?>
      <section class="panel" aria-labelledby="judul-ulasan">
        <h2 id="judul-ulasan">Ulasan</h2>
        <p>Pesanan ini sudah Selesai. Bagikan pengalaman Anda untuk membantu pembeli lain.</p>
        <a class="tombol" href="<?= e(url('/pesanan/' . $p['id'] . '/ulasan')) ?>"><?= View::ikon('bintang') ?> Beri ulasan</a>
      </section>
    <?php elseif ($peran === 'seller' && $status === 'selesai'): ?>
      <section class="panel" aria-labelledby="judul-ulasan">
        <h2 id="judul-ulasan">Ulasan</h2>
        <p class="redup kecil">Pembeli belum memberi ulasan untuk pesanan ini.</p>
      </section>
    <?php endif; ?>

    <?php /* ---------- Linimasa ---------- */ ?>
    <section class="panel" aria-labelledby="judul-linimasa">
      <h2 id="judul-linimasa">Riwayat status</h2>
      <ol class="linimasa">
        <?php foreach ($p['riwayat'] as $r): ?>
          <li>
            <strong><?= e(label('status_pesanan', $r['status_sesudah'])) ?></strong>
            <div class="linimasa__waktu"><?= e(tanggal($r['dibuat_at'])) ?> · <?= $teksPelaku($r) ?></div>
            <?php if ($r['alasan']): ?><p class="linimasa__alasan"><?= e($r['alasan']) ?></p><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <?php /* ---------- Laporan ---------- */ ?>
    <section class="panel" aria-labelledby="judul-laporan">
      <h2 id="judul-laporan">Laporan</h2>
      <?php if ($laporan): ?>
        <ul class="daftar-ringkas">
          <?php foreach ($laporan as $l): ?>
            <li><a href="<?= e($tautanLaporan((int) $l['id'])) ?>">#<?= (int) $l['id'] ?> <?= e(label('kategori_laporan', $l['kategori'])) ?></a>
              <?= View::status('status_laporan', $l['status']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="redup kecil">Belum ada laporan untuk pesanan ini.</p>
      <?php endif; ?>
      <?php if ($adalahAdmin): ?>
        <a class="tombol tombol--garis tombol--kecil" href="<?= e(url('/admin/laporan/baru?pesanan=' . $p['id'])) ?>">Buat laporan Admin</a>
      <?php else: ?>
        <a class="tombol tombol--garis tombol--kecil" href="<?= e(url('/laporan/baru?pesanan=' . $p['id'])) ?>"><?= View::ikon('bendera') ?> Laporkan masalah</a>
      <?php endif; ?>
    </section>
  </div>
</div>
