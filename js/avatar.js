/**
 * Pemilih foto profil ringkas di halaman Profile.
 * - Klik foto profil untuk membuka/menutup panel pilihan avatar.
 * - Memilih avatar langsung memperbarui pratinjau (foto profil, navbar, dropdown).
 * - Tombol "Simpan" aktif hanya jika ada perubahan.
 * - "Batal" atau menutup panel mengembalikan pilihan ke avatar yang tersimpan.
 * Tanpa JavaScript, panel tetap bisa dibuka dan form tetap bisa dikirim.
 */
(function () {
  'use strict';

  const form = document.querySelector('[data-avatar-form]');
  if (!form) {
    return;
  }

  const saved = form.getAttribute('data-avatar-saved') || '';
  const radios = Array.from(form.querySelectorAll('input[name="foto"]'));
  if (!radios.length) {
    return;
  }

  const options = Array.from(form.querySelectorAll('[data-avatar-option]'));
  const previewTargets = Array.from(document.querySelectorAll('[data-avatar-img]'));
  const status = form.querySelector('[data-avatar-status]');
  const submitBtn = form.querySelector('[data-avatar-submit]');
  const cancelBtn = form.querySelector('[data-avatar-cancel]');
  const editor = form.querySelector('[data-avatar-editor]');

  function radioUntuk(value) {
    return radios.find((radio) => radio.value === value) || null;
  }

  function radioTerpilih() {
    return radios.find((radio) => radio.checked) || null;
  }

  function terapkan(radio, dirty) {
    if (!radio) {
      return;
    }

    const file = radio.value;
    const label = radio.getAttribute('data-avatar-label') || 'Avatar';
    const src = radio.getAttribute('data-avatar-src');

    options.forEach((option) => {
      option.classList.toggle('is-selected', option.getAttribute('data-avatar-option') === file);
    });

    if (src) {
      previewTargets.forEach((img) => {
        img.setAttribute('src', src);
      });
    }

    if (status) {
      status.textContent = dirty ? `Belum disimpan: ${label}.` : `Tersimpan di akunmu: ${label}.`;
      status.classList.toggle('is-dirty', Boolean(dirty));
    }

    if (submitBtn) {
      submitBtn.disabled = !dirty;
    }

    if (cancelBtn) {
      cancelBtn.hidden = !dirty;
    }
  }

  function sinkron() {
    const radio = radioTerpilih() || radioUntuk(saved) || radios[0];
    if (!radio) {
      return;
    }
    if (radioTerpilih() !== radio) {
      radio.checked = true;
    }
    terapkan(radio, radio.value !== saved);
  }

  function kembalikan() {
    const asli = radioUntuk(saved);
    if (asli) {
      asli.checked = true;
    }
    sinkron();
  }

  radios.forEach((radio) => {
    radio.addEventListener('change', () => {
      if (radio.checked) {
        sinkron();
      }
    });
  });

  if (cancelBtn) {
    cancelBtn.addEventListener('click', (event) => {
      // Biarkan klik dengan tombol modifier berjalan seperti link biasa.
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
      }
      event.preventDefault();
      const asli = radioUntuk(saved);
      kembalikan();
      if (asli) {
        asli.focus();
      }
    });
  }

  if (editor) {
    editor.addEventListener('toggle', () => {
      if (!editor.open) {
        kembalikan();
      }
    });
  }

  form.addEventListener('submit', (event) => {
    if (submitBtn && submitBtn.disabled) {
      event.preventDefault();
    }
  });

  // Pilihan awal sudah dirender server; samakan status, tombol, dan pratinjau.
  sinkron();
})();
