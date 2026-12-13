/* SIGAP - client-side interactions (integrated PHP) */
(function () {
  "use strict";

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const base = document.body.dataset.base || "";

  /* ---------- Floating Phone Button (FAB) ---------- */
  function injectPhoneFab() {
    const phone = (window.APP_CONFIG?.contactPhone) || "";
    if (!phone) return;
    if ($(".fab-phone")) return;
    const page = document.body.dataset.page || "";
    const showPages = ["beranda", "dashboard"];
    const isTargetPage = showPages.some((p) => page === p || page.startsWith(p + "-"));
    if (!isTargetPage) return;
    const a = document.createElement("a");
    a.className = "fab-phone";
    // wa.me hanya menerima angka, awalan 0 diganti 62
    const waNumber = phone.replace(/\D/g, "").replace(/^0/, "62");
    a.href = "https://wa.me/" + waNumber;
    a.target = "_blank";
    a.rel = "noopener noreferrer";
    a.setAttribute("aria-label", "Hubungi petugas lewat WhatsApp");
    a.setAttribute("tabindex", "0");
    a.innerHTML = '<span class="material-symbols-rounded" aria-hidden="true">phone</span>';
    document.body.appendChild(a);
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", injectPhoneFab);
  } else {
    injectPhoneFab();
  }

  /* ---------- Toast ---------- */
  function toast(message, type) {
    let box = $(".toasts");
    if (!box) {
      box = document.createElement("div");
      box.className = "toasts";
      box.setAttribute("role", "status");
      box.setAttribute("aria-live", "polite");
      document.body.appendChild(box);
    }
    const t = document.createElement("div");
    t.className = "toast" + (type === "error" ? " error" : "");
    t.innerHTML = '<span class="material-symbols-rounded">' + (type === "error" ? "error" : "check_circle") + "</span>";
    const span = document.createElement("span");
    span.textContent = message;
    t.appendChild(span);
    box.appendChild(t);
    setTimeout(() => t.remove(), 3500);
  }
  window.siperusakToast = toast;

  /* ---------- Sidebar (mobile) ---------- */
  const sidebar = $(".sidebar");
  const menuBtn = $(".menu-btn");
  if (sidebar && menuBtn) {
    let scrim = null;
    const close = () => {
      sidebar.classList.remove("open");
      menuBtn.setAttribute("aria-expanded", "false");
      if (scrim) { scrim.remove(); scrim = null; }
    };
    menuBtn.addEventListener("click", () => {
      const open = sidebar.classList.toggle("open");
      menuBtn.setAttribute("aria-expanded", String(open));
      if (open) {
        scrim = document.createElement("div");
        scrim.className = "scrim";
        scrim.addEventListener("click", close);
        document.body.appendChild(scrim);
      } else close();
    });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") close(); });
  }

  /* ---------- Tampilkan / sembunyikan kata sandi ---------- */
  $$(".toggle-pass").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = btn.parentElement.querySelector("input");
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.querySelector(".material-symbols-rounded").textContent = show ? "visibility_off" : "visibility";
      btn.setAttribute("aria-label", show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
    });
  });

  /* ---------- Filter pencarian dan chip ---------- */
  $$("[data-filter-scope]").forEach((scope) => {
    const search = $("[data-search]", scope);
    const chips = $$("[data-chip]", scope);
    const items = $$("[data-item]", scope);
    const empty = $("[data-empty]", scope);
    const counter = $("[data-count]", scope);
    let active = "Semua";

    function apply() {
      const q = (search ? search.value : "").trim().toLowerCase();
      let shown = 0;
      items.forEach((el) => {
        const okChip = active === "Semua" || (el.dataset.cat || "").toLowerCase() === active.toLowerCase();
        const okText = !q || el.textContent.toLowerCase().includes(q);
        const ok = okChip && okText;
        el.hidden = !ok;
        if (ok) shown++;
      });
      if (empty) empty.hidden = shown !== 0;
      if (counter) counter.textContent = shown;
    }
    chips.forEach((chip) => chip.addEventListener("click", () => {
      chips.forEach((c) => { c.classList.remove("active"); c.setAttribute("aria-pressed", "false"); });
      chip.classList.add("active");
      chip.setAttribute("aria-pressed", "true");
      active = chip.dataset.chip;
      apply();
    }));
    if (search) search.addEventListener("input", apply);
    apply();
  });

  /* ---------- Dialog konfirmasi ---------- */
  const dialog = $("#confirm-dialog");
  if (dialog) {
    const okBtn = $("[data-dialog-ok]", dialog);
    const titleEl = $("[data-dialog-title]", dialog);
    const textEl = $("[data-dialog-text]", dialog);
    let pendingForm = null;

    $("[data-dialog-cancel]", dialog).addEventListener("click", () => {
      pendingForm = null;
      dialog.close();
    });

    $$("button[data-confirm]").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        const form = btn.closest("form");
        if (!form) return;
        e.preventDefault();
        pendingForm = form;
        titleEl.textContent = btn.dataset.confirmTitle || "Konfirmasi tindakan";
        textEl.textContent = btn.dataset.confirm || "";
        if (okBtn) {
          okBtn.textContent = btn.dataset.confirmOk || "Ya, lanjutkan";
        }
        dialog.showModal();
      });
    });

    okBtn.addEventListener("click", () => {
      const form = pendingForm;
      pendingForm = null;
      dialog.close();
      if (form) form.submit();
    });
  }

  /* ---------- Bar chart ---------- */
  requestAnimationFrame(() => {
    $$(".bar-fill[data-w]").forEach((b) => { b.style.width = b.dataset.w + "%"; });
  });

  /* ---------- Validasi form sederhana ---------- */
  $$("form[data-simple], form[data-profile], form[data-password]").forEach((form) => {
    form.addEventListener("submit", (e) => {
      /* Biarkan PHP menangani validasi/submit, cukup tambahkan feedback jika perlu */
    });
  });

  /* ---------- Notification Dropdown ---------- */
  function setupNotificationDropdown() {
    const btn = $("#notification-btn");
    const dropdown = $("#notification-dropdown");
    const closeBtn = $("#notification-close");
    const marker = $("#notification-marker");
    const items = $$(".notification-item");
    const countBadge = $("#notification-count");
    const storageKey = "notification-seen-" + (window.CURRENT_USER?.id_user || 0);

    if (!btn || !dropdown) return;

    function applyUnread() {
      let lastSeen = 0;
      try {
        const val = localStorage.getItem(storageKey);
        if (val !== null) lastSeen = parseInt(val, 10);
      } catch (e) { /* localStorage tidak tersedia */ }

      let unreadCount = 0;
      items.forEach((item) => {
        const id = parseInt(item.dataset.id, 10);
        if (id > lastSeen) {
          item.classList.add("is-unread");
          unreadCount++;
        } else {
          item.classList.remove("is-unread");
        }
      });

      if (countBadge) {
        countBadge.textContent = unreadCount > 99 ? "99+" : unreadCount;
        if (unreadCount === 0) {
          countBadge.style.display = "none";
        } else {
          countBadge.style.display = "flex";
        }
      }
      if (marker) {
        if (unreadCount > 0) {
          marker.classList.add("new");
        } else {
          marker.classList.remove("new");
        }
      }
    }

    function markRead() {
      let maxId = 0;
      items.forEach((item) => {
        const id = parseInt(item.dataset.id, 10);
        if (id > maxId) maxId = id;
        item.classList.remove("is-unread");
      });
      try {
        localStorage.setItem(storageKey, String(maxId));
      } catch (e) { /* localStorage tidak tersedia */ }
      if (marker) marker.classList.remove("new");
      if (countBadge) {
        countBadge.style.display = "none";
      }
    }

    const toggle = () => {
      const isOpen = dropdown.hasAttribute("hidden");
       if (isOpen) {
           dropdown.removeAttribute("hidden");
           btn.setAttribute("aria-expanded", "true");

    // simpan sebagai sudah dibaca begitu panel dibuka
           let maxId = 0;
           items.forEach((item) => {
            const id = parseInt(item.dataset.id, 10);
            if (id > maxId) maxId = id;
    });
    try {
      localStorage.setItem(storageKey, String(maxId));
    } catch (e) { /* localStorage tidak tersedia */ }
     if (countBadge) countBadge.style.display = "none";
     if (marker) marker.classList.remove("new");
   } else {
      dropdown.setAttribute("hidden", "");
      btn.setAttribute("aria-expanded", "false");
    }
  };

    applyUnread();

    btn.addEventListener("click", (e) => {
      e.stopPropagation();
      toggle();
    });

    if (closeBtn) {
      closeBtn.addEventListener("click", () => {
        markRead();
        dropdown.setAttribute("hidden", "");
        btn.setAttribute("aria-expanded", "false");
      });
    }

    document.addEventListener("click", (e) => {
      if (!dropdown.hasAttribute("hidden") && !btn.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.setAttribute("hidden", "");
        btn.setAttribute("aria-expanded", "false");
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !dropdown.hasAttribute("hidden")) {
        dropdown.setAttribute("hidden", "");
        btn.setAttribute("aria-expanded", "false");
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", setupNotificationDropdown);
  } else {
    setupNotificationDropdown();
  }
})();
