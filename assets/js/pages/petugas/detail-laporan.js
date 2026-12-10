// SIPERUSAK - Halaman Detail Laporan Petugas (aksi perubahan status)
// Tiga form, masing-masing hanya tampil sesuai status laporan saat ini:
// - #verify-form   : Menunggu → Diverifikasi / Ditolak.
//                    Alasan wajib hanya saat tombol "Tolak Laporan" diklik
//                    (PRD §6.6); "Verifikasi Laporan" boleh tanpa catatan.
// - #process-form  : Diverifikasi → Diproses. Catatan perkembangan opsional.
// - #complete-form : Diproses → Selesai. Catatan penyelesaian dan kondisi
//                    barang setelah perbaikan wajib.
// Validasi server tetap menjadi penentu; bagian ini hanya umpan balik awal.
(function () {
  "use strict";

  // Umpan balik error per-field memakai kontrak CSS yang sudah ada:
  // teks pada .field-error dan penanda .field.has-error.
  function makeFieldError(wrapId, errorId) {
    const wrap = document.getElementById(wrapId);
    const target = document.getElementById(errorId);

    return function setError(message) {
      if (target) target.textContent = message || "";
      if (wrap) wrap.classList.toggle("has-error", Boolean(message));
    };
  }

  function clearOnInput(field, errorEl, setError) {
    if (!field) return;
    field.addEventListener("input", function () {
      if (errorEl && errorEl.textContent !== "") setError("");
    });
    field.addEventListener("change", function () {
      if (errorEl && errorEl.textContent !== "") setError("");
    });
  }

  function focusField(field) {
    if (!field) return;
    field.focus();
    if (typeof field.scrollIntoView === "function") {
      field.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  }

  // Anti pengiriman ganda tanpa men-disable tombol, agar pasangan
  // name/value "action" pada tombol submit tetap ikut terkirim.
  function markSubmitting(form, state, fallbackButton, event) {
    state.submitted = true;

    const active = event.submitter || fallbackButton;
    if (active) {
      active.innerHTML =
        '<span class="material-symbols-rounded" aria-hidden="true">hourglass_empty</span>Memproses...';
    }
  }

  // ---------------------------------------------------------------
  // Status Menunggu: verifikasi / penolakan (tidak berubah perilakunya)
  // ---------------------------------------------------------------
  (function initVerifyForm() {
    const form = document.getElementById("verify-form");
    if (!form) return;

    const catatanField = document.getElementById("f-catatan");
    const catatanError = document.getElementById("catatan-error");
    const rejectBtn = document.getElementById("btn-reject");
    const verifyBtn = document.getElementById("btn-verify");
    const setCatatanError = makeFieldError("field-catatan", "catatan-error");

    const state = { submitted: false };
    let pendingAction = null;

    if (rejectBtn) {
      rejectBtn.addEventListener("click", function () {
        pendingAction = "reject_report";
      });
    }
    if (verifyBtn) {
      verifyBtn.addEventListener("click", function () {
        pendingAction = "verify_report";
      });
    }

    clearOnInput(catatanField, catatanError, setCatatanError);

    form.addEventListener("submit", function (event) {
      if (state.submitted) {
        event.preventDefault();
        return;
      }

      // Tolak laporan mensyaratkan alasan; verifikasi tidak.
      if (pendingAction === "reject_report" && catatanField && catatanField.value.trim() === "") {
        event.preventDefault();
        setCatatanError("Alasan penolakan wajib diisi.");
        focusField(catatanField);
        return;
      }

      setCatatanError("");
      markSubmitting(
        form,
        state,
        pendingAction === "reject_report" ? rejectBtn : verifyBtn,
        event
      );
    });
  })();

  // ---------------------------------------------------------------
  // Status Diverifikasi: mulai proses (catatan tidak wajib)
  // ---------------------------------------------------------------
  (function initProcessForm() {
    const form = document.getElementById("process-form");
    if (!form) return;

    const startBtn = document.getElementById("btn-start-processing");
    const catatanField = document.getElementById("f-catatan-proses");
    const catatanError = document.getElementById("catatan-proses-error");
    const setCatatanError = makeFieldError("field-catatan-proses", "catatan-proses-error");

    const state = { submitted: false };

    clearOnInput(catatanField, catatanError, setCatatanError);

    form.addEventListener("submit", function (event) {
      if (state.submitted) {
        event.preventDefault();
        return;
      }

      // Catatan perkembangan opsional: tidak ada validasi yang menghalangi.
      setCatatanError("");
      markSubmitting(form, state, startBtn, event);
    });
  })();

  // ---------------------------------------------------------------
  // Status Diproses: penyelesaian (catatan + kondisi barang wajib)
  // ---------------------------------------------------------------
  (function initCompleteForm() {
    const form = document.getElementById("complete-form");
    if (!form) return;

    const completeBtn = document.getElementById("btn-complete");
    const catatanField = document.getElementById("f-catatan-selesai");
    const catatanError = document.getElementById("catatan-selesai-error");
    const kondisiField = document.getElementById("f-kondisi");
    const kondisiError = document.getElementById("kondisi-error");
    const setCatatanError = makeFieldError("field-catatan-selesai", "catatan-selesai-error");
    const setKondisiError = makeFieldError("field-kondisi", "kondisi-error");

    const state = { submitted: false };

    clearOnInput(catatanField, catatanError, setCatatanError);
    clearOnInput(kondisiField, kondisiError, setKondisiError);

    form.addEventListener("submit", function (event) {
      if (state.submitted) {
        event.preventDefault();
        return;
      }

      const catatanKosong = Boolean(catatanField) && catatanField.value.trim() === "";
      const kondisiKosong = Boolean(kondisiField) && kondisiField.value.trim() === "";

      setCatatanError(catatanKosong ? "Catatan penyelesaian wajib diisi." : "");
      setKondisiError(kondisiKosong ? "Kondisi barang setelah perbaikan wajib dipilih." : "");

      if (catatanKosong || kondisiKosong) {
        event.preventDefault();
        focusField(catatanKosong ? catatanField : kondisiField);
        return;
      }

      markSubmitting(form, state, completeBtn, event);
    });
  })();
})();
