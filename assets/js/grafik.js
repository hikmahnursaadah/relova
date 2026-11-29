/* =====================================================================
   Grafik pendapatan per bulan (Riwayat Penjualan)
   Garis + area dari data JSON di halaman, digambar sebagai SVG.
   Tombol 3B / 6B / 1T hanya mengubah rentang yang ditampilkan.
   ===================================================================== */
(function () {
  'use strict';

  const wadah = document.querySelector('[data-grafik]');
  if (!wadah) return;
  const svg = wadah.querySelector('[data-grafik-svg]');
  const tip = wadah.querySelector('[data-grafik-tip]');
  const semua = JSON.parse(wadah.querySelector('[data-grafik-data]').textContent);
  const tombol = Array.from(document.querySelectorAll('[data-rentang-grafik] button'));
  const NS = 'http://www.w3.org/2000/svg';
  const rupiah = (n) => 'Rp' + n.toLocaleString('id-ID');
  const ringkas = (n) => (n >= 1e6 ? (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt'
    : n >= 1e3 ? Math.round(n / 1e3) + ' rb' : String(n));
  let bulan = 12;

  function el(nama, atribut, induk) {
    const x = document.createElementNS(NS, nama);
    Object.entries(atribut).forEach(([k, v]) => x.setAttribute(k, v));
    if (induk) induk.appendChild(x);
    return x;
  }

  /* Batas atas sumbu: angka "bulat" di atas nilai tertinggi. */
  function batasAtas(maks) {
    if (maks <= 0) return 100000;
    const pangkat = Math.pow(10, Math.floor(Math.log10(maks)));
    const langkah = [1, 2, 2.5, 5, 10].find((k) => k * pangkat >= maks);
    return langkah * pangkat;
  }

  function gambar() {
    const data = semua.slice(-bulan);
    const W = wadah.clientWidth;
    const H = Math.max(220, Math.min(300, W * 0.32));
    const kiri = W < 480 ? 44 : 56, kanan = 16, atas = 16, bawah = 32;
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    svg.setAttribute('height', H);
    svg.replaceChildren();

    const maks = batasAtas(Math.max(...data.map((d) => d.nilai)));
    const lebar = W - kiri - kanan;
    const tinggi = H - atas - bawah;
    const x = (i) => kiri + (data.length === 1 ? lebar / 2 : (i / (data.length - 1)) * lebar);
    const y = (v) => atas + tinggi - (v / maks) * tinggi;

    const defs = el('defs', {}, svg);
    const grad = el('linearGradient', { id: 'isi-grafik', x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
    el('stop', { offset: '0%', class: 'grafik__isi-atas' }, grad);
    el('stop', { offset: '100%', class: 'grafik__isi-bawah' }, grad);

    // Garis bantu dan angka sumbu Y.
    const GARIS = 4;
    for (let i = 0; i <= GARIS; i++) {
      const v = (maks / GARIS) * i;
      el('line', { x1: kiri, x2: W - kanan, y1: y(v), y2: y(v), class: 'grafik__bantu' }, svg);
      el('text', { x: kiri - 10, y: y(v) + 4, class: 'grafik__sumbu', 'text-anchor': 'end' }, svg).textContent = ringkas(v);
    }
    // Label bulan; di layar sempit hanya sebagian supaya tidak bertumpuk.
    const JARAK_LABEL_MIN = 46;
    const setiap = Math.max(1, Math.ceil(JARAK_LABEL_MIN / (lebar / Math.max(1, data.length - 1))));
    data.forEach((d, i) => {
      if ((data.length - 1 - i) % setiap !== 0) return;
      el('text', { x: x(i), y: H - 8, class: 'grafik__sumbu', 'text-anchor': 'middle' }, svg).textContent = d.label;
    });

    const titik = data.map((d, i) => [x(i), y(d.nilai)]);
    const jalur = titik.map((t, i) => (i ? 'L' : 'M') + t[0].toFixed(1) + ' ' + t[1].toFixed(1)).join(' ');
    el('path', { d: `${jalur} L${x(data.length - 1)} ${y(0)} L${x(0)} ${y(0)} Z`, fill: 'url(#isi-grafik)' }, svg);
    el('path', { d: jalur, class: 'grafik__garis' }, svg);

    titik.forEach((t, i) => {
      const d = data[i];
      const g = el('g', { class: 'grafik__titik', tabindex: 0, role: 'img', 'aria-label': `${d.label}: ${d.jumlah} pesanan, ${rupiah(d.nilai)}` }, svg);
      el('circle', { cx: t[0], cy: t[1], r: 14, class: 'grafik__sasaran' }, g);
      el('circle', { cx: t[0], cy: t[1], r: 5 }, g);
      const tampil = () => {
        tip.innerHTML = '';
        const b = document.createElement('strong'); b.textContent = rupiah(d.nilai);
        const s = document.createElement('span'); s.textContent = `${d.label} · ${d.jumlah} pesanan`;
        tip.append(b, s);
        tip.hidden = false;
        tip.style.left = `${Math.min(Math.max(t[0], 70), W - 70)}px`;
        tip.style.top = `${t[1]}px`;
      };
      g.addEventListener('pointerenter', tampil);
      g.addEventListener('focus', tampil);
      g.addEventListener('pointerleave', () => { tip.hidden = true; });
      g.addEventListener('blur', () => { tip.hidden = true; });
    });
  }

  tombol.forEach((b) => b.addEventListener('click', () => {
    bulan = Number(b.dataset.bulan);
    tombol.forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
    gambar();
  }));
  // Gambar ulang hanya bila lebar berubah (tinggi ikut berubah karena grafik itu sendiri).
  let lebarLama = 0;
  const ubahUkuran = () => {
    if (wadah.clientWidth !== lebarLama) { lebarLama = wadah.clientWidth; gambar(); }
  };
  if ('ResizeObserver' in window) new ResizeObserver(ubahUkuran).observe(wadah);
  else window.addEventListener('resize', ubahUkuran);
  gambar();
})();
