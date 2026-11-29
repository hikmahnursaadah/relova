/* Laci samping untuk layar sempit (≤ 960px): filter Jelajahi dan menu akun di daftar pesanan.
   Pola markup:
     <button data-laci-tombol aria-controls="ID">…</button>
     <div class="tirai" data-laci-tirai="ID" hidden></div>
     <aside class="laci-panel" id="ID"> … <button data-laci-tutup>…</button> … </aside>
   Di layar lebar panel tampil biasa; di layar sempit panel tersembunyi dan tidak bisa dijangkau Tab. */
(function () {
  'use strict';
  const layarSempit = window.matchMedia('(max-width: 960px)');

  document.querySelectorAll('[data-laci-tombol]').forEach((tombol) => {
    const panel = document.getElementById(tombol.getAttribute('aria-controls'));
    const tirai = panel && document.querySelector(`[data-laci-tirai="${CSS.escape(panel.id)}"]`);
    if (!panel || !tirai) return;

    function atur(terbuka) {
      const sempit = layarSempit.matches;
      const buka = sempit && terbuka;
      panel.toggleAttribute('data-terbuka', buka);
      tombol.setAttribute('aria-expanded', String(buka));
      panel.inert = sempit && !buka;
      if (sempit) {
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', String(buka));
      } else {
        panel.removeAttribute('role');
        panel.removeAttribute('aria-modal');
      }
      document.body.classList.toggle('kunci-gulir', buka);
      const lenis = window.RelovaGerak && window.RelovaGerak.lenis;
      if (lenis) { buka ? lenis.stop() : lenis.start(); }
      if (buka) {
        tirai.hidden = false;
        requestAnimationFrame(() => tirai.setAttribute('data-tampil', ''));
        panel.querySelector('a[href], select, input, button:not([data-laci-tutup])')?.focus();
      } else {
        tirai.removeAttribute('data-tampil');
        tirai.hidden = true;
      }
    }
    const tutup = () => { atur(false); tombol.focus(); };

    tombol.addEventListener('click', () => atur(true));
    panel.querySelectorAll('[data-laci-tutup]').forEach((b) => b.addEventListener('click', tutup));
    tirai.addEventListener('click', tutup);
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && panel.hasAttribute('data-terbuka')) tutup();
    });
    layarSempit.addEventListener('change', () => atur(false));
    atur(false);
  });
})();
