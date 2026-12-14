// Application shell bersama (sidebar + topbar) untuk semua role.
//
// Atur lewat atribut <body>:
//   data-role="mahasiswa"                      -> role yang sedang login (default: mahasiswa)
//   data-nav="dashboard"                       -> menu sidebar yang aktif
//   data-crumbs="Portal Mahasiswa|Dashboard"   -> breadcrumb (dipisah "|", yang terakhir ditebalkan)
//
// Halaman di dalam satu folder role cukup memakai href relatif (mis. "dashboard.php").
(function () {
  const ROLES = {
    mahasiswa: {
      label: "Portal Mahasiswa",
      nav: [
        { key: "dashboard", href: "dashboard.php", icon: "dashboard", label: "Dashboard" },
        { key: "daftar-fasilitas", href: "daftar-fasilitas.php", icon: "domain", label: "Daftar Fasilitas" },
        { key: "buat-laporan", href: "buat-laporan.php", icon: "add_circle", label: "Buat Laporan" },
        { key: "riwayat-laporan", href: "riwayat-laporan.php", icon: "receipt_long", label: "Riwayat Laporan" },
        { key: "profil", href: "profil.php", icon: "account_circle", label: "Profil" },
      ],
    },
    petugas: {
      label: "Portal Petugas",
      user: { name: "Bambang Sudarsono", identity: "NIP 198705122010011003" },
      nav: [
        { key: "dashboard", href: "dashboard.php", icon: "dashboard", label: "Dashboard" },
        { key: "data-barang", href: "data-barang.php", icon: "inventory_2", label: "Data Barang" },
        { key: "daftar-laporan", href: "daftar-laporan.php", icon: "receipt_long", label: "Daftar Laporan" },
        { key: "profil", href: "profil.php", icon: "account_circle", label: "Profil" },
      ],
    },
    admin: {
      label: "Portal Admin",
      user: { name: "Siti Rahmawati", identity: "NIP 199001152015012004" },
      nav: [
        { key: "dashboard", href: "dashboard.php", icon: "dashboard", label: "Dashboard" },
        { key: "laporan", href: "laporan.php", icon: "receipt_long", label: "Manajemen Laporan" },
        { key: "mahasiswa", href: "mahasiswa.php", icon: "groups", label: "Data Mahasiswa" },
        { key: "petugas", href: "petugas.php", icon: "engineering", label: "Data Petugas" },
        { key: "kategori", href: "kategori.php", icon: "category", label: "Kategori Fasilitas" },
        { key: "lokasi", href: "lokasi.php", icon: "location_on", label: "Lokasi Kampus" },
        { key: "profil", href: "profil.php", icon: "account_circle", label: "Profil" },
      ],
    },
  };

  const ACTIVE = "bg-surface-muted text-primary-container font-semibold border-l-2 border-primary-container pl-[10px]";
  const IDLE = "text-on-surface-variant hover:bg-surface-muted hover:text-on-surface font-body-md text-body-md";

  const body = document.body;
  const role = ROLES[body.dataset.role] || ROLES.mahasiswa;

  // Identitas dari sesi PHP (window.CURRENT_USER) bila tersedia.
  const sessionUser =
    window.CURRENT_USER && typeof window.CURRENT_USER === "object"
      ? window.CURRENT_USER
      : null;

  // Cadangan untuk role yang halaman/sesinya belum tersedia (mis. Petugas/Admin).
  // Mahasiswa selalu memakai window.CURRENT_USER dari sesi PHP.
  const fallbackUser = role.user || { name: "", identity: "" };

  const user = {
    name: sessionUser && sessionUser.nama ? String(sessionUser.nama) : fallbackUser.name || "Pengguna",
    identity:
      sessionUser && sessionUser.nim_nip
        ? String(sessionUser.nim_nip)
        : sessionUser && sessionUser.email
          ? String(sessionUser.email)
          : fallbackUser.identity || "—",
  };

  // Escape sebelum disisipkan ke innerHTML (nama/identitas berasal dari input user).
  const escapeHtml = (value) =>
    String(value).replace(/[&<>"']/g, (char) => {
      const map = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" };
      return map[char];
    });

  const active = body.dataset.nav;
  const crumbs = (body.dataset.crumbs || role.label).split("|");

  const sidebar = document.getElementById("sidebar");
  if (sidebar) {
    sidebar.innerHTML = `
      <div class="flex flex-col">
        <div class="h-16 px-space-md flex items-center gap-space-sm border-b border-border">
          <div class="w-9 h-9 rounded bg-primary-container flex items-center justify-center text-on-primary flex-shrink-0">
            <span class="material-symbols-outlined text-[20px]">apartment</span>
          </div>
          <div class="flex flex-col min-w-0">
            <span class="font-label-md text-label-md text-on-surface truncate tracking-tight">SIGAP</span>
            <span class="font-caption text-caption text-text-muted truncate">${role.label}</span>
          </div>
        </div>
        <div class="p-space-sm">
          <nav class="flex flex-col gap-1" aria-label="Navigasi utama">
            ${role.nav.map(n => {
              const on = n.key === active;
              return `<a href="${n.href}" ${on ? 'aria-current="page"' : ""}
                class="flex items-center gap-space-sm px-space-sm py-2 rounded transition-colors ${on ? ACTIVE : IDLE}">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0 ${on ? "text-primary-container" : "text-text-secondary"}">${n.icon}</span>
                <span class="truncate">${n.label}</span></a>`;
            }).join("")}
          </nav>
        </div>
      </div>`;
  }

  const topbar = document.getElementById("topbar");
  if (topbar) {
    const initials =
      user.name
        .split(/\s+/)
        .filter(Boolean)
        .map((s) => s[0])
        .join("")
        .slice(0, 2)
        .toUpperCase() || "?";
    const crumbHtml = crumbs.map((c, i) => {
      const last = i === crumbs.length - 1;
      const cls = last ? "text-on-surface font-body-strong text-body-strong truncate" : "text-text-secondary";
      return `${i ? '<span class="text-border">/</span>' : ""}<span class="${cls}">${escapeHtml(c)}</span>`;
    }).join("");
    topbar.innerHTML = `
      <div class="flex items-center gap-space-sm text-text-secondary font-body-md text-body-md">
        <button id="menu-toggle" type="button" aria-label="Menu Navigasi"
          class="md:hidden p-1.5 rounded hover:bg-surface-muted text-on-surface flex items-center justify-center">
          <span class="material-symbols-outlined text-[22px]">menu</span>
        </button>
        <span class="material-symbols-outlined text-[18px] text-text-muted hidden sm:inline-block">home</span>
        <span class="text-border hidden sm:inline-block">/</span>
        ${crumbHtml}
      </div>
      <div class="flex items-center gap-space-md">
        <div class="flex items-center gap-space-sm pl-space-xs">
          <div class="flex-col items-end text-right hidden sm:flex">
            <span class="font-label-md text-label-md text-on-surface leading-tight">${escapeHtml(user.name)}</span>
            <span class="font-caption text-caption text-text-muted">${escapeHtml(user.identity)}</span>
          </div>
          <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center flex-shrink-0" title="${escapeHtml(initials)}">
            <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
          </div>
        </div>
        <a href="../auth/logout.php" title="Keluar" aria-label="Keluar"
          class="p-1.5 rounded hover:bg-surface-muted text-text-secondary hover:text-on-surface transition-colors flex items-center justify-center">
          <span class="material-symbols-outlined text-[20px]">logout</span>
        </a>
      </div>`;

    // Toggle sidebar di layar kecil
    const toggle = document.getElementById("menu-toggle");
    toggle && toggle.addEventListener("click", () => {
      sidebar.classList.toggle("hidden");
      sidebar.classList.toggle("flex");
    });
  }
})();
