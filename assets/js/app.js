/* =====================================================================
   Relova — JavaScript inti
   - Mengirim form ke API JSON dengan token CSRF.
   - Validasi di browser dengan pesan bahasa Indonesia di dekat kolom.
   - Layar konfirmasi untuk tindakan penting (NFR-07).
   Validasi yang sama selalu diulang di server; ini hanya untuk kenyamanan.
   ===================================================================== */
(function () {
  'use strict';

  const tokenCsrf = document.querySelector('meta[name="csrf"]')?.content || '';
  const KUNCI_PESAN = 'relova:pesan';
  const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '';

  /* ---------- Kirim ke API ---------- */
  async function kirim(url, dataForm) {
    // Alamat seperti "/api/..." dilengkapi dengan folder aplikasi (mis. /relova).
    if (url.startsWith('/')) url = BASE_URL + url;
    let respons;
    try {
      respons = await fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-Token': tokenCsrf, 'Accept': 'application/json' },
        body: dataForm,
        credentials: 'same-origin',
      });
    } catch (e) {
      return { sukses: false, pesan: 'Tidak bisa terhubung ke server. Periksa koneksi Anda, lalu coba lagi.', galat: {} };
    }
    try {
      return await respons.json();
    } catch (e) {
      return { sukses: false, pesan: 'Server memberi jawaban yang tidak terbaca. Muat ulang halaman, lalu coba lagi.', galat: {} };
    }
  }

  /* ---------- Toast (pesan singkat setelah halaman dimuat ulang) ---------- */
  const toast = document.getElementById('toast');
  function tampilkanToast(teks) {
    if (!toast || !teks) return;
    toast.textContent = teks;
    toast.hidden = false;
    clearTimeout(tampilkanToast.waktu);
    tampilkanToast.waktu = setTimeout(() => { toast.hidden = true; }, 5000);
  }
  const pesanTertunda = sessionStorage.getItem(KUNCI_PESAN);
  if (pesanTertunda) {
    sessionStorage.removeItem(KUNCI_PESAN);
    tampilkanToast(pesanTertunda);
  }

  /* ---------- Galat per kolom ---------- */
  function namaLabel(kolom) {
    const label = kolom.id ? document.querySelector(`label[for="${kolom.id}"]`) : null;
    const teks = (kolom.dataset.label || label?.textContent || kolom.name || 'Kolom ini').replace('*', '').trim();
    return teks;
  }

  function wadahGalat(form, nama) {
    return form.querySelector(`[data-galat-untuk="${CSS.escape(nama)}"]`);
  }

  function aturGalat(form, nama, pesan) {
    const wadah = wadahGalat(form, nama);
    const kolom = form.querySelector(`[name="${CSS.escape(nama)}"]`) || form.querySelector(`[name="${CSS.escape(nama)}[]"]`);
    if (wadah) wadah.textContent = pesan || '';
    if (kolom) {
      if (pesan) kolom.setAttribute('aria-invalid', 'true');
      else kolom.removeAttribute('aria-invalid');
    }
    return wadah || kolom;
  }

  function bersihkanGalat(form) {
    form.querySelectorAll('[data-galat-untuk]').forEach((el) => { el.textContent = ''; });
    form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
    const pesan = form.querySelector('[data-pesan-form]');
    if (pesan) { pesan.hidden = true; pesan.textContent = ''; }
  }

  function pesanValiditas(kolom) {
    const v = kolom.validity;
    const label = namaLabel(kolom);
    if (v.valueMissing && kolom.dataset.pesanWajib) return kolom.dataset.pesanWajib;
    if (v.valueMissing) return kolom.type === 'checkbox' ? 'Centang kotak ini untuk melanjutkan.' : (kolom.type === 'file' ? `Pilih ${label.toLowerCase()}.` : `${label} wajib diisi.`);
    if (v.tooShort) return `${label} minimal ${kolom.minLength} karakter (sekarang ${kolom.value.length}).`;
    if (v.tooLong) return `${label} maksimal ${kolom.maxLength} karakter.`;
    if (v.typeMismatch && kolom.type === 'email') return 'Format email belum benar. Contoh: nama@contoh.com';
    if (v.patternMismatch) return kolom.dataset.pesanPola || `Format ${label.toLowerCase()} belum benar.`;
    if (v.rangeUnderflow) return `${label} minimal ${kolom.min}.`;
    if (v.rangeOverflow) return `${label} maksimal ${kolom.max}.`;
    if (v.stepMismatch) return kolom.dataset.pesanLangkah || `${label} tidak sesuai kelipatan yang diizinkan.`;
    if (v.badInput) return `${label} harus berupa angka.`;
    if (v.customError) return kolom.validationMessage;
    const maksFile = Number(kolom.dataset.maksFile || 0);
    if (kolom.type === 'file' && maksFile > 0 && kolom.files.length > maksFile) {
      return `Maksimal ${maksFile} foto per kiriman. Anda memilih ${kolom.files.length} foto.`;
    }
    return '';
  }

  /** Validasi di browser. Mengembalikan true jika semua kolom lolos. */
  function validasiForm(form) {
    let pertama = null;
    form.querySelectorAll('input, select, textarea').forEach((kolom) => {
      if (kolom.disabled || kolom.type === 'hidden' || !kolom.name) return;
      const pesan = pesanValiditas(kolom);
      if (pesan) {
        const nama = kolom.name.replace(/\[\]$/, '');
        aturGalat(form, nama, pesan);
        pertama ??= kolom;
      }
    });
    if (pertama) {
      tampilkanPesanForm(form, 'Ada isian yang perlu diperbaiki. Lihat keterangan di bawah kolom yang ditandai.', 'galat');
      pertama.focus();
      return false;
    }
    return true;
  }

  function tampilkanPesanForm(form, teks, jenis) {
    const wadah = form.querySelector('[data-pesan-form]');
    if (!wadah) { tampilkanToast(teks); return; }
    wadah.className = 'pesan pesan--' + (jenis || 'galat');
    wadah.textContent = teks;
    wadah.hidden = false;
    wadah.setAttribute('role', jenis === 'berhasil' ? 'status' : 'alert');
  }

  /* ---------- Layar konfirmasi ---------- */
  const layar = document.getElementById('layar-konfirmasi');
  let ketikaYa = null;
  let fokusSebelumnya = null;

  function bukaKonfirmasi({ judul, teks, tombol, bahaya }, lanjut) {
    if (!layar) { lanjut(); return; }
    layar.querySelector('[data-k-judul]').textContent = judul || 'Lanjutkan tindakan ini?';
    layar.querySelector('[data-k-teks]').textContent = teks || '';
    const ya = layar.querySelector('[data-k-ya]');
    ya.textContent = tombol || 'Ya, lanjutkan';
    ya.className = 'tombol' + (bahaya ? ' tombol--bahaya' : '');
    ketikaYa = lanjut;
    fokusSebelumnya = document.activeElement;
    layar.hidden = false;
    document.body.classList.add('konfirmasi-terbuka');
    layar.querySelector('[data-k-batal]').focus();
  }

  function tutupKonfirmasi() {
    if (!layar) return;
    layar.hidden = true;
    document.body.classList.remove('konfirmasi-terbuka');
    ketikaYa = null;
    fokusSebelumnya?.focus();
  }

  if (layar) {
    layar.querySelector('[data-k-batal]').addEventListener('click', tutupKonfirmasi);
    layar.querySelector('[data-k-ya]').addEventListener('click', () => {
      const lanjut = ketikaYa;
      tutupKonfirmasi();
      lanjut?.();
    });
    layar.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupKonfirmasi(); });
  }

  /* ---------- Tampilkan / sembunyikan password ---------- */
  document.querySelectorAll('[data-lihat-sandi]').forEach((tombol) => {
    const isian = document.getElementById(tombol.dataset.lihatSandi);
    if (!isian) return;
    const labelAwal = tombol.getAttribute('aria-label') || 'Tampilkan password';
    tombol.addEventListener('click', () => {
      const tampil = isian.type === 'password';
      isian.type = tampil ? 'text' : 'password';
      tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
      tombol.setAttribute('aria-label', tampil ? labelAwal.replace('Tampilkan', 'Sembunyikan') : labelAwal);
      tombol.querySelector('[data-ikon-sandi="tutup"]').hidden = tampil;
      tombol.querySelector('[data-ikon-sandi="buka"]').hidden = !tampil;
    });
  });

  /* ---------- Form API ---------- */
  async function prosesForm(form) {
    // Semua tombol kirim di form (mis. di atas dan di bawah form panjang) dikunci selama mengirim.
    const tombol = Array.from(form.querySelectorAll('[type="submit"]'));
    const teksAsli = tombol.map((t) => t.textContent);
    tombol.forEach((t) => {
      t.disabled = true;
      t.setAttribute('aria-busy', 'true');
      if (t.dataset.memuat) t.textContent = t.dataset.memuat;
    });
    const hasil = await kirim(form.action, new FormData(form));
    tombol.forEach((t, i) => {
      t.disabled = false;
      t.removeAttribute('aria-busy');
      t.textContent = teksAsli[i];
    });

    if (hasil.sukses) {
      const tujuan = hasil.data?.alihkan;
      if (hasil.pesan) sessionStorage.setItem(KUNCI_PESAN, hasil.pesan);
      if (tujuan) { window.location.assign(tujuan); return; }
      if (form.dataset.setelah === 'tetap') {
        sessionStorage.removeItem(KUNCI_PESAN);
        tampilkanPesanForm(form, hasil.pesan || 'Tersimpan.', 'berhasil');
        form.dispatchEvent(new CustomEvent('relova:berhasil', { detail: hasil }));
        return;
      }
      window.location.reload();
      return;
    }

    let pertama = null;
    Object.entries(hasil.galat || {}).forEach(([nama, pesan]) => {
      const el = aturGalat(form, nama, pesan);
      pertama ??= el;
    });
    tampilkanPesanForm(form, hasil.pesan || 'Permintaan tidak berhasil. Coba lagi.', 'galat');
    if (pertama && typeof pertama.focus === 'function') pertama.focus();
  }

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-api')) return;
    e.preventDefault();
    bersihkanGalat(form);
    if (!validasiForm(form)) return;

    if (form.dataset.konfirmasi !== undefined) {
      bukaKonfirmasi({
        judul: form.dataset.konfirmasiJudul,
        teks: form.dataset.konfirmasiTeks,
        tombol: form.dataset.konfirmasiTombol,
        bahaya: form.dataset.konfirmasiBahaya === 'ya',
      }, () => prosesForm(form));
      return;
    }
    prosesForm(form);
  });

  // Galat kolom hilang begitu pengguna mulai memperbaiki.
  document.addEventListener('input', (e) => {
    const kolom = e.target;
    if (!(kolom instanceof HTMLElement) || !kolom.name || kolom.getAttribute('aria-invalid') !== 'true') return;
    const form = kolom.form;
    if (form) aturGalat(form, kolom.name.replace(/\[\]$/, ''), '');
  });

  // Penghitung karakter: <span data-hitung-untuk="id-kolom">
  document.querySelectorAll('[data-hitung-untuk]').forEach((penghitung) => {
    const kolom = document.getElementById(penghitung.dataset.hitungUntuk);
    if (!kolom) return;
    const perbarui = () => { penghitung.textContent = `${kolom.value.length}/${kolom.maxLength}`; };
    kolom.addEventListener('input', perbarui);
    perbarui();
  });

  // Pilihan yang langsung menerapkan filter (misalnya Filter Tanggal di riwayat pesanan).
  document.querySelectorAll('select[data-kirim-saat-ubah]').forEach((pilih) => {
    pilih.addEventListener('change', () => pilih.form && pilih.form.submit());
  });

  // Persetujuan lampiran wajib dicentang hanya jika ada foto dipilih (SKS 8.6).
  document.querySelectorAll('input[type="file"][data-wajib-setuju]').forEach((kolom) => {
    const centang = document.getElementById(kolom.dataset.wajibSetuju);
    if (!centang) return;
    const perbarui = () => { centang.required = kolom.files.length > 0; };
    kolom.addEventListener('change', perbarui);
    perbarui();
  });

  window.Relova = { kirim, tampilkanToast, bukaKonfirmasi, aturGalat };
})();
