(function () {
  "use strict";

  document.addEventListener('DOMContentLoaded', function () {
    const typesByCategory = window.typesByCategory || {};

    const setupCategoryCascade = function (kategoriId, jenisId) {
      const kategori = document.getElementById(kategoriId);
      const jenis = document.getElementById(jenisId);
      if (!kategori || !jenis) return;

      kategori.addEventListener('change', function () {
        jenis.innerHTML = '<option value="">Pilih jenis fasilitas</option>';
        const types = typesByCategory[this.value] || [];
        types.forEach(function (type) {
          const opt = document.createElement('option');
          opt.value = type.id_jenis;
          opt.textContent = type.nama_fasilitas;
          jenis.appendChild(opt);
        });
      });
    };

    if (window.typesByCategory && JSON.stringify(window.typesByCategory) !== '{}') {
      setupCategoryCascade('f-kategori', 'f-jenis');
      setupCategoryCascade('e-kategori', 'e-jenis-fasilitas');
    }
  });
})();