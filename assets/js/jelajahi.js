/* Jelajahi: ganti cakupan langsung memuat ulang filter, supaya kolom ukuran aktual
   menyesuaikan Tipe yang dipilih. */
(function () {
  'use strict';
  const form = document.getElementById('form-jelajahi');
  if (!form) return;
  form.querySelectorAll('[data-kirim-otomatis]').forEach((el) => {
    el.addEventListener('change', () => {
      // Rentang ukuran lama tidak berlaku untuk Tipe lain.
      form.querySelectorAll('input[name^="ukuran["]').forEach((i) => { i.value = ''; });
      form.submit();
    });
  });
  if (window.location.hash === '#cari') document.getElementById('cari')?.focus();

  // Bar Saring: hanya satu panel terbuka; tertutup saat klik di luar atau tekan Escape.
  const pil = Array.from(form.querySelectorAll('.pil-saring'));
  pil.forEach((d) => d.addEventListener('toggle', () => {
    if (d.open) pil.forEach((lain) => { if (lain !== d) lain.open = false; });
  }));
  document.addEventListener('click', (e) => {
    pil.forEach((d) => { if (d.open && !d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const buka = pil.find((d) => d.open);
    if (buka) { buka.open = false; buka.querySelector('summary').focus(); }
  });
})();
