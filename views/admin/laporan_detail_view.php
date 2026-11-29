<?php
/**
 * Pemeriksaan laporan oleh Admin (FR-LAP-10 s.d. FR-LAP-13, SKS 8.5, 9.1).
 * Variabel: $l, $transisi (nomor => definisi), $terlapor, $produk,
 *           $pesananTerlapor (pesanan aktif terlapor yang ditangguhkan, untuk ditinjau di laporan ini — SKS 3.6)
 */
$b = config('batas');
$aktif = in_array($l['status'], LaporanModel::STATUS_AKTIF, true);
$bolehMinta = [];
if ($l['sumber'] === 'pengguna') { $bolehMinta['pelapor'] = 'Pelapor'; }
if ($l['terlapor_id'] !== null) { $bolehMinta['terlapor'] = $l['kategori'] === 'koreksi_pesanan' ? 'Pihak lain' : 'Terlapor'; }
if (count($bolehMinta) === 2) { $bolehMinta['keduanya'] = 'Kedua pihak'; }
$menungguVerifikasi = $l['kategori'] === 'penerimaan_belum_dikonfirmasi' && $l['pesanan_status'] === 'menunggu_verifikasi_admin';
$ditinjau = $l['status'] === 'sedang_ditinjau';
$opsiKeputusan = static function (array $daftar): string {
    $html = '<fieldset class="kolom"><legend>Keputusan</legend><div class="daftar-pilihan">';
    foreach ($daftar as $no => $def) {
        $html .= '<label class="pilihan"><input type="radio" name="transisi" value="' . (int) $no . '" required data-pesan-wajib="Pilih keputusan.">'
            . '<span><strong>' . e(label('status_pesanan', $def['ke'])) . '</strong><br><span class="bantuan">' . e(PesananModel::LABEL_ADMIN[$no]) . '</span></span></label>';
    }
    return $html . '</div><p class="galat-kolom" data-galat-untuk="transisi"></p></fieldset>';
};
?>
<nav class="jejak" aria-label="Lokasi halaman"><a href="<?= e(url('/admin/laporan')) ?>"><?= View::ikon('kembali') ?> Antrean laporan</a></nav>

<div class="kepala-halaman">
  <div>
    <p class="redup kecil tanpa-jarak">Laporan #<?= (int) $l['id'] ?> · <?= $l['sumber'] === 'admin' ? 'dibuat Admin' : 'dari Pengguna' ?> · <?= e(tanggal($l['dibuat_at'])) ?></p>
    <h1><?= e(label('kategori_laporan', $l['kategori'])) ?></h1>
    <p><?= View::status('status_laporan', $l['status']) ?>
      <?php if ($l['lewat_batas']): ?><span class="status status--gagal">Melewati Batas Waktu</span><?php endif; ?>
      <?php if ($l['hasil_kode']): ?><span class="status status--netral">Hasil: <?= e(label('hasil_laporan', $l['hasil_kode'])) ?></span><?php endif; ?></p>
  </div>
</div>

<?php if ($l['konflik_saya']): ?>
  <div class="pesan pesan--galat" role="alert"><?= View::ikon('peringatan') ?><p>Laporan ini melibatkan akun pribadi Anda. Anda bisa membacanya, tetapi semua tindakan harus dilakukan Admin lain.</p></div>
<?php endif; ?>

