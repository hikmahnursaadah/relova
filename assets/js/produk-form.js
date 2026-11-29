/* Form produk: kolom ukuran mengikuti Tipe, ukuran label sesuai aturan Tipe,
   pratinjau dan pemeriksaan foto sebelum dikirim (SKS 4.1, 15.2). */
(function () {
  'use strict';

  const form = document.getElementById('form-produk');
  if (!form) return;

  const data = JSON.parse(document.getElementById('data-tipe').textContent);
  const pilihTipe = form.querySelector('#tipe_id');
  const wadahUkuran = form.querySelector('#kolom-ukuran');
  const bagianLabel = form.querySelector('#bagian-label');
  const tanpaLabel = form.querySelector('#tanpa_label');
  const isianLabel = form.querySelector('#ukuran_label');
  const isianFoto = form.querySelector('#foto');
  const pratinjau = form.querySelector('#foto-baru');
  // Batas dari server (config.php), supaya tidak ada angka ganda di JavaScript.
  const MAKS_FOTO = Number(isianFoto.dataset.maksFoto);
  const MAKS_BYTE = Number(isianFoto.dataset.maksByte);
  const JENIS_FOTO = ['image/jpeg', 'image/png', 'image/webp'];

  // Nilai yang sudah diketik tetap diingat saat Tipe berganti.
  const ingatan = Object.assign({}, data.nilai || {});

  function buatKolomUkuran(kolom) {
    const id = 'ukuran-' + kolom.kode;
    const nama = 'ukuran[' + kolom.kode + ']';
    const div = document.createElement('div');
    div.className = 'kolom';
    const label = document.createElement('label');
    label.htmlFor = id;
    label.textContent = kolom.nama;
    const baris = document.createElement('div');
    baris.className = 'isian-dengan-satuan';
    const input = document.createElement('input');
    Object.assign(input, { id, name: nama, type: 'text', inputMode: 'decimal', required: true, value: ingatan[kolom.kode] || '' });
    input.pattern = '\\d{1,3}([.,]\\d)?';
    input.dataset.pesanPola = 'Isi angka dalam cm, misalnya 52 atau 52,5.';
    input.addEventListener('input', () => { ingatan[kolom.kode] = input.value; });
    const cm = document.createElement('span');
    cm.textContent = 'cm';
    const galat = document.createElement('p');
    galat.className = 'galat-kolom';
    galat.dataset.galatUntuk = nama;
    baris.append(input, cm);
    div.append(label, baris, galat);
    return div;
  }

  function aturLabel(jenis) {
    bagianLabel.hidden = !jenis || jenis === 'tidak_ada';
    bagianLabel.querySelectorAll('[data-label-jenis]').forEach((blok) => {
      const aktif = blok.dataset.labelJenis === jenis;
      blok.hidden = !aktif;
      // Kolom yang tidak berlaku dimatikan supaya tidak divalidasi dan tidak terkirim.
      blok.querySelectorAll('input').forEach((i) => { i.disabled = !aktif; });
    });
    if (jenis === 'eu') form.querySelector('#ukuran_eu').required = true;
    aturTanpaLabel();
  }

  function aturTanpaLabel() {
    if (!tanpaLabel || tanpaLabel.disabled) return;
    isianLabel.disabled = tanpaLabel.checked;
    isianLabel.required = !tanpaLabel.checked;
    if (tanpaLabel.checked) isianLabel.value = '';
  }

  function gantiTipe() {
    const tipe = data.tipe[pilihTipe.value];
    wadahUkuran.replaceChildren();
    if (!tipe) {
      const p = document.createElement('p');
      p.className = 'redup kecil';
      p.textContent = 'Pilih Tipe dulu untuk menampilkan kolom ukuran.';
      wadahUkuran.append(p);
      aturLabel('');
      return;
    }
    tipe.kolom.forEach((k) => wadahUkuran.append(buatKolomUkuran(k)));
    aturLabel(tipe.jenis_label);
  }

  pilihTipe.addEventListener('change', gantiTipe);
  tanpaLabel?.addEventListener('change', aturTanpaLabel);
  // Keadaan awal (form ubah): pasang aturan label tanpa menggambar ulang kolom yang sudah ada.
  aturLabel(data.tipe[pilihTipe.value]?.jenis_label || '');

  /* ---------- Foto ---------- */
  function jumlahFotoLama() {
    const lama = form.querySelectorAll('#foto-lama input[type="checkbox"]');
    return Array.from(lama).filter((c) => !c.checked).length;
  }

  function periksaFoto() {
    const file = Array.from(isianFoto.files || []);
    let pesan = '';
    const total = jumlahFotoLama() + file.length;
    for (const f of file) {
      if (!JENIS_FOTO.includes(f.type)) { pesan = `File "${f.name}" bukan foto JPG, PNG, atau WEBP.`; break; }
      if (f.size > MAKS_BYTE) { pesan = `Foto "${f.name}" lebih dari 2 MB. Perkecil ukurannya, lalu pilih lagi.`; break; }
    }
    if (!pesan && total > MAKS_FOTO) pesan = `Maksimal ${MAKS_FOTO} foto. Saat ini ${total} foto.`;
    if (!pesan && total < 1 && (file.length > 0 || form.querySelector('#foto-lama'))) pesan = 'Produk harus punya minimal 1 foto.';
    isianFoto.setCustomValidity(pesan);
    return pesan;
  }

  function gambarPratinjau() {
    pratinjau.replaceChildren();
    const awal = jumlahFotoLama();
    Array.from(isianFoto.files || []).forEach((f, i) => {
      if (!JENIS_FOTO.includes(f.type)) return;
      const li = document.createElement('li');
      const nomor = document.createElement('span');
      nomor.className = 'urutan';
      nomor.textContent = String(awal + i + 1);
      const img = document.createElement('img');
      img.alt = 'Pratinjau ' + f.name;
      img.src = URL.createObjectURL(f);
      img.onload = () => URL.revokeObjectURL(img.src);
      li.append(nomor, img);
      pratinjau.append(li);
    });
    const pesan = periksaFoto();
    window.Relova?.aturGalat(form, 'foto', pesan);
  }

  isianFoto.addEventListener('change', gambarPratinjau);
  form.querySelectorAll('#foto-lama input[type="checkbox"]').forEach((c) => c.addEventListener('change', gambarPratinjau));
  form.addEventListener('submit', periksaFoto, true);

  // Tab bagian (Umum / Ukuran): tanda aktif mengikuti tautan yang diklik.
  const tabBagian = Array.from(document.querySelectorAll('.tab-garis a'));
  tabBagian.forEach((a) => a.addEventListener('click', () => {
    tabBagian.forEach((x) => x.setAttribute('aria-current', x === a ? 'true' : 'false'));
  }));
})();
