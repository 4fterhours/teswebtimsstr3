/* SIGAP - Admin Detail Laporan Page Enhancements */
(function () {
  "use strict";

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Catatan required only for Ditolak status
  const statusSelect = $('#status');
  const catatanField = $('#catatan');
  const catatanHint = $('#catatan-hint');

  if (statusSelect && catatanField) {
    function updateCatatanRequired() {
      const isDitolak = statusSelect.value === 'Ditolak';
      catatanField.required = isDitolak;
      if (catatanHint) {
        catatanHint.textContent = isDitolak
          ? 'Catatan wajib diisi untuk status Ditolak.'
          : 'Catatan opsional untuk status ini.';
      }
    }

    statusSelect.addEventListener('change', updateCatatanRequired);
    updateCatatanRequired();
  }

  // Prevent double submit
  $$('form[data-confirm-form]').forEach((form) => {
    let submitted = false;
    form.addEventListener('submit', (e) => {
      if (submitted) {
        e.preventDefault();
        return;
      }
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-rounded" aria-hidden="true">hourglass_empty</span>Memproses...';
      }
      submitted = true;
    });
  });

  // Photo click preview (optional - uses existing toast pattern)
  $$('.photos .photo img').forEach((img) => {
    img.style.cursor = 'zoom-in';
    img.addEventListener('click', () => {
      // Native behavior: link opens in new tab via anchor
      // Could add modal preview here if needed
    });
  });
})();