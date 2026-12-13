// Form Buat Laporan (SIGAP)
// Bagian 1 — dropdown fasilitas (sudah teruji):
//   - Filter barang mengikuti jenis fasilitas yang dipilih.
//   - Lokasi dan ringkasan barang terisi otomatis dari barang terpilih.
//   - Praseleksi barang dari tautan "Laporkan" (?kode=...).
// Bagian 2 — foto bukti:
//   - Validasi tipe/ukuran di sisi klien (mengikuti konfigurasi Uploader).
//   - Preview, nama file, ukuran, dan tombol hapus sebelum submit.
//   - Drag & drop serta aksesibilitas keyboard pada area unggah.
//   - Submit hanya dilanjutkan bila validasi lolos (server tetap validasi ulang).
document.addEventListener("DOMContentLoaded", () => {
  /* ================================================================
   * Bagian 1: dropdown fasilitas
   * ================================================================ */
  const jenisSelect = document.getElementById("f-jenis");
  const lokasiSelect = document.getElementById("f-lokasi");
  const barangSelect = document.getElementById("f-barang");
  const idBarangInput = document.getElementById("f-id-barang");

  // Sinkronkan id barang terpilih ke input tersembunyi (dikirim ke server).
  function syncIdBarang() {
    if (!idBarangInput || !barangSelect) return "";
    const opt = barangSelect.selectedOptions[0];
    const value =
      opt && opt.value !== "" && !opt.disabled ? opt.dataset.id || "" : "";
    idBarangInput.value = value;
    return value;
  }

  if (jenisSelect && lokasiSelect && barangSelect) {
    const sumKode = document.getElementById("sum-kode");
    const sumJenis = document.getElementById("sum-jenis");
    const sumLokasi = document.getElementById("sum-lokasi");

    const barangOptions = Array.from(barangSelect.options).filter(
      (opt) => opt.value !== "",
    );

    function resetSummary() {
      if (sumKode) sumKode.textContent = "-";
      if (sumJenis) sumJenis.textContent = "-";
      if (sumLokasi) sumLokasi.textContent = "-";
    }

    function applyJenisFilter() {
      const jenis = jenisSelect.value;
      barangOptions.forEach((opt) => {
        const show = jenis === "" || opt.dataset.jenis === jenis;
        opt.hidden = !show;
        opt.disabled = !show;
      });

      const selected = barangSelect.selectedOptions[0];
      if (selected && selected.disabled) {
        barangSelect.value = "";
      }
      if (barangSelect.value === "") {
        lokasiSelect.value = "";
        resetSummary();
      }
      syncIdBarang();
    }

    function applyBarangSelection() {
      const opt = barangSelect.selectedOptions[0];
      if (!opt || opt.value === "") {
        lokasiSelect.value = "";
        resetSummary();
        return;
      }
      lokasiSelect.value = opt.dataset.lokasi || "";
      if (sumKode) sumKode.textContent = opt.value;
      if (sumJenis) sumJenis.textContent = opt.dataset.jenis || "-";
      if (sumLokasi) sumLokasi.textContent = opt.dataset.lokasi || "-";
      syncIdBarang();
    }

    jenisSelect.addEventListener("change", applyJenisFilter);
    barangSelect.addEventListener("change", applyBarangSelection);

    // Praseleksi barang dari tautan "Laporkan" pada Daftar Fasilitas.
    const kode = new URLSearchParams(window.location.search).get("kode");
    if (kode) {
      const target = barangOptions.find((opt) => opt.value === kode);
      if (target) {
        jenisSelect.value = target.dataset.jenis || "";
        applyJenisFilter();
        barangSelect.value = target.value;
        applyBarangSelection();
      }
    }
  }

  /* ================================================================
   * Bagian 2: foto bukti + pengiriman laporan
   * ================================================================ */
  const form = document.getElementById("report-form");
  const dropzone = document.getElementById("dropzone");
  const fileInput = document.getElementById("f-foto");
  const previews = document.getElementById("previews");
  const fotoField = document.getElementById("field-foto");
  const fotoError = document.getElementById("foto-error");
  const deskripsiInput = document.getElementById("f-deskripsi");
  const deskripsiError = document.getElementById("deskripsi-error");

  if (!form || !dropzone || !fileInput || !previews) return;

  const submitBtn = form.querySelector('button[type="submit"]');
  // Batas mengikuti konfigurasi proyek yang ditanamkan halaman (Uploader/Constants).
  const allowedMime = (fileInput.dataset.allowedMime || "")
    .split(",")
    .filter(Boolean);
  const maxSize = parseInt(fileInput.dataset.maxSize || "0", 10);

  // DataTransfer diperlukan untuk menulis ulang daftar file pada input.
  const canEditFiles = typeof DataTransfer !== "undefined";

  /** @type {File[]} */
  let selectedFiles = [];
  const objectUrls = new Set();

  function formatSize(bytes) {
    if (bytes >= 1048576) {
      return (bytes / 1048576).toFixed(1).replace(".", ",") + " MB";
    }
    return Math.max(1, Math.round(bytes / 1024)) + " KB";
  }

  function setFieldError(field, errorEl, message) {
    if (!errorEl) return;
    errorEl.textContent = message || "";
    const wrapper = field || errorEl.closest(".field");
    if (wrapper) wrapper.classList.toggle("has-error", Boolean(message));
  }

  function setFotoError(message) {
    setFieldError(fotoField, fotoError, message);
  }

  function setDeskripsiError(message) {
    setFieldError(deskripsiInput ? deskripsiInput.closest(".field") : null, deskripsiError, message);
  }

  /** Pesan error pertama untuk daftar file, atau "" bila semua valid. */
  function firstInvalidMessage(files) {
    for (const file of files) {
      if (allowedMime.length > 0 && !allowedMime.includes(file.type)) {
        return `Format "${file.name}" tidak didukung. Gunakan ${allowedMime
          .map((mime) => mime.split("/")[1].toUpperCase())
          .join(", ")}.`;
      }
      if (maxSize > 0 && file.size > maxSize) {
        return `Ukuran "${file.name}" melebihi ${formatSize(maxSize)}.`;
      }
      if (file.size === 0) {
        return `File "${file.name}" kosong atau rusak.`;
      }
    }
    return "";
  }

  function revokeObjectUrls() {
    objectUrls.forEach((url) => URL.revokeObjectURL(url));
    objectUrls.clear();
  }

  function renderPreviews() {
    revokeObjectUrls();
    previews.innerHTML = "";

    selectedFiles.forEach((file, index) => {
      const item = document.createElement("div");
      item.style.cssText =
        "display:flex;flex-direction:column;align-items:center;gap:4px;width:120px;";

      const thumbWrap = document.createElement("div");
      thumbWrap.style.cssText = "position:relative;width:120px;height:90px;";

      const img = document.createElement("img");
      img.src = URL.createObjectURL(file);
      img.alt = "Pratinjau foto " + (index + 1);
      objectUrls.add(img.src);
      thumbWrap.appendChild(img);

      if (canEditFiles) {
        const removeBtn = document.createElement("button");
        removeBtn.type = "button";
        removeBtn.className = "icon-btn";
        removeBtn.title = "Hapus foto";
        removeBtn.setAttribute("aria-label", "Hapus foto " + (index + 1) + ": " + file.name);
        removeBtn.style.cssText =
          "position:absolute;top:4px;right:4px;border-radius:50%;";
        removeBtn.innerHTML =
          '<span class="material-symbols-rounded" aria-hidden="true">close</span>';
        removeBtn.addEventListener("click", () => {
          selectedFiles.splice(index, 1);
          syncInput();
          renderPreviews();
          if (selectedFiles.length > 0) setFotoError("");
        });
        thumbWrap.appendChild(removeBtn);
      }

      const nameEl = document.createElement("span");
      nameEl.className = "t-caption muted";
      nameEl.style.cssText =
        "max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;";
      nameEl.textContent = file.name;
      nameEl.title = file.name;

      const sizeEl = document.createElement("span");
      sizeEl.className = "t-caption muted";
      sizeEl.textContent = formatSize(file.size);

      item.appendChild(thumbWrap);
      item.appendChild(nameEl);
      item.appendChild(sizeEl);
      previews.appendChild(item);
    });
  }

  /** Sinkronkan state ke input agar file ikut terkirim saat submit. */
  function syncInput() {
    if (!canEditFiles) return;
    const transfer = new DataTransfer();
    selectedFiles.forEach((file) => transfer.items.add(file));
    fileInput.files = transfer.files;
  }

  function addFiles(fileList) {
    const incoming = Array.from(fileList || []);

    if (!canEditFiles) {
      // Tanpa DataTransfer: preview hanya meniru isi input (tanpa tombol hapus).
      selectedFiles = incoming;
      setFotoError(firstInvalidMessage(incoming));
      renderPreviews();
      return;
    }

    let message = "";
    let added = 0;

    for (const file of incoming) {
      const invalid = firstInvalidMessage([file]);
      if (invalid) {
        message = invalid;
        continue;
      }
      const duplicate = selectedFiles.some(
        (existing) =>
          existing.name === file.name &&
          existing.size === file.size &&
          existing.lastModified === file.lastModified,
      );
      if (duplicate) continue;
      selectedFiles.push(file);
      added += 1;
    }

    // Sinkronkan selalu: file yang ditolak/duplikat ikut terbuang dari input
    // agar input.files selalu sama dengan daftar yang tampil di preview.
    syncInput();
    if (added > 0) {
      renderPreviews();
    }
    setFotoError(message);
  }

  fileInput.addEventListener("change", () => {
    addFiles(fileInput.files);
  });

  // Drag & drop dengan feedback visual (.drag pada .dropzone).
  ["dragenter", "dragover"].forEach((eventName) => {
    dropzone.addEventListener(eventName, (event) => {
      event.preventDefault();
      dropzone.classList.add("drag");
    });
  });
  ["dragleave", "drop"].forEach((eventName) => {
    dropzone.addEventListener(eventName, (event) => {
      event.preventDefault();
      if (eventName === "dragleave" && event.relatedTarget && dropzone.contains(event.relatedTarget)) {
        return;
      }
      dropzone.classList.remove("drag");
    });
  });
  dropzone.addEventListener("drop", (event) => {
    if (event.dataTransfer) addFiles(event.dataTransfer.files);
  });

  // Keyboard: Enter/Space pada area unggah membuka pemilih file.
  dropzone.addEventListener("keydown", (event) => {
    if (event.key === "Enter" || event.key === " ") {
      event.preventDefault();
      fileInput.click();
    }
  });

  if (deskripsiInput) {
    deskripsiInput.addEventListener("input", () => setDeskripsiError(""));
  }

  form.addEventListener("submit", (event) => {
    let valid = true;
    let firstInvalidField = null;

    // Pastikan id_barang terkirim sesuai pilihan terkini sebelum validasi.
    syncIdBarang();

    if (deskripsiInput) {
      if (deskripsiInput.value.trim() === "") {
        setDeskripsiError("Deskripsi kerusakan wajib diisi.");
        valid = false;
        firstInvalidField = firstInvalidField || deskripsiInput.closest(".field");
      } else {
        setDeskripsiError("");
      }
    }

    // File yang benar-benar akan dikirim oleh browser.
    const submitFiles = Array.from(fileInput.files || []);
    let fotoMessage = "";
    if (submitFiles.length === 0) {
      fotoMessage = "Unggah minimal 1 foto bukti kerusakan.";
    } else {
      fotoMessage = firstInvalidMessage(submitFiles);
    }
    if (fotoMessage) {
      setFotoError(fotoMessage);
      valid = false;
      firstInvalidField = firstInvalidField || fotoField;
    } else {
      setFotoError("");
    }

    if (!valid) {
      event.preventDefault();
      if (firstInvalidField && typeof firstInvalidField.scrollIntoView === "function") {
        firstInvalidField.scrollIntoView({ behavior: "smooth", block: "center" });
      }
      return;
    }

    // Cegah pengiriman ganda dan beri status loading.
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML =
        '<span class="material-symbols-rounded" aria-hidden="true">progress_activity</span>Mengirim...';
    }
  });
});
