/* =====================================================================
   Tabel penjual
   - Pencarian cepat: <input data-cari-tabel="id-tabel"> menyaring baris
     <tr data-cari="..."> di tabel itu (hanya tampilan, data tidak berubah).
   - Panel detail: baris <tr data-panel-pesanan='{...}'> mengisi panel
     [data-panel-detail] saat diklik atau ditekan Enter.
   ===================================================================== */
(function () {
  'use strict';

  /* ---------- Pencarian ---------- */
  document.querySelectorAll('[data-cari-tabel]').forEach((isian) => {
    const tabel = document.getElementById(isian.dataset.cariTabel);
    if (!tabel) return;
    const kosong = document.querySelector(`[data-kosong-untuk="${isian.dataset.cariTabel}"]`);
    const baris = Array.from(tabel.querySelectorAll('tbody tr[data-cari]'));
    isian.addEventListener('input', () => {
      const kata = isian.value.trim().toLowerCase();
      let terlihat = 0;
      baris.forEach((tr) => {
        const cocok = kata === '' || tr.dataset.cari.includes(kata);
        tr.hidden = !cocok;
        if (cocok) terlihat += 1;
      });
      if (kosong) kosong.hidden = terlihat > 0;
    });
  });

  /* ---------- Panel detail pesanan ---------- */
  const panel = document.querySelector('[data-panel-detail]');
  if (!panel) return;
  const barisPesanan = Array.from(document.querySelectorAll('tr[data-panel-pesanan]'));
  if (!barisPesanan.length) return;
  const layarSempit = window.matchMedia('(max-width: 1080px)');

  function isi(nama, nilai) {
    panel.querySelectorAll(`[data-isi="${nama}"]`).forEach((el) => { el.textContent = nilai ?? ''; });
  }

  function pilih(tr, gulir) {
    const d = JSON.parse(tr.dataset.panelPesanan);
    barisPesanan.forEach((b) => b.setAttribute('aria-selected', b === tr ? 'true' : 'false'));
    ['nomor', 'tanggal', 'pembeli', 'produk', 'meta', 'harga', 'metode', 'status', 'catatan'].forEach((k) => isi(k, d[k]));
    const lencana = panel.querySelector('[data-isi-nada]');
    if (lencana) lencana.className = 'lencana-status lencana-status--' + d.nada;
    const foto = panel.querySelector('[data-isi-foto]');
    if (foto) {
      foto.hidden = !d.foto;
      if (d.foto) foto.src = d.foto;
    }
    const perlu = panel.querySelector('[data-isi-perlu]');
    if (perlu) perlu.hidden = !d.perlu;
    const tautan = panel.querySelector('[data-isi-tautan]');
    if (tautan) {
      tautan.href = d.url;
      tautan.lastChild.textContent = d.perlu ? ' Tanggapi pesanan' : ' Buka detail pesanan';
    }
    panel.querySelectorAll('[data-tahap]').forEach((li) => {
      const i = Number(li.dataset.tahap);
      li.className = d.tahap === null ? '' : (i < d.tahap ? 'is-lewat' : (i === d.tahap ? 'is-sekarang' : ''));
    });
    const tahap = panel.querySelector('[data-isi-tahap]');
    if (tahap) tahap.hidden = d.tahap === null;
    if (gulir && layarSempit.matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  barisPesanan.forEach((tr) => {
    tr.addEventListener('click', (e) => {
      if (e.target.closest('a, button')) return; // tautan di dalam baris tetap jalan
      pilih(tr, true);
    });
    tr.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pilih(tr, true); }
    });
  });
  pilih(barisPesanan[0], false);
})();