<div class="tata-detail">
  <div>
    <?php require config('path.views') . '/laporan/utas_view.php'; ?>

  </div>

  <div>
    <section class="panel" aria-labelledby="judul-ringkas">
      <h2 id="judul-ringkas">Ringkasan</h2>
      <dl class="fakta">
        <dt>Pelapor</dt><dd><?= $l['sumber'] === 'admin' ? 'Admin · ' . e($l['pelapor_nama']) : '<a href="' . e(url('/admin/pengguna/' . $l['pelapor_id'])) . '">' . e($l['pelapor_nama']) . '</a>' ?></dd>
        <dt>Terlapor</dt><dd><?= $l['terlapor_id'] ? '<a href="' . e(url('/admin/pengguna/' . $l['terlapor_id'])) . '">' . e($l['terlapor_nama']) . '</a>' : '<span class="redup">—</span>' ?></dd>
        <?php if ($l['pesanan_id']): ?><dt>Pesanan</dt><dd><a href="<?= e(url('/admin/pesanan/' . $l['pesanan_id'])) ?>">#<?= (int) $l['pesanan_id'] ?> · <?= e($l['pesanan_produk']) ?></a></dd><?php endif; ?>
        <?php if ($produk): ?><dt>Produk</dt><dd><a href="<?= e(url('/admin/produk/' . $produk['id'])) ?>"><?= e($produk['nama']) ?></a></dd><?php endif; ?>
        <dt>Mulai ditinjau</dt><dd><?= $l['ditinjau_at'] ? e(tanggal($l['ditinjau_at'])) : '<span class="redup">Belum</span>' ?></dd>
        <?php if ($l['menunggu_dari']): ?><dt>Menunggu jawaban</dt><dd><?= e(implode(', ', array_map('ucfirst', $l['menunggu_dari']))) ?></dd><?php endif; ?>
        <?php if ($l['konflik_kepentingan']): ?><dt>Penanda</dt><dd><span class="status status--perhatian">Melibatkan akun pribadi Admin</span></dd><?php endif; ?>
      </dl>
    </section>
    <?php if (!$l['konflik_saya']): ?>
      <?php if ($aktif && !$ditinjau && ($transisi || $terlapor || $produk)): ?>
        <section class="panel" aria-labelledby="judul-tindakan">
          <h2 id="judul-tindakan">Tindakan berdasarkan laporan ini</h2>
          <p class="bantuan">Tindakan terhadap pesanan, akun, dan produk tersedia setelah laporan berstatus Sedang Ditinjau. Gunakan tombol di bagian Pemeriksaan.</p>
        </section>
      <?php elseif ($ditinjau && ($transisi || $terlapor || $produk)): ?>
        <section class="panel" aria-labelledby="judul-tindakan">
          <h2 id="judul-tindakan">Tindakan berdasarkan laporan ini</h2>
          <p class="bantuan">Setiap tindakan memerlukan alasan, tercatat di Riwayat Aktivitas, dan merujuk laporan #<?= (int) $l['id'] ?>.</p>

          <?php if ($transisi): ?>
            <h3>Status pesanan #<?= (int) $l['pesanan_id'] ?> <?= View::status('status_pesanan', $l['pesanan_status']) ?></h3>
            <?= View::render('admin/tindakan', [
                'aksi' => url('/api/admin/pesanan/' . $l['pesanan_id'] . '/transisi'), 'teks' => $menungguVerifikasi ? 'Putuskan verifikasi' : 'Ubah status pesanan',
                'idForm' => 'transisi', 'judul' => 'Ubah status pesanan?',
                'penjelasan' => 'Status pesanan berubah sesuai keputusan yang dipilih. Status akhir tidak bisa diubah lagi.',
                'laporanId' => $l['id'], 'tambahan' => $opsiKeputusan($transisi), 'bahaya' => true,
            ]) ?>
          <?php endif; ?>

          <?php if ($terlapor): ?>
            <h3>Akun terlapor: <a href="<?= e(url('/admin/pengguna/' . $terlapor['id'])) ?>"><?= e($terlapor['nama']) ?></a> <?= View::status('status_akun', $terlapor['status']) ?></h3>
            <?php if ($terlapor['status'] === 'ditangguhkan'): ?>
              <?= View::render('admin/tindakan', [
                  'aksi' => url('/api/admin/pengguna/' . $terlapor['id'] . '/pulihkan'), 'teks' => 'Pulihkan akun', 'idForm' => 'pulihkan',
                  'judul' => 'Pulihkan akun ini?', 'penjelasan' => 'Akun bisa masuk lagi. Produknya tetap tersembunyi; periksa dan publikasikan kembali satu per satu.',
                  'laporanId' => $l['id'],
              ]) ?>
            <?php else: ?>
              <?php
                $opsi = '<div class="kolom"><label for="tangguh-kode">Alasan penangguhan</label><select id="tangguh-kode" name="alasan_kode" required data-pesan-wajib="Pilih alasan penangguhan."><option value="">Pilih alasan</option>';
                foreach (daftar('alasan_penangguhan') as $k => $t) { $opsi .= '<option value="' . e($k) . '">' . e($t) . '</option>'; }
                $opsi .= '</select><p class="galat-kolom" data-galat-untuk="alasan_kode"></p></div>';
              ?>
              <?= View::render('admin/tindakan', [
                  'aksi' => url('/api/admin/pengguna/' . $terlapor['id'] . '/tangguhkan'), 'teks' => 'Tangguhkan akun', 'idForm' => 'tangguh',
                  'judul' => 'Tangguhkan akun ini?', 'penjelasan' => 'Akun langsung keluar dan tidak bisa masuk. Produk Tersedia miliknya disembunyikan. Pesanan aktifnya lalu ditinjau di laporan ini.',
                  'laporanId' => $l['id'], 'bahaya' => true, 'tambahan' => $opsi, 'namaAlasan' => 'keterangan', 'labelAlasan' => 'Keterangan',
              ]) ?>
            <?php endif; ?>
            <?php if ($pesananTerlapor): ?>
              <div class="pesan pesan--perhatian"><?= View::ikon('peringatan') ?><p>Akun ini ditangguhkan dan punya <?= count($pesananTerlapor) ?> pesanan aktif. Tinjau satu per satu: biarkan berjalan, atau batalkan.</p></div>
              <?php foreach ($pesananTerlapor as $x):
                  if ((int) $x['id'] === (int) $l['pesanan_id']) { continue; }
                  $pilihan = array_filter(AdminModel::transisiTersedia(['kategori' => ''], $x['status']), static fn ($d) => $d['laporan'] === null);
              ?>
                <p class="tanpa-jarak"><a href="<?= e(url('/admin/pesanan/' . $x['id'])) ?>">Pesanan #<?= (int) $x['id'] ?> · <?= e($x['produk_nama']) ?></a> <?= View::status('status_pesanan', $x['status']) ?>
                  <span class="redup kecil"><?= (int) $x['buyer_id'] === (int) $terlapor['id'] ? 'sebagai Buyer' : 'sebagai Seller' ?></span></p>
                <?php if ($pilihan): ?>
                  <?= View::render('admin/tindakan', [
                      'aksi' => url('/api/admin/pesanan/' . $x['id'] . '/transisi'), 'teks' => 'Batalkan pesanan #' . $x['id'], 'idForm' => 'batal-' . $x['id'],
                      'judul' => 'Batalkan pesanan ini?', 'penjelasan' => 'Pesanan berakhir Dibatalkan dan tidak bisa dilanjutkan.',
                      'laporanId' => $l['id'], 'tambahan' => $opsiKeputusan($pilihan), 'bahaya' => true,
                  ]) ?>
                <?php else: ?>
                  <p class="bantuan">Status ini tidak bisa dibatalkan Admin dari laporan penangguhan.</p>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php endif; ?>
          <?php endif; ?>

          <?php if ($produk && $produk['siklus'] !== 'dihapus'): ?>
            <h3>Produk: <a href="<?= e(url('/admin/produk/' . $produk['id'])) ?>"><?= e($produk['nama']) ?></a> <?= View::status('siklus_produk', $produk['siklus']) ?></h3>
            <?php if (!in_array($produk['sumber_sembunyi'], AdminModel::SUMBER_ADMIN, true)): ?>
              <?= View::render('admin/tindakan', [
                  'aksi' => url('/api/admin/produk/' . $produk['id'] . '/sembunyikan'), 'teks' => 'Sembunyikan produk', 'idForm' => 'sembunyi',
                  'judul' => 'Sembunyikan produk ini?', 'penjelasan' => 'Produk tidak tampil di katalog dan Seller tidak bisa menampilkannya sendiri.',
                  'laporanId' => $l['id'],
              ]) ?>
            <?php else: ?>
              <?= View::render('admin/tindakan', [
                  'aksi' => url('/api/admin/produk/' . $produk['id'] . '/tampilkan'), 'teks' => 'Publikasikan kembali', 'idForm' => 'tampil',
                  'judul' => 'Tampilkan produk ini lagi?', 'penjelasan' => 'Produk kembali terlihat di katalog jika statusnya Tersedia.',
                  'laporanId' => $l['id'],
              ]) ?>
            <?php endif; ?>
            <?php if (in_array($produk['siklus'], ['tersedia', 'terjual'], true)): ?>
              <?= View::render('admin/tindakan', [
                  'aksi' => url('/api/admin/produk/' . $produk['id'] . '/hapus'), 'teks' => 'Hapus produk', 'idForm' => 'hapus',
                  'judul' => 'Hapus produk ini?', 'penjelasan' => 'Produk dihapus dari katalog secara permanen.',
                  'laporanId' => $l['id'], 'bahaya' => true,
              ]) ?>
            <?php endif; ?>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <section class="panel" aria-labelledby="judul-periksa">
        <h2 id="judul-periksa">Pemeriksaan</h2>
        <?php if (in_array($l['status'], ['menunggu_pemeriksaan', 'menunggu_informasi'], true)): ?>
          <form data-api action="<?= e(url('/api/admin/laporan/' . $l['id'] . '/tinjau')) ?>" method="post">
            <button class="tombol" type="submit"><?= $l['status'] === 'menunggu_pemeriksaan' ? 'Mulai tinjau' : 'Lanjutkan tanpa menunggu jawaban' ?></button>
          </form>
        <?php endif; ?>

        <?php if ($ditinjau && $bolehMinta): ?>
          <details class="lipat">
            <summary>Minta informasi tambahan</summary>
            <form class="form" data-api action="<?= e(url('/api/admin/laporan/' . $l['id'] . '/minta-info')) ?>" method="post" novalidate>
              <div class="pesan" data-pesan-form hidden></div>
              <fieldset class="kolom"><legend>Ditujukan kepada</legend>
                <div class="grup-pilihan">
                  <?php foreach ($bolehMinta as $k => $t): ?>
                    <label class="pilihan"><input type="radio" name="ditujukan_ke" value="<?= e($k) ?>" required data-pesan-wajib="Pilih pihak yang dimintai informasi."><span><?= e($t) ?></span></label>
                  <?php endforeach; ?>
                </div>
                <p class="galat-kolom" data-galat-untuk="ditujukan_ke"></p>
              </fieldset>
              <div class="kolom">
                <label for="minta-isi">Pertanyaan</label>
                <textarea id="minta-isi" name="isi" rows="3" required maxlength="<?= $b['tanggapan_laporan']['maks'] ?>"></textarea>
                <p class="galat-kolom" data-galat-untuk="isi"></p>
              </div>
              <div><button class="tombol tombol--garis" type="submit" data-memuat="Mengirim">Kirim permintaan</button></div>
            </form>
          </details>
        <?php endif; ?>

        <details class="lipat">
          <summary>Tambah catatan pemeriksaan</summary>
          <form class="form" data-api action="<?= e(url('/api/admin/laporan/' . $l['id'] . '/catatan')) ?>" method="post" novalidate>
            <div class="pesan" data-pesan-form hidden></div>
            <div class="kolom">
              <label for="catatan-isi">Catatan (hanya terlihat oleh Admin)</label>
              <textarea id="catatan-isi" name="isi" rows="3" required maxlength="<?= $b['tanggapan_laporan']['maks'] ?>"></textarea>
              <p class="galat-kolom" data-galat-untuk="isi"></p>
            </div>
            <div><button class="tombol tombol--garis" type="submit" data-memuat="Menyimpan">Simpan catatan</button></div>
          </form>
        </details>

        <?php if ($ditinjau && !$menungguVerifikasi): ?>
          <details class="lipat">
            <summary>Selesaikan laporan</summary>
            <form class="form" data-api action="<?= e(url('/api/admin/laporan/' . $l['id'] . '/selesai')) ?>" method="post" novalidate
                  data-konfirmasi data-konfirmasi-judul="Selesaikan laporan ini?" data-konfirmasi-teks="Pelapor dan terlapor melihat hasilnya. Laporan bisa dibuka kembali bila perlu." data-konfirmasi-tombol="Ya, selesaikan">
              <div class="pesan" data-pesan-form hidden></div>
              <fieldset class="kolom"><legend>Hasil</legend>
                <div class="grup-pilihan">
                  <label class="pilihan"><input type="radio" name="status" value="tuntas" required data-pesan-wajib="Pilih hasil."><span>Tuntas — sudah ditindaklanjuti</span></label>
                  <label class="pilihan"><input type="radio" name="status" value="ditutup" required><span>Ditutup — tidak perlu tindakan</span></label>
                </div>
                <p class="galat-kolom" data-galat-untuk="status"></p>
              </fieldset>
              <div class="kolom">
                <label for="hasil">Penjelasan untuk para pihak</label>
                <textarea id="hasil" name="hasil" rows="3" required minlength="<?= $b['keterangan_alasan']['min'] ?>" maxlength="<?= $b['tanggapan_laporan']['maks'] ?>"></textarea>
                <p class="galat-kolom" data-galat-untuk="hasil"></p>
              </div>
              <div><button class="tombol" type="submit" data-memuat="Menyimpan">Selesaikan</button></div>
            </form>
          </details>
        <?php elseif ($menungguVerifikasi): ?>
          <p class="bantuan">Laporan ini selesai otomatis saat Anda memilih keputusan verifikasi di atas, atau saat Buyer mengonfirmasi penerimaan.</p>
        <?php endif; ?>

        <?php if (!$aktif && $l['hasil_kode'] === null): ?>
          <?= View::render('admin/tindakan', [
              'aksi' => url('/api/admin/laporan/' . $l['id'] . '/buka-kembali'), 'teks' => 'Buka kembali laporan', 'idForm' => 'buka',
              'judul' => 'Buka kembali laporan ini?', 'penjelasan' => 'Status laporan kembali menjadi Sedang Ditinjau.',
              'laporanId' => $l['id'],
          ]) ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>
</div>
