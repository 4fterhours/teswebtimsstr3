// SIPERUSAK - Halaman Detail Laporan Petugas (verifikasi & penolakan)
// - Alasan penolakan wajib hanya saat tombol "Tolak Laporan" diklik (PRD §6.6).
// - Tombol "Verifikasi Laporan" boleh tanpa catatan (catatan bersifat opsional).
// - Validasi server tetap menjadi penentu; bagian ini hanya umpan balik awal.
(function () {
  "use strict";

  const form = document.getElementById("verify-form");
  if (!form) return;

  const catatanField = document.getElementById("f-catatan");
  const catatanError = document.getElementById("catatan-error");
  const catatanWrap = document.getElementById("field-catatan");
  const rejectBtn = document.getElementById("btn-reject");
  const verifyBtn = document.getElementById("btn-verify");

  let pendingAction = null;
  let submitted = false;

  function setCatatanError(message) {
    if (!catatanError) return;
    catatanError.textContent = message || "";
    if (catatanWrap) catatanWrap.classList.toggle("has-error", Boolean(message));
  }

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

  if (catatanField) {
    catatanField.addEventListener("input", function () {
      if (catatanError && catatanError.textContent !== "") setCatatanError("");
    });
  }

  form.addEventListener("submit", function (event) {
    // Cegah pengiriman ganda (tanpa men-disable tombol agar nama/nilai
    // "action" pada tombol submit tetap ikut terkirim).
    if (submitted) {
      event.preventDefault();
      return;
    }

    // Tolak laporan mensyaratkan alasan; verifikasi tidak.
    if (pendingAction === "reject_report" && catatanField && catatanField.value.trim() === "") {
      event.preventDefault();
      setCatatanError("Alasan penolakan wajib diisi.");
      catatanField.focus();
      if (typeof catatanField.scrollIntoView === "function") {
        catatanField.scrollIntoView({ behavior: "smooth", block: "center" });
      }
      return;
    }

    setCatatanError("");
    submitted = true;

    const active =
      event.submitter || (pendingAction === "reject_report" ? rejectBtn : verifyBtn);
    if (active) {
      active.innerHTML =
        '<span class="material-symbols-rounded" aria-hidden="true">hourglass_empty</span>Memproses...';
    }
  });
})();
