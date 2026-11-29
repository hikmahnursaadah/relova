/* =====================================================================
   Navbar pil dengan resleting samping
   - Tertutup: kain menutupi area menu, resleting melintang mendatar,
     kepala resleting berada di kanan (dekat tombol hamburger).
   - Klik hamburger: kepala resleting ditarik ke KIRI, kain terbelah
     ke atas dan ke bawah, menu terlihat. Klik ×: kepala ditarik balik
     ke kanan dan resleting menutup lagi.
   - Setelah dibuka, tetap terbuka di halaman lain (sessionStorage).
   - Layar ≤ 960px: tanpa resleting, menu turun di bawah pil.
   - Pengguna yang mematikan animasi: buka/tutup langsung tanpa gerak.
   ===================================================================== */
(function () {
  'use strict';

  const navbar = document.querySelector('[data-navbar]');
  if (!navbar) return;

  const tombol = navbar.querySelector('[data-tombol-menu]');
  const area = navbar.querySelector('.navbar__menu');
  const svg = navbar.querySelector('[data-resleting-sisi]');
  const daftarMenu = area && area.querySelector('nav');
  if (!tombol || !area || !svg || !daftarMenu) return;

  const KUNCI = 'relova:resleting';
  const NS = 'http://www.w3.org/2000/svg';
  const LAMA_BUKA = 950;
  const LAMA_TUTUP = 750;
  const layarSempit = window.matchMedia('(max-width: 960px)');
  const tanpaGerak = window.matchMedia('(prefers-reduced-motion: reduce)');

  let progres = navbar.dataset.terbuka === 'true' ? 1 : 0; // 0 = tertutup, 1 = terbuka
  let animasi = null;

  /* ---------- Bagian SVG (dibuat sekali, digambar ulang tiap frame) ---------- */
  function buat(nama, kelas, atribut) {
    const el = document.createElementNS(NS, nama);
    if (kelas) el.setAttribute('class', kelas);
    Object.entries(atribut || {}).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
  }
  const idKlip = 'klip-resleting';
  const defs = buat('defs');
  const klip = buat('clipPath', '', { id: idKlip });
  const klipKotak = buat('rect');
  klip.appendChild(klipKotak);
  defs.appendChild(klip);

  const grup = buat('g', '', { 'clip-path': `url(#${idKlip})` });
  const kainAtas = buat('polygon', 'resleting-sisi__kain');
  const kainBawah = buat('polygon', 'resleting-sisi__kain');
  const kilau = buat('rect', 'resleting-sisi__kilau', { x: 0.5, y: 0.5 });
  const gigiTutup = buat('line', 'resleting-sisi__gigi');
  const gigiAtas = buat('line', 'resleting-sisi__gigi resleting-sisi__gigi--buka');
  const gigiBawah = buat('line', 'resleting-sisi__gigi resleting-sisi__gigi--buka');
  const kepala = buat('g', 'resleting-sisi__kepala');
  // Kepala mendatar: badan di kanan, tarikan menjulur ke kiri (arah tarikan).
  kepala.append(
    buat('rect', 'resleting-sisi__tarikan', { x: -30, y: -6.5, width: 22, height: 13, rx: 6.5 }),
    buat('rect', 'resleting-sisi__lubang', { x: -26, y: -2.5, width: 9, height: 5, rx: 2.5 }),
    buat('path', 'resleting-sisi__badan', { d: 'M-10 -4 L-2 -9 H12 a3 3 0 0 1 3 3 V6 a3 3 0 0 1 -3 3 H-2 L-10 4 Z' })
  );
  grup.append(kainAtas, kainBawah, kilau, gigiTutup, gigiAtas, gigiBawah, kepala);
  svg.append(defs, grup);

  function mulus(t) { // easeInOutCubic
    return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
  }
  function titik(daftar) { return daftar.map((t) => t.map((n) => n.toFixed(1)).join(',')).join(' '); }
  function garis(el, x1, y1, x2, y2) {
    el.setAttribute('x1', x1.toFixed(1)); el.setAttribute('y1', y1.toFixed(1));
    el.setAttribute('x2', x2.toFixed(1)); el.setAttribute('y2', y2.toFixed(1));
  }

  /* Gambar resleting untuk progres p (0..1).
     Tahap 1 (0 → 0,8): kepala bergerak dari kanan ke kiri, celah di belakangnya melebar.
     Tahap 2 (0,8 → 1): kedua sisi kain tersingkap ke atas/bawah lalu memudar. */
  function gambar(p) {
    const W = area.clientWidth;
    const H = svg.clientHeight || area.clientHeight;
    if (!W || !H) return;
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    klipKotak.setAttribute('width', W);
    klipKotak.setAttribute('height', H);
    klipKotak.setAttribute('rx', Math.min(H / 2, 22));
    kilau.setAttribute('width', Math.max(0, W - 1));
    kilau.setAttribute('height', Math.max(0, H - 1));
    kilau.setAttribute('rx', Math.min(H / 2, 22));
    kilau.style.opacity = String(Math.max(0, 1 - p * 3));

    const m = H / 2;
    const a = Math.min(1, p / 0.8);
    const b = Math.max(0, (p - 0.8) / 0.2);
    const X = W - 14 - a * (W + 30);                 // posisi kepala resleting
    const celah = m * Math.min(1, a * 1.25);         // lebar celah di tepi kanan
    const geser = b * (m + 2);                       // tahap 2: sisi kain tersingkap
    const xs = Math.max(X, 0);

    kainAtas.setAttribute('points', titik([
      [0, -geser], [W, -geser], [W, m - celah - geser], [xs, m - geser], [0, m - geser],
    ]));
    kainBawah.setAttribute('points', titik([
      [0, H + geser], [W, H + geser], [W, m + celah + geser], [xs, m + geser], [0, m + geser],
    ]));

    // Gigi: bagian yang masih terkunci (kiri kepala) satu garis; bagian terbuka dua garis.
    if (X > 0) garis(gigiTutup, 0, m, X, m); else garis(gigiTutup, 0, m, 0, m);
    garis(gigiAtas, xs, m - 1.5 - geser, W, m - celah - 1.5 - geser);
    garis(gigiBawah, xs, m + 1.5 + geser, W, m + celah + 1.5 + geser);
    gigiAtas.style.opacity = gigiBawah.style.opacity = a > 0.01 ? '1' : '0';

    kepala.setAttribute('transform', `translate(${X.toFixed(1)} ${m.toFixed(1)})`);
    grup.style.opacity = String(1 - b);
    svg.hidden = p >= 1;
  }

  /* ---------- Keadaan dan aksesibilitas ---------- */
  function tandai(terbuka) {
    navbar.dataset.terbuka = terbuka ? 'true' : 'false';
    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    tombol.setAttribute('aria-label', terbuka ? 'Tutup menu' : 'Buka menu');
    // Hanya daftar menu yang dibuat inert, supaya kain resleting tetap bisa diklik.
    if (terbuka) daftarMenu.removeAttribute('inert'); else daftarMenu.setAttribute('inert', '');
  }

  function jalankan(ke) {
    if (animasi) cancelAnimationFrame(animasi);
    const dari = progres;
    const lama = (ke === 1 ? LAMA_BUKA : LAMA_TUTUP) * Math.abs(ke - dari);
    if (tanpaGerak.matches || layarSempit.matches || lama < 16) {
      progres = ke;
      gambar(progres);
      return;
    }
    const mulai = performance.now();
    function langkah(kini) {
      const t = Math.min(1, (kini - mulai) / lama);
      progres = dari + (ke - dari) * mulus(t);
      gambar(progres);
      if (t < 1) animasi = requestAnimationFrame(langkah);
      else animasi = null;
    }
    animasi = requestAnimationFrame(langkah);
  }

  function atur(terbuka, simpan) {
    tandai(terbuka);
    jalankan(terbuka ? 1 : 0);
    if (simpan && !layarSempit.matches) {
      try { sessionStorage.setItem(KUNCI, terbuka ? 'terbuka' : 'tertutup'); } catch (e) { /* abaikan */ }
    }
  }

  function keadaanAwal() {
    let terbuka = false;
    if (!layarSempit.matches) {
      try { terbuka = sessionStorage.getItem(KUNCI) === 'terbuka'; } catch (e) { terbuka = false; }
    }
    if (animasi) cancelAnimationFrame(animasi);
    animasi = null;
    tandai(terbuka);
    progres = terbuka ? 1 : 0;
    gambar(progres);
  }

  tombol.addEventListener('click', () => {
    const terbuka = navbar.dataset.terbuka !== 'true';
    atur(terbuka, true);
    if (terbuka && layarSempit.matches) {
      const pertama = area.querySelector('a, button');
      if (pertama) pertama.focus();
    }
  });

  // Kain resleting juga bisa diklik untuk membuka (layar lebar).
  area.addEventListener('click', () => {
    if (navbar.dataset.terbuka !== 'true' && !layarSempit.matches) atur(true, true);
  });

  navbar.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && navbar.dataset.terbuka === 'true') {
      atur(false, true);
      tombol.focus();
    }
  });

  // Layar sempit: menu turun tertutup bila klik di luar navbar.
  document.addEventListener('click', (e) => {
    if (layarSempit.matches && navbar.dataset.terbuka === 'true' && !navbar.contains(e.target)) atur(false, false);
  });

  if ('ResizeObserver' in window) new ResizeObserver(() => gambar(progres)).observe(area);
  else window.addEventListener('resize', () => gambar(progres));
  layarSempit.addEventListener('change', keadaanAwal);
  keadaanAwal();

  /* ---------- Liquid Glass ---------- */
  const pil = navbar.querySelector('.navbar__pil');
  // Riak kaca (filter SVG pada backdrop-filter) hanya didukung browser berbasis Chromium.
  const merek = (navigator.userAgentData && navigator.userAgentData.brands) || [];
  if (merek.some((m) => /Chromium/.test(m.brand))) navbar.dataset.kaca = 'cair';
  // Kilau kaca mengikuti posisi kursor.
  if (pil && window.matchMedia('(hover: hover)').matches && !tanpaGerak.matches) {
    let tunda = null;
    pil.addEventListener('pointermove', (e) => {
      if (tunda) return;
      tunda = requestAnimationFrame(() => {
        tunda = null;
        const r = pil.getBoundingClientRect();
        pil.style.setProperty('--sorot-x', `${(((e.clientX - r.left) / r.width) * 100).toFixed(1)}%`);
        pil.style.setProperty('--sorot-y', `${(((e.clientY - r.top) / r.height) * 100).toFixed(1)}%`);
      });
    });
    pil.addEventListener('pointerleave', () => {
      pil.style.removeProperty('--sorot-x');
      pil.style.removeProperty('--sorot-y');
    });
  }

  // Menu profil tertutup saat klik di luar.
  document.addEventListener('click', (e) => {
    document.querySelectorAll('.menu-profil[open]').forEach((d) => {
      if (!d.contains(e.target)) d.removeAttribute('open');
    });
  });
})();
