<?php
/**
 * Layar konfirmasi, toast, dan skrip. Sama untuk semua layout.
 * $pakaiGerak (diisi layout utama) memuat GSAP, ScrollTrigger, Lenis, dan gerak.js.
 */
$pakaiGerak ??= false;
?>
<div class="layar-konfirmasi" id="layar-konfirmasi" role="dialog" aria-modal="true" aria-labelledby="k-judul" hidden>
  <div class="layar-konfirmasi__isi">
    <p class="redup kecil">Konfirmasi</p>
    <h2 id="k-judul" data-k-judul></h2>
    <p data-k-teks></p>
    <div class="deret-tombol">
      <button type="button" class="tombol" data-k-ya>Ya, lanjutkan</button>
      <button type="button" class="tombol tombol--garis" data-k-batal>Kembali</button>
    </div>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<?php if ($pakaiGerak): ?>
<?php foreach (config('pustaka_gerak') as $file => $cdn): ?>
<script src="<?= e(is_file(dirname(__DIR__, 2) . '/assets/vendor/' . $file) ? url('/assets/vendor/' . $file) : $cdn) ?>" defer></script>
<?php endforeach; ?>
<?php endif; ?>
<script src="<?= e(aset('/assets/js/app.js')) ?>" defer></script>
<?php foreach ($skrip as $namaSkrip): ?>
<script src="<?= e(aset('/assets/js/' . $namaSkrip . '.js')) ?>" defer></script>
<?php endforeach; ?>
<?php if ($pakaiGerak): ?>
<script src="<?= e(aset('/assets/js/gerak.js')) ?>" defer></script>
<?php endif; ?>
