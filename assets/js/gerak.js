/* =====================================================================
   Relova — gerak halaman Pengguna
   - Lenis: gulir halus, disinkronkan dengan ScrollTrigger.
   - Judul (h1, h2) muncul per kata saat masuk layar.
   - Kartu produk, panel, dan baris daftar masuk bertahap saat digulir.
   - Hover kartu produk: miring mengikuti kursor, foto sedikit membesar.
   Halaman tetap utuh tanpa file ini: semua keadaan awal dipasang oleh
   JavaScript, jadi jika GSAP/Lenis gagal dimuat, konten tidak tersembunyi.
   Pengguna yang memilih "kurangi gerak" di sistemnya tidak diberi animasi.
   ===================================================================== */
(function () {
  'use strict';

  const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (kurangiGerak || !window.gsap || !window.ScrollTrigger) return;

  const { gsap, ScrollTrigger } = window;
  gsap.registerPlugin(ScrollTrigger);
  document.documentElement.classList.add('gerak-aktif');

  /* ---------- Gulir halus (Lenis) ---------- */
  let lenis = null;
  if (window.Lenis) {
    lenis = new window.Lenis({ lerp: 0.1, smoothWheel: true, anchors: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((waktu) => lenis.raf(waktu * 1000));
    gsap.ticker.lagSmoothing(0);

    // Saat layar konfirmasi terbuka, halaman di belakangnya tidak ikut bergulir.
    const layar = document.getElementById('layar-konfirmasi');
    if (layar) {
      new MutationObserver(() => (layar.hidden ? lenis.start() : lenis.stop()))
        .observe(layar, { attributes: true, attributeFilter: ['hidden'] });
    }
  }
  window.RelovaGerak = { lenis };

  /* ---------- Judul muncul per kata ---------- */
  const DILEWATI = '.filter, .form, table, .layar-konfirmasi, .sr-only';

  function pecahKata(judul) {
    // Hanya judul berisi teks polos; judul yang memuat tautan atau label status dibiarkan.
    if (judul.children.length > 0 || !judul.textContent.trim()) return [];
    const kata = judul.textContent.trim().split(/\s+/);
    judul.setAttribute('aria-label', judul.textContent.trim());
    judul.textContent = '';
    return kata.map((teks, i) => {
      const luar = document.createElement('span');
      luar.className = 'kata';
      luar.setAttribute('aria-hidden', 'true');
      const isi = document.createElement('span');
      isi.className = 'kata__isi';
      isi.textContent = teks;
      luar.appendChild(isi);
      judul.appendChild(luar);
      if (i < kata.length - 1) judul.appendChild(document.createTextNode(' '));
      return isi;
    });
  }

  document.querySelectorAll('main h1, main h2').forEach((judul) => {
    if (judul.closest(DILEWATI)) return;
    const bagian = pecahKata(judul);
    if (!bagian.length) return;
    gsap.from(bagian, {
      yPercent: 115,
      rotate: 6,
      opacity: 0,
      duration: 0.85,
      ease: 'power4.out',
      stagger: 0.07,
      scrollTrigger: { trigger: judul, start: 'top 90%', once: true },
    });
  });

  /* ---------- Kartu dan blok masuk bertahap ---------- */
  function masukBertahap(pemilih, dari, jeda) {
    const elemen = gsap.utils.toArray(pemilih).filter((el) => !el.closest('.filter'));
    if (!elemen.length) return;
    gsap.set(elemen, dari);
    ScrollTrigger.batch(elemen, {
      start: 'top 92%',
      once: true,
      onEnter: (kelompok) => gsap.to(kelompok, {
        opacity: 1, y: 0, scale: 1, rotate: 0,
        duration: 0.8, ease: 'power3.out', stagger: jeda, overwrite: true,
        clearProps: 'transform',
      }),
    });
  }

  masukBertahap('.katalog > .produk', { opacity: 0, y: 56, scale: 0.94, rotate: -1.5 }, 0.09);
  masukBertahap('.bantuan__baris', { opacity: 0, y: 34, scale: 0.98 }, 0.08);
  masukBertahap('.aturan__bagian', { opacity: 0, y: 30, scale: 0.99 }, 0.1);
  masukBertahap('.panel, .baris-item, .kosong, .angka-kotak, .prosa > :not(h1):not(h2)', { opacity: 0, y: 28 }, 0.06);

  document.querySelectorAll('.aturan__bagian').forEach((bagian) => {
    const butir = bagian.querySelectorAll('.aturan__daftar li');
    if (!butir.length) return;
    gsap.from(butir, {
      opacity: 0,
      y: 12,
      duration: 0.5,
      ease: 'power2.out',
      stagger: 0.06,
      scrollTrigger: { trigger: bagian, start: 'top 86%', once: true },
    });
  });

  /* ---------- Hero Beranda ---------- */
  const hero = document.querySelector('.hero');
  if (hero) {
    // Masuk berurutan: lencana, (judul per kata di atas), teks, tombol, kategori, angka.
    gsap.from(hero.querySelectorAll('.hero__lencana, .hero__sub, .hero__aksi > *, .hero__kategori li, .hero__bukti'), {
      y: 24, opacity: 0, duration: 0.8, ease: 'power3.out', stagger: 0.08, delay: 0.25,
    });
    gsap.from(hero.querySelector('.hero__latar'), { opacity: 0, scale: 1.06, duration: 1.6, ease: 'power2.out' });
    // Paralaks saat digulir: isi naik lebih cepat dan memudar, kolom foto bergeser pelan.
    const gulirHero = { trigger: hero, start: 'top top', end: 'bottom top', scrub: true };
    gsap.to(hero.querySelector('.hero__isi'), { yPercent: -18, opacity: 0.2, ease: 'none', scrollTrigger: gulirHero });
    const latar = hero.querySelector('.hero__latar');
    if (latar) gsap.to(latar, { yPercent: 8, ease: 'none', scrollTrigger: { ...gulirHero } });
  }

  /* ---------- Hover kartu produk ---------- */
  const bisaHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  if (bisaHover) {
    document.querySelectorAll('.katalog > .produk').forEach((kartu) => {
      const foto = kartu.querySelector('.produk__foto');
      const gambar = foto && foto.querySelector('img');
      if (!foto) return;
      gsap.set(foto, { transformPerspective: 900 });
      const putarX = gsap.quickTo(foto, 'rotationX', { duration: 0.5, ease: 'power3.out' });
      const putarY = gsap.quickTo(foto, 'rotationY', { duration: 0.5, ease: 'power3.out' });
      const MIRING = 7; // derajat maksimum

      kartu.addEventListener('pointerenter', () => {
        gsap.to(foto, { y: -8, duration: 0.45, ease: 'power3.out' });
        if (gambar) gsap.to(gambar, { scale: 1.08, duration: 0.7, ease: 'power3.out' });
        kartu.classList.add('produk--aktif');
      });
      kartu.addEventListener('pointermove', (e) => {
        const kotak = foto.getBoundingClientRect();
        const x = (e.clientX - kotak.left) / kotak.width - 0.5;
        const y = (e.clientY - kotak.top) / kotak.height - 0.5;
        putarY(x * MIRING * 2);
        putarX(-y * MIRING * 2);
      });
      kartu.addEventListener('pointerleave', () => {
        putarX(0);
        putarY(0);
        gsap.to(foto, { y: 0, duration: 0.5, ease: 'power3.out' });
        if (gambar) gsap.to(gambar, { scale: 1, duration: 0.6, ease: 'power3.out' });
        kartu.classList.remove('produk--aktif');
      });
    });

    document.querySelectorAll('.bantuan__baris').forEach((baris) => {
      const nomor = baris.querySelector('.bantuan__nomor');
      baris.addEventListener('pointerenter', () => {
        gsap.to(baris, {
          y: -4, backgroundColor: '#FFFFFF', boxShadow: '0 12px 28px rgba(51, 51, 51, 0.09)',
          duration: 0.32, ease: 'power2.out', overwrite: true,
        });
        if (nomor) gsap.to(nomor, { scale: 1.08, duration: 0.32, ease: 'power2.out', overwrite: true });
      });
      baris.addEventListener('pointerleave', () => {
        gsap.to(baris, {
          y: 0, backgroundColor: 'transparent', boxShadow: '0 0 0 rgba(51, 51, 51, 0)',
          duration: 0.4, ease: 'power3.out', overwrite: true,
        });
        if (nomor) gsap.to(nomor, { scale: 1, duration: 0.4, ease: 'power3.out', overwrite: true });
      });
    });

    document.querySelectorAll('.aturan__bagian').forEach((bagian) => {
      bagian.addEventListener('pointerenter', () => {
        gsap.to(bagian, {
          y: -4, boxShadow: '0 14px 30px rgba(51, 51, 51, 0.08)',
          duration: 0.35, ease: 'power2.out', overwrite: true,
        });
      });
      bagian.addEventListener('pointerleave', () => {
        gsap.to(bagian, {
          y: 0, boxShadow: '0 0 0 rgba(51, 51, 51, 0)',
          duration: 0.4, ease: 'power3.out', overwrite: true,
        });
      });
    });
  }

  /* ---------- Hitung ulang posisi setelah foto termuat ---------- */
  let tunda = 0;
  const segarkan = () => { clearTimeout(tunda); tunda = setTimeout(() => ScrollTrigger.refresh(), 120); };
  document.querySelectorAll('main img').forEach((img) => { if (!img.complete) img.addEventListener('load', segarkan, { once: true }); });
  window.addEventListener('load', segarkan);
})();
