/* Profil: pratinjau foto sebelum disimpan, dan membuka bagian lipat yang dituju
   (tombol "Ubah profil", tautan "Ubah" nomor telepon, atau alamat berakhiran #id). */
(function () {
  'use strict';

  function bukaLipat(id) {
    const lipat = document.getElementById(id);
    if (!lipat || lipat.tagName !== 'DETAILS') return;
    lipat.open = true;
    lipat.scrollIntoView({ behavior: 'smooth', block: 'start' });
    lipat.querySelector('input:not([type="hidden"]):not(.sr-only)')?.focus({ preventScroll: true });
  }

  document.querySelectorAll('[data-buka-lipat]').forEach((tautan) => {
    tautan.addEventListener('click', (e) => {
      e.preventDefault();
      bukaLipat(tautan.dataset.bukaLipat);
    });
  });
  if (window.location.hash.length > 1) bukaLipat(window.location.hash.slice(1));

  /* ---------- Pratinjau foto ---------- */
  const isian = document.querySelector('[data-foto-profil]');
  const gambar = document.querySelector('[data-avatar-gambar]');
  const inisial = document.querySelector('[data-avatar-inisial]');
  const teks = document.querySelector('[data-foto-teks]');
  if (!isian || !gambar) return;

  const gambarAwal = gambar.getAttribute('src');
  let alamatPratinjau = null;
  isian.addEventListener('change', () => {
    if (alamatPratinjau) URL.revokeObjectURL(alamatPratinjau);
    const file = isian.files && isian.files[0];
    if (!file) {
      gambar.src = gambarAwal;
      gambar.hidden = !gambarAwal;
      if (inisial) inisial.hidden = !!gambarAwal;
      return;
    }
    alamatPratinjau = URL.createObjectURL(file);
    gambar.src = alamatPratinjau;
    gambar.hidden = false;
    if (inisial) inisial.hidden = true;
    if (teks) teks.textContent = `${file.name} dipilih. Tekan "Simpan profil" untuk menyimpan.`;
    // Foto dipilih dari tombol kamera di avatar: tampilkan formulirnya agar bisa langsung disimpan.
    document.getElementById('ubah-profil').open = true;
  });
})();
