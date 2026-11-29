/* Galeri foto detail produk dan detail pesanan (1–30 foto). */
(function () {
  'use strict';

  document.querySelectorAll('[data-galeri]').forEach((galeri) => {
    const utama = galeri.querySelector('.galeri__utama img');
    const tombol = Array.from(galeri.querySelectorAll('.galeri__deret button'));
    const hitung = galeri.querySelector('.galeri__hitung');
    if (!utama || tombol.length === 0) return;

    function pilih(i) {
      const t = tombol[i];
      utama.src = t.dataset.besar;
      utama.alt = t.dataset.alt;
      tombol.forEach((b, j) => b.setAttribute('aria-current', j === i ? 'true' : 'false'));
      if (hitung) hitung.textContent = `Foto ${i + 1} dari ${tombol.length}`;
    }

    tombol.forEach((t, i) => {
      t.addEventListener('click', () => pilih(i));
      t.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
          e.preventDefault();
          const j = (i + (e.key === 'ArrowRight' ? 1 : tombol.length - 1)) % tombol.length;
          tombol[j].focus();
          pilih(j);
        }
      });
    });
  });
})();
