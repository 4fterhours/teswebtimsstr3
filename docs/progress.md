# Progres Pengembangan SIPERUSAK

Dokumen ini mencatat perkembangan implementasi fitur SIPERUSAK.

## A. Sudah Selesai

- **Fondasi:** Database (`schema.sql`), Autentikasi (`Auth.php`, `AuthController`), RBAC, `UserModel`.
- **UI:** 24 halaman frontend, Layout terpusat (`sidebar.php`, `topbar.php`).
- **CRUD Kategori & Jenis Fasilitas:** Backend, integrasi UI, dan pengujian browser (Lolos).
- **Keamanan:** PDO Prepared Statements, CSRF, Password hashing (bcrypt), XSS Escaping.
- **Operasi:**
  - CRUD Kategori (Store, Update, Delete Permanen, Deactivate/Activate).
  - CRUD Jenis Fasilitas (Store, Update, Delete Permanen, Deactivate/Activate).
  - Dialog konfirmasi dinamis dengan proteksi tombol (tidak mengirim form sebelum konfirmasi).
- **CRUD Lokasi Kampus:** Backend, integrasi UI, dan pengujian (Lolos).
  - Implementasi:
    - READ lokasi dari database, termasuk lokasi aktif dan nonaktif.
    - CREATE lokasi.
    - UPDATE lokasi.
    - DEACTIVATE dan ACTIVATE.
    - DELETE permanen dengan perlindungan foreign key.
    - Penghitungan barang aktif per lokasi.
    - Validasi kombinasi gedung, lantai, dan ruangan agar tidak duplikat.
    - RBAC Admin dan CSRF.
    - Validasi server-side, validasi ID, status lokasi, dan escaping output.
    - Flash message dan Post/Redirect/Get.
  - Pengujian fungsional:
    - READ: PASS.
    - CREATE: PASS.
    - Validasi duplikasi: PASS.
    - UPDATE: PASS.
    - DEACTIVATE: PASS.
    - Pembatalan dialog Nonaktifkan: PASS.
    - ACTIVATE: PASS.
    - DELETE lokasi tanpa relasi: PASS.
    - Dialog konfirmasi penghapusan: PASS.
  - Pengujian integritas dan keamanan:
    - Penghapusan lokasi yang memiliki barang ditolak: PASS.
    - Penghapusan lokasi yang memiliki laporan ditolak: PASS.
    - POST tanpa token CSRF ditolak: PASS.
    - GET halaman Admin oleh pengguna non-Admin ditolak: PASS.
    - POST controller oleh pengguna non-Admin ditolak: PASS.
- **Accordion Lokasi Kampus & Kategori Fasilitas:**
  - Implementasi tampilan accordion menggunakan native HTML `<details>` dan `<summary>` dengan styling terisolasi via CSS `.saas-accordion` (`.acc-item`, `.acc-header`, `.acc-content`, `.acc-row-item`).
  - **Hierarki Lokasi Kampus:** Gedung → Lantai → Ruangan (Ruangan tampil sebagai baris kompak beserta status, jumlah barang aktif, dan tombol aksi).
  - **Hierarki Kategori Fasilitas:** Kategori → Jenis Fasilitas (Jenis fasilitas tampil sebagai baris kompak beserta tombol aksi).
  - Accordion dalam **kondisi awal tertutup (collapsed)** ketika halaman pertama kali dimuat.
  - Sederhanakan form Jenis Fasilitas dengan menghapus input field Ikon Material Symbols (backend secara otomatis menangani ikon bawaan `build`).
  - Hapus tampilan ikon dari baris daftar Jenis Fasilitas untuk keterbacaan antarmuka yang bersih.
  - **Pengujian Browser:**
    - Lokasi Kampus: 8/8 PASS (Navigasi Gedung/Lantai/Ruangan, Status, Aksi CRUD, Kondisi awal tertutup).
    - Kategori Fasilitas: 9/9 PASS (Navigasi Kategori/Jenis Fasilitas, Status, Form Jenis Fasilitas tanpa field Ikon, Daftar tanpa Ikon, Aksi CRUD, Kondisi awal tertutup).
    - Total: **17/17 skenario PASS**, tanpa temuan.
- **Fase 2: Manajemen Pengguna (Backend & Code Review):** Selesai.
  - CREATE Mahasiswa & Petugas (`store_user`).
  - UPDATE profil Mahasiswa & Petugas (`update_user` — nama, email, NIM/NIP, no_hp; tanpa password/role/status).
  - Aktivasi & Penonaktifan akun (`activate_user`, `deactivate_user`) dengan batasan: hanya Mahasiswa/Petugas, Admin tidak bisa nonaktifkan diri sendiri.
  - Validasi ketat: `postString()` menolak array/objek, trim kondisional (password `trim=false`), UTF-8 validation (`isValidUtf8`, `utf8Strlen`), panjang kolom sesuai schema (nama 100, email 120, nim_nip 20, no_hp 20).
  - Penanganan duplikasi email & NIM/NIP via `translateDuplicate` → `RuntimeException` user-friendly.
  - Role fallback lazy: baca `role` dulu, fallback ke `nama_role` jika kosong.
  - `updateManagedProfile()` mengembalikan `bool`; controller menangkap `false` → flash error.
  - CSRF & redirect aman: `return_to` divalidasi allowlist 5 halaman sebelum CSRF check; gagal CSRF redirect aman.
- **Fase 3: Manajemen Pengguna — Integrasi Frontend (Data Mahasiswa & Data Petugas):**
  - Halaman `pages/admin/data-mahasiswa.php` & `pages/admin/data-petugas.php` terhubung ke database via `UserModel::getByRole()`.
  - Pencarian (GET `search`) & filter status (GET `status`) berfungsi; parameter divalidasi & pertahankan filter via `http_build_query` dengan callback eksplisit mempertahankan string `"0"`.
  - Form CREATE & UPDATE (inline split layout, konsisten `lokasi.php`/`kategori.php`): field lengkap, CSRF, `return_to`, hidden `role` (Mahasiswa/Petugas), password hanya CREATE.
  - Aktivasi/Nonaktifkan via form POST + CSRF + `return_to` + dialog konfirmasi (existing JS).
  - Flash message ditampilkan via `Helper::allFlash()` + escape dengan fallback tipe aman (`$rawFlashType = $flash['type'] ?? 'info'`).
  - Validasi GET: `search` string trim, `status` dalam `STATUS_AKUN_LIST`, `edit` validasi int positif + pembatasan role.
  - **Pengujian Browser (terkonfirmasi):**
    - CREATE Mahasiswa: **PASS**
    - CREATE Petugas: **PASS**
    - UPDATE Mahasiswa: **PASS**
    - UPDATE Petugas: **PASS**
    - Persistensi data setelah refresh: **PASS**
    - Flash success (CREATE/UPDATE): **PASS**
    - Flash error (validasi/duplikat): **PASS**
    - Search Mahasiswa dan Petugas: **PASS**
    - Filter status: **PASS**
    - Pencarian dengan keyword `"0"` pada Data Mahasiswa: **PASS**
    - Pencarian dengan keyword `"0"` pada Data Petugas: **PASS**
    - Keyword `"0"` tetap dipertahankan ketika filter Semua, Aktif, dan Nonaktif dipilih: **PASS**
    - Parameter search dan status tetap dipertahankan dengan benar pada URL: **PASS**
    - CSRF token valid: **PASS**
    - CSRF token palsu (`invalid-token-test`): **PASS** (ditolak, flash error, redirect aman)
    - CSRF token tidak disertakan: **PASS** (ditolak, flash error, redirect aman)
    - CSRF token kosong: **PASS** (ditolak, flash error, redirect aman)
    - CSRF token array (`csrf_token[]=array-token-test`): **PASS** (ditolak, flash error "Token CSRF tidak valid.", redirect ke daftar mahasiswa, data ID 4 tidak berubah)
    - RBAC tanpa login: **PASS** (redirect login + flash error)
    - RBAC sebagai Mahasiswa: **PASS** (redirect dashboard Mahasiswa + flash error)
    - RBAC sebagai Petugas: **PASS** (redirect dashboard Petugas + flash error)
    - Edit menggunakan ID Admin: **PASS** (pesan penolakan "Hanya akun Mahasiswa atau Petugas yang dapat dikelola.")
    - Aktivasi dan penonaktifan akun Mahasiswa/Petugas: **PASS**
  - **Rekapitulasi pengujian CSRF (seluruh skenario PASS):**
    | Skenario | Status |
    | --- | --- |
    | Token CSRF valid | PASS |
    | Token CSRF tidak valid | PASS |
    | Token CSRF tidak disertakan | PASS |
    | Token CSRF kosong | PASS |
    | Token CSRF berbentuk array | PASS |

- **Modul Admin — Slice 1: Manajemen Laporan (Daftar Laporan Read-Only):**
  - Implementasi halaman `pages/admin/manajemen-laporan.php` dinamis menggunakan `ReportModel`.
  - Integrasi `ReportModel::all()` dan `countAll()` untuk penyajian data laporan dari database.
  - Fitur pencarian server-side (mendukung keyword `"0"` dan penanganan input non-scalar/array secara aman di `ReportModel::buildWhere()`).
  - Filter status laporan lengkap (Semua, Menunggu, Diverifikasi, Diproses, Selesai, Ditolak).
  - Pagination 10 data per halaman dengan normalisasi parameter URL (hanya membawa `q`, `status`, dan `page`).
  - Keamanan: Validasi ketat parameter `GET`, allowlist mapping class badge status menggunakan konstanta, dan escaping output via `Helper::e()`.
  - **Pengujian Browser (terkonfirmasi):**
    - Data dari database tampil: **PASS**
    - Pencarian laporan: **PASS**
    - Filter status (Semua, Menunggu, Diverifikasi, Diproses, Selesai, Ditolak): **PASS**
    - Pagination satu halaman: **PASS**
    - Hasil pencarian kosong: **PASS**
    - Pagination multi-halaman: **Belum diuji** (database hanya berisi 1 laporan)
    - Pencarian keyword `"0"` melalui browser: **Belum dikonfirmasi**
  - **Pemeriksaan Sintaks & Keamanan:**
    - PHP syntax check `manajemen-laporan.php`: **PASS**
    - PHP syntax check `ReportModel.php`: **PASS**

- **Modul Admin — Slice 2: Detail Laporan dan Aksi Admin:**
  - Halaman detail laporan (`pages/admin/detail-laporan.php`) menampilkan data laporan, informasi pelapor (`nim_pelapor`), foto bukti, dan riwayat perubahan status.
  - Admin dapat melakukan override status ke semua nilai dalam `STATUS_LAPORAN_LIST` (tidak terbatas `STATUS_LAPORAN_FLOW`).
  - Pemilihan status yang sama tidak memicu perubahan maupun penulisan riwayat baru (early return).
  - Status "Ditolak" mewajibkan catatan (validasi server-side dan client-side).
  - Penugasan dan penghapusan penugasan Petugas melalui form Assign Petugas terpisah dengan fallback redirect aman jika laporan tidak ditemukan.
  - Validasi ID laporan, RBAC Admin, CSRF, dan perlindungan open redirect: **PASS**.
  - Redirect pasca-aksi kembali ke halaman detail dengan `BASE_URL` yang benar: **PASS**.
  - **Pengujian Browser (7 skenario):** **PASS**.
  - Pemeriksaan sintaks: `node --check assets/js/pages/admin/detail-laporan.js` **PASS**, PHP syntax check `AdminController.php` dan `detail-laporan.php` **PASS**.

- **Modul Admin — Dashboard Admin Dinamis:**
  - Dashboard (`pages/admin/dashboard.php`) menampilkan statistik laporan, distribusi status, laporan per kategori, dan laporan terbaru dari database.
  - Pengambilan data melalui `AdminController::getDashboardData()` sebagai pemanggilan model melalui controller (sesuai pola MVC).
  - Statistik laporan menggunakan `ReportModel::statsSummary()`, `statsByCategory()`, dan `latest(5)`.
  - Total Mahasiswa dan Petugas diperoleh via `UserModel::countByRole()`.
  - Grafik status dan kategori menggunakan data database dengan bar-width dinamis (`data-w` attribute).
  - Tabel laporan terbaru menampilkan maksimal 5 laporan beserta tautan detail dengan ID yang benar.
  - Semua output dinamis di-escape menggunakan `Helper::e()`.
  - Menggunakan pola CSS `.bar-fill[data-w]` dan JavaScript animasi yang sudah ada di `app.js`.
  - **Pengujian Browser (8 skenario):**
    - Statistik total laporan, Menunggu, Diproses, Selesai: **PASS**
    - Grafik status dengan proporsi yang benar: **PASS**
    - Grafik kategori laporan: **PASS**
    - Tabel laporan terbaru dengan data database: **PASS**
    - Link detail laporan dengan ID yang benar: **PASS**
    - Akses tidak otorisasi (Mahasiswa/Petugas): **PASS**
    - Responsivitas desktop (grid 4 kolom → 2 kolom): **PASS**
    - Responsivitas mobile (statistik 2 kolom): **PASS**
  - Pemeriksaan sintaks: PHP syntax check `dashboard.php` dan `AdminController.php` **PASS**.

- **Modul Admin — Slice 1: READ-ONLY Pemantauan Inventaris (Data Barang):**
  - Halaman `pages/admin/data-barang.php` menampilkan tabel kode barang, nama barang, kategori, jenis fasilitas, kondisi, lokasi (gedung/ruangan), dan status (Aktif/Nonaktif).
  - Pencarian server-side mencakup kode barang, nama barang, jenis fasilitas, gedung, dan ruangan.
  - Filter kategori, kondisi, serta status aktif/nonaktif yang dapat dikombinasikan dengan tombol **Terapkan Filter**.
  - Tombol **Reset** mengembalikan seluruh data ke kondisi awal semua filter bersih.
  - Pagination server-side 10 data per halaman dengan normalisasi parameter URL.
  - Perbaikan query `countAll()` dan konsistensi filter status di `FacilityItemModel.php`.
  - Perbaikan penerjemahan status dropdown: Semua (`''`), Aktif (`'1'`), Nonaktif (`'0'`).
  - Perbaikan warning **Undefined array key "id_kategori"** dengan menggunakan variabel `$selectedCategory` untuk semua akses view.
  - Keamanan: RBAC Admin, PDO Prepared Statements, dan output escaping via `Helper::e()`.
  - UI mengikuti design system SIPERUSAK dengan tombol `btn btn-primary` dan `filter-btn`, serta spacing `flex-between`.
  - **Pengujian Browser:**
    - Pencarian (kunci/kata kunci): **PASS**
    - Filter status Semua, Aktif, Nonaktif: **PASS**
    - Filter kategori: **PASS**
    - Filter kondisi: **PASS**
    - Kombinasi filter (kategori + kondisi, pencarian + status, dll.): **PASS**
    - Tombol Reset: **PASS**
    - Tampilan 6 data dengan pagination: **PASS** (database berisi 6 barang)
    - Pagination alignment angka: **PASS**
    - Filter + pagination bersamaan: **PASS**
    - Responsivitas tabel dan pagination: **PASS**
  - **Pemeriksaan Tabel & UI:**
    - Spasi card-head ke table-wrap: **PASS** (gap 16px)
    - Padding tabel 14/18px: **PASS**
    - Hover row animasi: **PASS**
    - Aksi edit pada setiap baris: **PASS**
    - Badge status aktif/nonaktif: **PASS**
  - **Pemeriksaan Sintaks:**
    - PHP syntax check `data-barang.php`: **PASS**

- **Modul Admin — Slice 2: CRUD Barang Fasilitas (Create & Update):**
  - Backend: Implementasi `storeItem()` dan `updateItem()` di `AdminController.php` lengkap dengan validasi relasi kategori-jenis, unik kode barang, panjang input (kode max 20 karakter, nama label max 120 karakter), kondisi valid dari `KONDISI_LIST`, dan user feedback yang jelas. Allowlist `return_to` pada `handle()` kini juga memuat `/pages/admin/tambah-barang.php`.
  - **UI diperbarui: Tambah & Edit Barang kini halaman sendiri, bukan modal.** `dialog` `modal-tambah-barang` dan `modal-edit-barang` beserta JavaScript yang hanya melayani modal tersebut dihapus dari `pages/admin/data-barang.php`; **dialog konfirmasi umum tetap dipertahankan**. Tombol edit per baris menjadi tautan ke `edit-barang.php?id=…`.
    - `pages/admin/tambah-barang.php` — form tambah standalone (layout `head.php`, `div.app`, `$dataPage='form-barang'`, `$activeMenu='data-barang'`), aksi `store_item` + `return_to`; isian gagal validasi dipertahankan via sesi `admin_item_old`.
    - `pages/admin/edit-barang.php?id=…` — form edit standalone (layout sama), aksi `update_item`, field lengkap sama seperti modal sebelumnya (kode barang, nama, kategori, jenis fasilitas, kondisi, lokasi). Data diisi dari database via `FacilityItemModel::find()`; id tidak valid atau tidak ditemukan → flash error + kembali ke `data-barang.php`.
    - Kartu **Riwayat Laporan Barang** pada halaman edit: data asli `ReportModel::all(['id_barang' => …, 'limit' => 5])`, maksimal 5 baris, teks "Belum ada laporan untuk barang ini." bila kosong, dan tautan detail ke `pages/admin/detail-laporan.php?id=…` (halaman admin).
    - Perilaku `updateItem()`: **sukses** → redirect `data-barang.php` + flash sukses; **gagal validasi** → tetap di `edit-barang.php?id=…` dengan isian dipertahankan via sesi `admin_item_edit_old`.
  - **Dropdown kategori → jenis dipusatkan pada `assets/js/form-cascade.js`**, dipakai bersama halaman tambah (`f-kategori` → `f-jenis`) dan edit (`e-kategori` → `e-jenis-fasilitas`), menghapus duplikasi kode inline; data opsi disuplai lewat `window.typesByCategory`.
  - Status aktif tidak dapat dimanipulasi oleh admin (hardcoded `1` pada create, tidak ada field status pada update).
  - Keamanan: CSRF token via `Helper::csrfField()`, escaping output dengan `Helper::e()`, JSON encoding aman (`JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`), serta guard `Auth::guard(['Admin'])` pada kedua halaman.
  - **Pengujian otomatis (kode saat ini) — 32/32 PASS + 2 subproses redirect.** Dijalankan langsung pada kode sekarang terhadap MySQL `pelaporan_fasilitas` nyata memakai skrip ad-hoc (bukan harness repo; folder `tests/` **tidak ikut di repo**): simpan valid (DB terupdate, redirect `data-barang.php`, sesi isian dibersihkan); kode duplikat ditolak + DB tidak berubah + redirect balik ke halaman edit; id ngawur/tidak ada ditolak dengan flash "ID barang tidak valid"/"Barang tidak ditemukan" + kembali ke `data-barang.php`; render form terisi dari DB (kode/kategori/jenis/kondisi/lokasi) + riwayat maksimal 5 + tautan detail admin; isian lama bertahan saat gagal; `data-barang.php` tetap menampilkan tabel/filter, tautan edit baru, modal-edit hilang, dialog konfirmasi tetap. `php -l` (4 file) dan `node --check assets/js/form-cascade.js` bersih. Data uji dikembalikan ke nilai semula setelah pengujian.
  - **Pengujian browser manual (XAMPP) halaman Tambah/Edit Barang admin standalone: BELUM dijalankan / menunggu konfirmasi pengguna** (termasuk responsivitas mobile). Tidak dicatat sebagai PASS.
  - **Catatan historis — pengujian versi modal (sudah digantikan):** daftar berikut berlaku untuk implementasi **modal** yang kini dihapus, dipertahankan sebagai riwayat. Validasi backend (`storeItem`/`updateItem`), CSRF, escaping, dan JSON encoding tetap relevan untuk versi sekarang.
  - **Pengujian Browser (versi modal, sebelumnya):**
    - Tambah Barang sukses dengan data valid: **PASS**
    - Validasi duplikat kode barang: **PASS**
    - Validasi panjang input (kode max 20/karakter, nama max 120): **PASS**
    - Edit Barang memuat data yang benar: **PASS**
    - Update Barang berhasil: **PASS**
    - CSRF proteksi pada form: **PASS**
    - Modal Tambah/Edit menampilkan data yang benar: **PASS**
    - Dropdown kategori → jenis dinamis: **PASS**
    - Status aktif tidak dapat dimanipulasi: **PASS** (hardcoded)
  - **Pemeriksaan Keamanan (berlaku saat ini):**
    - RBAC: `Auth::guard(['Admin'])` pada `tambah-barang.php` & `edit-barang.php`: **PASS**
    - CSRF: `Helper::requireCsrf()` di AdminController::handle(): **PASS**
    - XSS escaping: `Helper::e()` untuk semua output: **PASS**
    - JSON encoding aman: **PASS**
  - **Pemeriksaan Sintaks (kode saat ini):**
    - PHP syntax check `data-barang.php`, `tambah-barang.php`, `edit-barang.php`, `AdminController.php`: **PASS**

- **Modul Mahasiswa — Integrasi Data Real (`ReportModel` & `FacilityItemModel`):**
  - **`pages/mahasiswa/daftar-fasilitas.php`:** kartu fasilitas dibaca dari `FacilityItemModel::catalog()` (view `v_fasilitas` — hanya barang, jenis, dan kategori aktif); chip kategori dari `MasterDataModel::allCategories(true)`; pencarian dan filter chip tetap client-side (`app.js` `data-filter-scope`); penghitung "Menampilkan X dari Y" memakai jumlah data nyata (tanpa tombol halaman palsu); tautan **Laporkan** membawa `?kode=`.
  - **`pages/mahasiswa/buat-laporan.php`:** dropdown Jenis Fasilitas, Lokasi, dan Barang diisi dari `FacilityItemModel::options()`; JavaScript `assets/js/pages/mahasiswa/buat-laporan.js` (ditulis ulang, sebelumnya usang dan tidak direferensikan) mengatur filter barang per jenis, auto-isi lokasi + panel Ringkasan Barang, dan praseleksi barang dari `?kode=`. Pada tahap ini tombol **Kirim Laporan** masih dinonaktifkan; pengaktifannya bersama integrasi Uploader foto dicatat pada entri integrasi Uploader di bawah.
  - **`pages/mahasiswa/riwayat-laporan.php`:** daftar laporan selalu difilter `id_pelapor` = user login; pencarian (`q`), filter status, dan pagination 10/halaman server-side mengikuti pola `manajemen-laporan.php`; flash message ditampilkan (untuk hasil redirect dari halaman detail).
  - **`pages/mahasiswa/detail-laporan.php`:** data dari `ReportModel::find()` dengan **pembatasan kepemilikan** (laporan hanya tampil bila `id_pelapor` sama dengan user login, selain itu redirect ke riwayat); foto via `photos()`, timeline via `history()`, dan "Catatan Petugas" diambil dari entri riwayat terakhir ber-`catatan` oleh petugas.
  - **`pages/mahasiswa/dashboard.php`:** tabel **Laporan Terbaru** dari `ReportModel::all(['id_pelapor' => …, 'limit' => 5, 'sort' => 'terbaru'])` beserta link detail ber-ID. **Kartu statistik (Total/Menunggu/Diproses/Selesai) masih statis pada tahap ini** — pengaktifannya dicatat pada entri Dashboard Statistik Dinamis di bawah.
  - **`app/models/FacilityItemModel::options()`:** ditambahkan kondisi `t.status_aktif = 1` dan `c.status_aktif = 1` (join `categories`) agar pilihan dropdown konsisten dengan `v_fasilitas`. Method ini sebelumnya tidak dipakai halaman mana pun; satu-satunya pemanggil kini halaman Buat Laporan.
  - **`assets/js/data/facilities.js`:** hasil audit — file tersebut **tidak direferensikan halaman mana pun** (hanya oleh `assets/js/pages/home.js`, yang juga tidak dimuat halaman PHP mana pun). Data statis yang sebenarnya dipakai mahasiswa berupa hard-coded di view PHP dan sudah diganti dengan data database. File legacy dibiarkan apa adanya (belum dihapus, menunggu keputusan review).
  - **Pemeriksaan otomatis:**
    - PHP syntax check (`php -l`) seluruh file PHP di repo: **PASS**
    - `node --check` seluruh file `assets/js/**/*.js`: **PASS**
    - Harness integrasi level model (kode model asli dijalankan terhadap skema SQLite ekuivalen `schema.sql`, termasuk view `v_fasilitas`/`v_laporan_detail`): **24/24 skenario PASS** — cakupan: filter katalog aktif, `options()`, isolasi `id_pelapor`, search/status/pagination riwayat, `find()` + kepemilikan, `history()`, `photos()`, data dashboard terbaru.
    - Pemeriksaan statis RBAC: `Auth::guard([ROLE_MAHASISWA])` ada di seluruh halaman mahasiswa; tidak ada SQL di view.
  - **Pengujian Browser Manual di XAMPP (dikonfirmasi pengguna):**
    - Daftar Fasilitas: **PASS**
    - Riwayat Laporan: **PASS**
    - Detail Laporan dan pembatasan kepemilikan: **PASS**
    - Dashboard Mahasiswa (tampilan & tabel Laporan Terbaru): **PASS**
    - Dropdown fasilitas dan lokasi otomatis: **PASS**
    - Praseleksi fasilitas melalui parameter `?kode=`: **PASS**
  - Catatan: seluruh pengujian manual di atas dilakukan pada lingkungan MySQL/XAMPP sesungguhnya dan dikonfirmasi PASS oleh pengguna; pemeriksaan otomatis di atas tetap berlaku sebagai bukti regresi.

- **Modul Mahasiswa — Integrasi Uploader Foto Bukti + Pengiriman Laporan End-to-End:**
  - **`app/controllers/ReportController.php` (baru):** handler POST tunggal `store_report` — guard `Auth::guard([ROLE_MAHASISWA])`, deteksi body melebihi `post_max_size` (POST/FILES kosong + `CONTENT_LENGTH > 0`), validasi CSRF (guard `is_string` lalu `Helper::verifyCsrf` — tanpa risiko TypeError ala `ProfileController`), dispatch `match` aksi, catch bertipe (PDOException → log + pesan generik; InvalidArgumentException/RuntimeException → pesan asli; Throwable → log + pesan generik), lalu Post/Redirect/Get: `riwayat-laporan.php` pada sukses, `buat-laporan.php` untuk semua hasil lain, dengan `Helper::flash(..., 'error'|'success')` (type eksplisit agar render `.note` sesuai warna design token).
  - **`pages/mahasiswa/buat-laporan.php`:** POST diproses lewat controller sebelum output; form `method="post" enctype="multipart/form-data"` + `Helper::csrfField()` + hidden `action=store_report` + hidden `id_barang` (diisi JS); blok flash; node error `#deskripsi-error`/`#foto-error` mengikuti pola design system `.field-error` + `.field.has-error`; hint dan `accept` diturunkan dari `ALLOWED_IMAGE_MIME` (**JPG, PNG, WEBP** — hint lama "JPG atau PNG" ternyata usang) dan `MAX_PHOTO_SIZE` (**5 MB**).
  - **`assets/js/pages/mahasiswa/buat-laporan.js`:** logika dropdown Jenis/Lokasi/Barang + Ringkasan + praseleksi `?kode=` dipertahankan; ditambah: validasi klien MIME/ukuran dari atribut data konfigurasi PHP, preview per foto (nama ellipsis + ukuran MB/KB + tombol hapus `.icon-btn`), sinkronisasi `input.files` via `DataTransfer` agar selalu sama dengan preview (file ditolak/duplikat ikut terbuang dari input), drag & drop dengan kelas `.drag`, keyboard Enter/Space, sinkron hidden `id_barang` pada setiap perubahan pilihan, dan handler submit yang memvalidasi deskripsi + minimal 1 foto dari `input.files` (ground truth) — tombol **Kirim Laporan** baru dinonaktifkan + "Mengirim..." setelah validasi lolos; validasi tidak pernah dilepas untuk membuat submit berhasil.
  - **`app/core/Uploader.php`:** perbaikan `storeMany()` — bila ada file yang gagal di tengah iterasi, file yang sudah tersimpan pada pemanggilan itu ikut dihapus kembali (anti artefak yatim).
  - **`uploads/reports/.htaccess`:** tetap `php_flag engine off` + `<FilesMatch>` `Require all denied` untuk `.php*|.pht|.phar|.cgi|.pl|.py|.rb|.sh|.exe|.bat|.cmd` (defense in depth; validasi Uploader tetap lapisan utama).
  - **Alur server (urutan penting):** validasi deskripsi (trim, non-empty, UTF-8, ≤65.535 byte) → `id_barang` string/positif → `findFromCatalog()` (harus ada di `v_fasilitas` aktif: barang + jenis + kategori) dan `find()` (`status_aktif = 1`) → `id_lokasi` diambil dari database (input `lokasi`/`jenis` dari klien diabaikan — anti manipulasi ID) → `Uploader::storeMany()` (wajib ≥1 file; MIME asli via finfo + `getimagesize`; ekstensi diturunkan dari MIME; nama `rpt_…` acak aman path; ukuran ≤5 MB) → `ReportModel::create()` dalam transaksi (laporan + relasi `report_photos` + riwayat awal); bila transaksi gagal, file yang sudah tersimpan dihapus dulu, lalu exception dilempar. Tidak ada SQL di luar Model.
  - **Pemeriksaan otomatis:**
    - PHP syntax check seluruh file PHP di repo: **PASS**; `node --check` seluruh `assets/js/**/*.js`: **PASS**.
    - Harness integrasi baru (skema SQLite identik `schema.sql` termasuk FK + view; memanggil kode asli `ReportModel`/`Uploader`/`ReportController` via refleksi): **56/56 PASS** — cakupan: create laporan + 2 foto + riwayat awal (kode `LPR-…`, status `Menunggu`), `photos()`, penolakan deskripsi/prioritas, rollback FK tanpa sisa baris, 22 kasus validasi `storeReport` (user tanpa id; deskripsi kosong/array/65.536 byte/UTF-8 rusak; `id_barang` hilang/array/0/tidak ada/nonaktif/jenis nonaktif/kategori nonaktif; `$_FILES` hilang/tanpa file/partial/tanpa struktur; validasi lolos sampai penyimpanan; >5 MB; 0 byte; `tmp_name` kosong; teks berkedok `.jpg`), CSRF round-trip + flash key/type, 13 pemeriksaan statis sumber (RBAC, CSRF, tanpa SQL di controller, enctype/csrf/action, konstanta hint, `.htaccess`, JS).
    - Harness model lama (regresi setelah perubahan): **24/24 PASS**.
    - Uji upload HTTP sungguhan (server `php-wasm -S`, multipart via `curl`, 6 skenario): **6/6 PASS** — PNG valid tersimpan; teks berkedok `.jpg` ditolak (finfo); campuran valid+rusak gagal **tanpa file tersisa** (cleanup `storeMany` terbukti); PNG bernama `spoof.jpg` tersimpan sebagai `.png` (ekstensi mengikuti MIME); tanpa file → daftar kosong; file 6 MB ditolak `upload_max_filesize`.
    - Uji JS dengan jsdom (38 skenario): **38/38 PASS** — praseleksi `?kode=`, filter jenis + sinkron hidden `id_barang`, auto-lokasi/ringkasan, preview + hapus per foto, tolak MIME/ukuran, drag & drop, pemblokiran submit tanpa foto/tanpa deskripsi/file rusak terselip, submit valid → tombol nonaktif "Mengirim...".
  - **Pengujian Browser Manual di XAMPP (dikonfirmasi pengguna):**
    - Upload foto JPG, PNG, WEBP, preview, dan penghapusan preview: **PASS**
    - Pengiriman laporan dan penyimpanan foto: **PASS**
    - Keamanan: CSRF, RBAC, manipulasi ID barang, dan file upload: **PASS**
    - Proteksi folder upload Apache XAMPP (`.htaccess`): **PASS**
  - Catatan: pengujian manual di atas dilakukan pada lingkungan MySQL/XAMPP sesungguhnya dan dikonfirmasi PASS oleh pengguna; pemeriksaan otomatis di atas tetap berlaku sebagai bukti regresi. Skenario kegagalan database (rollback transaksi + pembersihan file) belum diuji manual pada MySQL, namun tercakup harness otomatis (rollback FK tanpa sisa baris).

- **Modul Mahasiswa — Dashboard Statistik Dinamis:**
  - **`app/models/ReportModel::statsSummaryByPelapor(int $idPelapor)` (baru):** agregasi dalam **satu query prepared statement** pada tabel `reports` dengan `WHERE id_pelapor = :id_pelapor` — `COUNT(*)` untuk total, plus `COUNT(CASE WHEN status_laporan = :… THEN 1 END)` per status (Menunggu, Diverifikasi, Diproses, Selesai, Ditolak) memakai konstanta `STATUS_LAPORAN_*`. Berbeda dengan `statsSummary()`/`statsByStatus()` yang bersifat global tanpa pelapor, method ini secara struktural tidak dapat menampilkan hitungan mahasiswa lain. `COUNT(CASE …)` tidak pernah NULL — pelapor tanpa laporan mendapat 0 pada seluruh angka; `id_pelapor < 1` ditolak `InvalidArgumentException`.
  - **`pages/mahasiswa/dashboard.php`:** keempat kartu statistik (**Total Laporan, Laporan Menunggu, Laporan Diproses, Laporan Selesai**) sebelumnya hard-coded (12/2/3/7) kini dirender dari `$stats` via `number_format` (pola yang sama dengan Dashboard Admin); id pelapor tetap diambil dari `Auth::guard` (`$currentUser['id_user']`), bukan parameter GET/POST; markup kartu, ikon, class `.card.stat`, token desain, tabel **Laporan Terbaru**, dan link detail tidak diubah. Total hanya 2 query per render (agregasi + laporan terbaru).
  - **Pemeriksaan otomatis:**
    - PHP syntax check seluruh file PHP di repo: **PASS**; `node --check` seluruh `assets/js/**/*.js`: **PASS**.
    - Harness dashboard baru (skema SQLite identik `schema.sql` + FK): **29/29 PASS** — cakupan: keempat angka vs hitungan database (A1–A4), Diverifikasi & Ditolak dihitung terpisah dan tidak masuk kategori lain (A5–A6), total = jumlah lima status tanpa kebocoran (A7), nilai eksplisit mahasiswa A 6/2/1/1 (A8); isolasi antar mahasiswa + jumlah lintas-pelapor tanpa duplikasi (B1–B5); pelapor tanpa laporan → 0/0/0/0 tanpa null + `id_pelapor < 1` ditolak (C1–C7); pemeriksaan statis halaman/model: pemanggilan dengan id login, RBAC utuh, tanpa `$_GET`/`$_POST`, kartu memakai `$stats` + `number_format`, angka statis lama hilang, tabel & link detail tetap ada, `WHERE id_pelapor` prepared statement, konstanta status, dan halaman tidak memakai `statsSummary()` global (D1–D9).
    - Regresi harness model lama: **24/24 PASS** (termasuk skenario tabel Laporan Terbaru terbaru-milik-A).
    - Regresi harness integrasi laporan + uploader: **56/56 PASS**.
  - **Pengujian browser manual (XAMPP): PASS** — angka kartu sesuai data login, tampilan angka 0 untuk mahasiswa tanpa laporan, isolasi antar-akun, responsivitas desktop/mobile, dan tabel Laporan Terbaru dikonfirmasi pengguna bersama regresi (sinkron pada bagian C dan D).

- **Modul Petugas — Verifikasi Laporan (Daftar, Detail, Aksi Verifikasi & Penolakan):**
  - **`app/controllers/PetugasController.php` (baru):** handler POST tunggal untuk dua aksi — `verify_report` (Menunggu → Diverifikasi, catatan opsional) dan `reject_report` (Menunggu → Ditolak, **alasan wajib** sesuai PRD §6.6/§9.2). Alur: guard `Auth::guard([ROLE_PETUGAS])`, deteksi `post_max_size`, CSRF (guard `is_string` → `verifyCsrf`), dispatch `match`, catch bertipe, Post/Redirect/Get + flash type eksplisit. Validasi server-side: ID laporan integer ≥1, laporan ada, **hanya status Menunggu**, **hak akses penugasan** (laporan dengan `id_petugas` tertentu hanya boleh diubah petugas yang bersangkutan; laporan belum ditugaskan dapat diproses petugas mana pun — sesuai PRD §9.2 di mana penugasan awal masih kosong), catatan berbentuk string (array ditolak), UTF-8, ≤65.535 byte.
  - **`app/models/ReportModel::updateStatus()`:** parameter opsional `$expectedStatus` — status saat ini wajib sama dengan nilai yang diharapkan **di dalam transaksi setelah baris terkunci** (mencegah transisi basi/TOCTOU; pemanggil Admin tidak berubah, tetap memakai 5 argumen). Klausa `FOR UPDATE` kini hanya ditambahkan pada driver MySQL (sqlite pada harness uji tidak mendukung sintaksnya); perilaku MySQL tidak berubah. Transaksi + riwayat `report_status_history` tetap seperti semula.
  - **`pages/petugas/daftar-laporan.php` (ditulis ulang dari statis):** data dari `ReportModel::all()`/`countAll()` (view `v_laporan_detail`); kolom Kode Laporan, Barang, Pelapor, Lokasi, Tanggal, **Kondisi**, Status, Aksi; pencarian `q` + filter status + pagination 10/halaman (pola `riwayat-laporan.php`); **default antrean verifikasi `Menunggu`** dengan chip Semua/Menunggu/Diverifikasi/Diproses/Selesai/Ditolak (kemampuan PRD §6.6 tetap ada); empty state khusus "Tidak ada laporan yang perlu diverifikasi saat ini." saat antrean kosong; flash block; seluruh output di-escape; tidak ada SQL di view.
  - **`pages/petugas/detail-laporan.php` (ditulis ulang dari statis):** data nyata dari `find()` + `photos()` + `history()`; ID GET divalidasi (invalid → flash + redirect daftar); petugas dapat melihat seluruh laporan (PRD §6.6); kartu Informasi Laporan (pelapor, NIM, tanggal, kode inventaris, jenis, lokasi, kondisi, **penugasan**, deskripsi), Foto Kerusakan (link + empty state), Riwayat Status (timeline + catatan). **Form Verifikasi Laporan** (CSRF + `id_laporan` + tombol `verify_report`/`reject_report`) hanya tampil bila status Menunggu **dan** laporan tidak ditugaskan kepada petugas lain; selain itu kartu info (ditugaskan kepada X / status tidak memerlukan verifikasi).
  - **`assets/js/pages/petugas/detail-laporan.js` (baru):** alasan wajib hanya saat tombol **Tolak** diklik (verifikasi tetap boleh tanpa catatan — atribut `required` tidak dipakai agar tidak menghalangi verifikasi), umpan balik `.field-error` + `.field.has-error`, anti pengiriman ganda (tanpa men-disable tombol agar nilai `action` tetap terkirim), teks "Memproses...".
  - **Pemeriksaan otomatis:**
    - PHP syntax check seluruh file PHP: **PASS**; `node --check` seluruh JS: **PASS**.
    - Harness verifikasi baru (skema SQLite identik `schema.sql` + FK + view): **44/44 PASS** — model A1–A11 (transisi valid, riwayat status_sebelumnya/status_baru/id_user/catatan, `expectedStatus` basi ditolak tanpa perubahan apa pun, status/user/ID tidak valid, simulasi race), controller B1–B20 (verifikasi laporan belum ditugaskan, penolakan + alasan tersimpan, alasan kosong/array ditolak tanpa perubahan, status non-Menunggu ditolak, **proteksi penugasan dua arah**, petugas pemilik penugasan tetap dapat memproses, ID `abc`/array/999 ditolak + redirect fallback, catatan opsional tersimpan, user tanpa id ditolak), statis C1–C13 (RBAC, default antrean, tanpa SQL di view, CSRF/tombol, escape, tanpa baris statis, controller/JS).
    - Uji JS dengan jsdom (9 skenario): **9/9 PASS** — reject tanpa alasan dicegah + error; reject ber-alasan & verify tanpa alasan dilanjutkan; anti double-submit; error hilang saat mengetik.
    - Regresi: harness model lama **24/24 PASS**, harness integrasi laporan+uploader **56/56 PASS**, harness dashboard statistik **29/29 PASS** (termasuk jalur Admin `updateStatus` 5-argumen).
  - **Belum di luar cakupan tahap ini:** update status Diproses/Selesai, manajemen barang Petugas, Assign Petugas, dan Dashboard Petugas (masih statis).
  - **Pengujian browser manual (XAMPP): PASS** — seluruh skenario daftar, detail, verifikasi, penolakan, hak aksi, keamanan, dan regresi dikonfirmasi pengguna; rincian per kelompok pada entri **"Modul Petugas — Pengujian Manual XAMPP (dikonfirmasi pengguna)"** di bawah.


- **Penugasan Petugas — keputusan visibilitas & penyempurnaan UI (lanjutan modul verifikasi):**
  - **Keputusan final (dipastikan ulang ke PRD):** visibilitas daftar **TETAP sesuai PRD §4.2/§6.6** — seluruh Petugas melihat seluruh laporan masuk; **tanpa filter `id_petugas`** pada query daftar, pencarian, pagination, maupun jumlah laporan. Satu-satunya pembatasan adalah **hak aksi** Verifikasi/Tolak yang divalidasi di server (laporan ditugaskan petugas lain hanya dapat dilihat, tidak diubah; laporan belum ditugaskan boleh diproses petugas mana pun). Halaman detail tetap terbuka bagi semua Petugas via daftar maupun URL langsung (tanpa redirect berbasis penugasan).
  - **`pages/petugas/daftar-laporan.php`:** setiap baris kini menampilkan **badge netral** (`badge nonaktif`, token warna desain yang ada — tanpa CSS baru) pada kolom Status dengan label persis: **"Belum Ditugaskan"**, **"Ditugaskan kepada Anda"**, atau **"Ditugaskan kepada [Nama Petugas]"** (fallback `Petugas #id` bila nama kosong); seluruh output via `Helper::e`. Kolom filter/pagination tidak berubah.
  - **`pages/petugas/detail-laporan.php`:** nilai kv **Penugasan** memakai tiga label yang sama; catatan pada laporan milik petugas lain diperjelas menjadi **"Anda hanya memiliki hak melihat, bukan mengubah status laporan ini — tombol Verifikasi dan Tolak hanya tersedia bagi petugas penerima penugasan."** Tombol aksi tetap tidak dirender tanpa hak (`canVerify`); validasi server tetap penentu.
  - **Pengujian otomatis (harness Petugas dibangun ulang pasca-reset `/tmp`, kini 80 kasus):**
    - **80/80 PASS** — bagian baru **D1–D6**: laporan milik petugas lain tetap terlihat di daftar; `countAll` == `count(all())` untuk filter pencarian & status (pagination konsisten); `find()` tetap mengembalikan data (detail terbuka); setelah `assignPetugas` P1→P2: laporan tetap tampil, **P1 lama terblokir via POST**, **P2 baru dapat memverifikasi**; laporan tanpa penugasan dapat diverifikasi/ditolak petugas mana pun. **C17–C20**: label badge & detail persis spesifikasi, tanpa `'id_petugas' =>` (filter) di view daftar, redirect detail tetap hanya 2 (validasi GET), catatan hak-lihat ada.
    - Regresi Admin/Mahasiswa **36/36 PASS**, jsdom **15/15 PASS**, PHP lint **0 gagal**, `node --check` **0 gagal**.
  - **Pengujian browser manual (XAMPP): PASS** — tampilan badge pada data nyata, visibilitas PRD, dan perubahan penugasan setelah refresh dikonfirmasi pengguna; rincian pada entri **"Modul Petugas — Pengujian Manual XAMPP (dikonfirmasi pengguna)"** di bawah.


- **Modul Petugas — Pengujian Manual XAMPP (dikonfirmasi pengguna):**
  - Seluruh skenario di bawah dijalankan pada lingkungan MySQL/XAMPP sesungguhnya dan **dikonfirmasi PASS oleh pengguna** sebagai finalisasi pengujian Modul Petugas (baseline implementasi `b5fd02e`, `41c0e43`, `06a8cbd`). Pemeriksaan otomatis pada entri sebelumnya tetap berlaku sebagai bukti regresi.
  - **A. Daftar Laporan:**
    - Tampilan dan data database: **PASS**
    - Default Menunggu: **PASS**
    - Search kode dan nama barang: **PASS**
    - Filter status dan kombinasi filter: **PASS**
    - Reset, pagination, dan empty state: **PASS**
  - **B. Penugasan dan Visibilitas:**
    - Semua Petugas dapat melihat seluruh laporan sesuai PRD: **PASS**
    - Badge "Ditugaskan kepada Anda": **PASS**
    - Badge "Ditugaskan kepada [Nama Petugas]": **PASS**
    - Badge "Belum Ditugaskan": **PASS**
    - Perubahan penugasan tercermin setelah refresh: **PASS**
    - Laporan belum ditugaskan terlihat bersama: **PASS**
  - **C. Detail Laporan:**
    - Data pelapor, fasilitas, foto, riwayat, dan catatan: **PASS**
    - Detail laporan Petugas lain dapat dibuka: **PASS**
    - ID tidak valid ditangani dengan benar: **PASS**
  - **D. Verifikasi:**
    - Form hanya tersedia untuk Petugas yang berhak: **PASS**
    - Bug "ID laporan tidak valid" sudah diperbaiki: **PASS**
    - Flash dan redirect: **PASS**
    - Transisi Menunggu → Diverifikasi: **PASS**
    - Riwayat tercatat dan tidak terjadi perubahan ganda setelah refresh: **PASS**
  - **E. Penolakan:**
    - Alasan kosong atau spasi ditolak: **PASS**
    - Alasan valid diterima: **PASS**
    - Transisi Menunggu → Ditolak: **PASS**
    - Alasan dan riwayat tersimpan: **PASS**
  - **F. Hak Aksi dan Transisi:**
    - Petugas lain tidak dapat memverifikasi atau menolak: **PASS**
    - Petugas penerima penugasan dapat memproses: **PASS**
    - Laporan unassigned dapat diproses kedua Petugas: **PASS**
    - Status non-Menunggu tidak dapat diproses ulang: **PASS**
    - ID manipulatif ditolak: **PASS**
    - Double submit ditangani: **PASS**
  - **G. Keamanan:**
    - POST tanpa CSRF dan CSRF palsu ditolak: **PASS**
    - Akses tanpa login ditolak: **PASS**
    - Mahasiswa dan Admin ditolak dari halaman Petugas: **PASS**
    - POST manipulatif tidak mengubah data: **PASS**
  - **H. Regresi:**
    - Admin override status: **PASS**
    - Admin assign/unassign Petugas: **PASS**
    - Mahasiswa riwayat dan detail: **PASS**
    - Foto bukti Mahasiswa: **PASS**
    - Dashboard Statistik Mahasiswa: **PASS**

- **Modul Petugas — Dashboard Dinamis:**
  - **`app/controllers/PetugasController.php`:** static `getDashboardData()` (pola sama dengan `AdminController::getDashboardData`) mengembalikan `stats_summary` (`ReportModel::statsSummary()` — agregasi global satu query GROUP BY), `latest_reports` (`ReportModel::latest(5)` — prepared statement), dan `barang_count` (`FacilityItemModel::countAll()`); total tiga query ringan per render, tanpa SQL di view.
  - **`pages/petugas/dashboard.php` (dari statis → dinamis):** enam kartu sesuai PRD §6.7 — **Total Laporan Masuk, Laporan Menunggu, Laporan Diverifikasi, Laporan Diproses, Laporan Selesai, Total Barang** — dirender dari `$statsSummary`/`$barangCount` via `number_format`; **tanpa kartu Ditolak** (Ditolak tetap ikut terhitung pada Total). Tabel **Laporan Terbaru** (5 baris terbaru, seluruh status, link `detail-laporan.php?id=`, empty state "Belum ada laporan masuk.", `Helper::e()` pada seluruh sel dinamis); grid `.stats` tetap 4 kolom desktop / 2 ≤1200px / 1 ≤760px (kartu keenam turun natural, tanpa hack span agar media query tetap benar); RBAC `Auth::guard(['Petugas'])`, markup/layout/token desain tidak diubah.
  - **Kebijakan visibilitas:** statistik bersifat **global seluruh laporan** — tanpa filter `id_petugas`/`id_pelapor` apa pun (PRD §4.2/§6.6); hak Verifikasi/Tolak tetap per penugasan dan tidak memengaruhi angka dashboard.
  - **Pemeriksaan otomatis:**
    - PHP syntax check seluruh file PHP di repo: **PASS**; `node --check` `assets/js/app.js`: **PASS**.
    - Harness dashboard baru (skema SQLite identik `schema.sql` + view): **29/29 PASS** — cakupan: angka per status vs hitungan database + total = Σ lima status (A1–A7), pengelompokan status tepat pada `statsByStatus` (A8), cakupan lintas-pelapor 6+4 = 10 (A9), `statsSummary()` tanpa filter pelapor/petugas di sumber (A10); database kosong → seluruh angka 0 + `latest(5)` = `[]` + barang 0 (B1–B3); laporan terbaru urutan & kolom untuk tabel (C1–C5); pemeriksaan statis controller & view: tiga kunci + pemanggilan model tanpa SQL mentah, RBAC utuh, enam kartu PRD, angka dari `$statsSummary`/`$barangCount` (angka statis lama hilang), bagian stats tanpa Ditolak, empty state + badge + escape + link detail, tanpa `$_GET`/`$_POST`, link halaman utama tetap (D1–D11).
    - Regresi: harness verifikasi Petugas **80/80 PASS**, harness regresi Admin/Mahasiswa + UI JS **36/36 PASS**, jsdom detail Petugas **15/15 PASS**.
  - **Pengujian browser manual (XAMPP): PASS (dikonfirmasi pengguna).** Angka kartu sesuai data MySQL, tampilan angka saat data kosong, responsivitas desktop/mobile, dan tabel Laporan Terbaru sudah diuji pengguna di XAMPP — **tidak lagi berstatus pending**. *(Catatan historis: pada tahap implementasi entri ini sempat dicatat "BELUM" karena konfirmasi pengguna belum tersedia saat itu; pemeriksaan otomatis di atas tetap berlaku sebagai bukti regresi.)*

- **Modul Petugas — Data Barang (Pagination Server-Side & Penonaktifan Barang):**
  - **Penyebab bug:** `pages/petugas/data-barang.php` sepenuhnya statis — 7 baris hard-coded, tombol halaman 1–3 hanya `<button type="button">` tanpa tautan maupun handler (murni UI), dan tombol Nonaktifkan juga `type="button"` **di luar form**, sehingga handler `button[data-confirm]` di `assets/js/app.js` mengabaikannya (`btn.closest("form")` kosong → return tanpa aksi). Tidak ada request POST, pemrosesan controller, maupun update database — kedua fitur tidak berfungsi secara nyata.
  - **`app/controllers/PetugasController.php`:** aksi baru `deactivate_item` pada `handle()`; tujuan redirect ditentukan **lebih dulu** dari aksi sehingga kegagalan `post_max_size`/CSRF kembali ke `data-barang.php` (alur verifikasi tetap ke daftar/detail seperti semula), guard `Auth::guard([ROLE_PETUGAS])` + `Helper::verifyCsrf` tetap sebelum dispatch. Method `deactivateItem()`: `id_barang` wajib integer ≥1 (array/`abc`/0/-2/`1.5`/hilang ditolak), `find()` → "Barang tidak ditemukan", **idempoten** untuk barang sudah nonaktif (flash `info`, tanpa perubahan), lalu `FacilityItemModel::setStatus($id, false)` — **tanpa penghapusan permanen** (PRD §6.4), diakhiri PRG + flash `success` berisi kode barang. Constructor kini menerima `?FacilityItemModel` opsional (nullable, dibuat lazy) agar aksi laporan yang ada tidak membuka koneksi model barang (harness CLI tetap aman).
  - **`pages/petugas/data-barang.php` (dari statis → dinamis):** POST ditangani sebelum render (pola `detail-laporan.php`); parameter `q`, `kategori` (id_kategori tervalidasi terhadap `MasterDataModel::allCategories(true)` — nilai asing jatuh ke Semua), dan `page` (regex `^[1-9][0-9]*$`, fallback 1, clamp ke totalPages). `FacilityItemModel::countAll($filters)` → `totalPages = max(1, ceil(total/limit))` dengan `limit = 10` → `all(limit, offset = (page-1)*limit)` — **filter `status_aktif=1`**: barang nonaktif keluar dari daftar pengelolaan tetapi tetap tersimpan di database. Pager memakai **tautan link** `?q&kategori&page` (pola `daftar-laporan.php`) sehingga pencarian dan filter **dipertahankan saat berpindah halaman**; empty state ("Belum ada data barang." / "Tidak ada data yang cocok…"), counter "Menampilkan X dari Y barang", blok flash (pola inline `daftar-laporan.php`), seluruh output via `Helper::e`, tanpa SQL di view. Tombol Nonaktifkan kini **form POST nyata** (`Helper::csrfField()` + hidden `action=deactivate_item` + `id_barang`, `type="submit"`) sehingga alur konfirmasi `data-confirm` → dialog → `form.submit()` di `app.js` benar-benar mengirim request. Pencarian & chip kategori dibuat server-side (`data-filter-scope`/`data-chip` client-side dihapus agar tidak mendobel filter halaman). Kolom tabel tetap 6; label kondisi memakai `KONDISI_LIST` (Baik / Rusak Ringan / Rusak Berat).
  - **Pemeriksaan otomatis:** harness baru `/tmp/mh-test/petugas_barang_harness.php`: **55/55 PASS** — cakupan sesuai skenario tugas: (1) halaman pertama/tengah/terakhir via LIMIT/OFFSET + gabungan 25 id unik tanpa duplikat/kebocoran + offset melewati akhir = halaman kosong (A1–A9); (2) pencarian/kategori/kombinasi `countAll` = `count(all)` konsisten (A10–A13); (3) database kosong → count 0 & list `[]` (A14); (4–5) `verifyCsrf` unit: token sesi valid diterima, salah/kosong/null ditolak + wiring statis form (`csrfField`, `action`, `id_barang`) dan urutan `handle()` (guard → CSRF → dispatch, redirect kembali ke `data-barang.php` saat gagal) (C1–C5); (6) RBAC statis: guard `Auth::guard(['Petugas'])` sebelum pembacaan data/POST + view tanpa `$_POST`/SQL mentah (C6–C7, B6–B9 sebagian); (7) aksi via Reflection + SQLite: POST valid → `status_aktif=0` + flash sukses, **query ulang setelah "reload" tetap 0**, baris tidak dihapus (27 tetap), hilang dari daftar aktif, nonaktifkan ulang → info "sudah nonaktif" idempoten, ID invalid/array/hilang/tidak-ada ditolak tanpa merusak data lain, method tanpa `DELETE` (B01–B11); (8) katalog Admin: tanpa aksi `deactivate_item`/`setStatus` barang, `listItems` + pager tetap utuh, RBAC Admin ada, view Petugas tidak menyentuh berkas Admin (E1–E5); plus statis view D1–D15 (regex+clamp halaman, `ceil`, count sebelum list + offset, filter dipertahankan di tautan, loop pager, empty state, counter, sisa UI statis hilang, form submit + dialog konfirmasi, escaping, label kondisi, link Tambah/Edit).
  - **Regresi:** harness verifikasi Petugas **80/80 PASS**, harness regresi Admin/Mahasiswa + UI JS **36/36 PASS**, harness dashboard Petugas **29/29 PASS**, jsdom detail Petugas **15/15 PASS**, PHP lint **0 gagal**, `node --check` **0 gagal**, `git diff --check` bersih.
  - **Review pemisahan MVC (susulan):** pengambilan data (`countAll`/`all`), pembacaan & validasi parameter `q`/`kategori`/`page`, serta perhitungan pagination dipindahkan dari view ke **`PetugasController::getDataBarang()`** (metode statis; parameter model opsional hanya sebagai seam injeksi harness CLI). `pages/petugas/data-barang.php` kini hanya memanggil `getDataBarang()` dan menampilkan ketujuh kunci hasil (`items`, `categories`, `search`, `kategori_id`, `page`, `total`, `total_pages`) — tautan pager, empty state, blok flash, dan form penonaktifan tetap di view. Perilaku pagination, filter, pencarian, flash, dan form tidak berubah; Verifikasi Laporan, Dashboard, Admin, maupun Mahasiswa tidak disentuh. Pengujian disesuaikan: logika halaman kini diuji **dinamis** pada controller (bagian F: halaman default/tengah/terakhir, clamp melewati akhir, `page` tidak valid, `q`+`kategori`+`page` utuh, DB kosong, chip kategori) plus pemeriksaan statis view-only-display (bagian D) dan statis controller (bagian G); total harness **70/70 PASS**. Regresi ulang: verifikasi **80/80**, Admin/Mahasiswa **36/36**, dashboard **29/29**, jsdom **15/15**, PHP lint **0 gagal**, `node --check` **0 gagal**.
  - **Review call site `getDataBarang()` (susulan kedua):** satu-satunya pemanggilan method ada di `pages/petugas/data-barang.php` (baris entry halaman); proyek tidak memiliki router/front-controller (`index.php` hanya beranda, tidak ada `.htaccess` rewrite). Agar **kontroler menyiapkan data sebelum view di-include**, halaman dipecah: entry `pages/petugas/data-barang.php` kini hanya guard RBAC → POST `handle()` → `PetugasController::getDataBarang()` → membuka tujuh kunci (`search`, `kategori_id`, `page`, `total_pages`, `total`, `items`, `categories`) → siapkan flash/label/empty message → `require` **template view baru `app/views/petugas/data-barang.php`** (HTML murni; path layout disesuaikan `../layouts/sidebar.php`/`topbar.php`). Perilaku identik: URL, tautan, redirect POST, guard, CSRF, pagination, filter, pencarian, flash, dan form penonaktifan tidak berubah. Pengujian disesuaikan: D0/D0b (urutan entry guard→POST→getDataBarang→unpack→require view, entry tanpa HTML, template berdoctype), D2a/D2b (tujuh kunci di entry + tujuh variabel lokal di template), C6/C7/E5/G6 meninjau entry dan template; total harness **73/73 PASS**; regresi ulang verifikasi **80/80**, Admin/Mahasiswa **36/36**, dashboard **29/29**, jsdom **15/15**, PHP lint **0 gagal / 42 file**, `node --check` **0 gagal**.
  - **Filter status daftar (Semua/Aktif/Nonaktif) + aksi Aktifkan kembali:** PRD §6.4 hanya mensyaratkan penonaktifan tanpa penghapusan permanen (tanpa larangan reaktivasi); pola filter diambil dari halaman Admin (`in_array($selectedStatus, ['', '0', '1'], true)` → nilai asing jatuh ke Semua). `PetugasController::getDataBarang()` kini membaca `$_GET['status']`; **default `''` (Semua) menampilkan seluruh barang — filter tetap `status_aktif = 1` dihapus**, `'1'`/`'0'` menyaring ke `status_aktif` masing-masing, dan kunci kelapan `'status'` dikembalikan agar tautan pager membawa filter (bersama `q` + `kategori`); pencarian, kategori, dan status saling menggabung pada `countAll`/`all` sehingga pagination dan total mengikuti filter. Entry `pages/petugas/data-barang.php` membuka `$data['status']`; empty state ("Belum ada data barang." vs "Tidak ada data yang cocok…") ikut mempertimbangkan filter status. Template `app/views/petugas/data-barang.php` menambah: baris chip **Status** (Semua/Aktif/Nonaktif, pola chip kategori via field tersembunyi `this.form.status.value`), kolom **Status** ber-badge `Aktif`/`Nonaktif` (empty-row colspan 6→7), dan satu form POST aksi kondisional per baris: aktif → `deactivate_item` (ikon `block`), nonaktif → **`activate_item`** (ikon `check_circle`, confirm "…akan muncul kembali di pilihan laporan mahasiswa") — tetap `Helper::csrfField()` (pola admin data-mahasiswa). Aksi baru `activateItem()` pada `handle()`: dispatch `'activate_item'` + tujuan redirect `['deactivate_item', 'activate_item']`; validasi sama dengan `deactivateItem()` lewat helper baru `loadTargetItem()` (integer ≥1 → "ID barang tidak valid", `find()` → "Barang tidak ditemukan"), **idempoten** ("sudah aktif"), `FacilityItemModel::setStatus($id, true)` — **tanpa penghapusan permanen**. CSS: satu aturan scoped `body[data-page="data-barang"] .filters > form .filter-status` (irama margin-top 11px, mengikuti spacing chips).
  - **Pemeriksaan otomatis (filter status):** harness `petugas_barang_harness.php` diperbarui → **93/93 PASS, 0 FAIL** — bagian baru: F11 (default Semua: id 26/27 nonaktif tampil bersama aktif di halaman 1), F12 (`status=1` → total 25, id 26/27 absen), F13 (`status=0` → total 2, baris 27..26, 1 halaman), F14 (pagination mengikuti filter: `status=1&page=3` → 5 baris id 5..1), F15–F17 (kombinasi status × pencarian × kategori), F18 (status asing → Semua), F19 (status dipertahankan di tautan pager + clamp), B12–B18 (aktivasi id 5 tersimpan di database, idempoten "sudah aktif", tanpa penghapusan permanen, validasi ID/keberadaan sama, `activate_item` terpasang di dispatch tanpa `DELETE`); needle lama disesuaikan (C3/C5/D2a/D2b/D3/D4 colspan-7/D5/F1–F4/F7b/G1/G3/G6 → 8 kunci). Regresi: verifikasi **80/80**, Admin/Mahasiswa **36/36**, dashboard **29/29**, jsdom **15/15**, PHP lint **0 gagal / 43 file**, `node --check` **0 gagal**, `git diff --check` bersih.
  - **Perbaikan tombol Nonaktifkan halaman Edit Barang (temuan XAMPP):** akar masalah — `pages/petugas/edit-barang.php` seluruhnya statis: tidak membaca `$_GET`, tidak memuat model, tidak memproses POST; tombol Nonaktifkan `type="button"` berada di dalam `#item-form` tanpa `method`/`action`/`id_barang`, sehingga alur konfirmasi `app.js` (`btn.closest("form")` → OK → `form.submit()`) mengirim **GET** `edit-barang.php?jenis=…&kode=…` (persis URL yang diuji) dan hanya me-render ulang halaman statis — nol perubahan; atribut `data-redirect`/`data-done` tidak pernah dibaca JS mana pun. Identifikasi juga cacat: tautan Edit di daftar `href="edit-barang.php"` tanpa parameter, dan halaman menampilkan nilai hard-coded AC-002 (bukan `id_barang`). **Perbaikan** (tanpa mekanisme penonaktifan kedua; tanpa perubahan controller, model, `app.js`, CSS, atau skema): (a) entry mengikuti pola `detail-laporan.php` — guard `Auth::guard(['Petugas'])` → POST `handle()` sebelum validasi GET → `$_GET['id']` wajib integer ≥1 (`filter_var`) → `FacilityItemModel::find($id)`; id invalid/tidak ada → flash error + redirect ke `data-barang.php`; nilai form (kode `kode_barang`, nama `nama_label`, jenis, lokasi `gedung, ruangan`, kondisi) diambil dari baris database, dan opsi kondisi diselaraskan ke `KONDISI_LIST` (nilai mock sangat-baik/cukup/buruk dibuang); (b) tombol Nonaktifkan menjadi **form POST terpisah** (`Helper::csrfField()` + `action=deactivate_item` + `id_barang=<?= $idBarang ?>` + `type=submit` + `data-confirm`) yang memakai `deactivateItem()`/`loadTargetItem()`/`setStatus()` yang sudah teruji — tujuan redirect `data-barang.php` + flash PRG; (c) tautan Edit di daftar → `edit-barang.php?id=<?= $idBarang ?>`; (d) `#item-form` ditutup sebelum baris aksi (kartu jadi `<div class="card">`, form memakai `display:contents`) agar **tidak ada form bersarang** (parser HTML mengabaikan `<form>` bersarang — ditemukan saat pengujian jsdom), dan tombol Simpan memakai atribut `form="item-form"` sehingga reload GET tetap membawa `id`.
  - **Pemeriksaan otomatis (edit barang):** harness `petugas_barang_harness.php` + bagian baru H → **104/104 PASS, 0 FAIL** — H1 tautan daftar membawa id; H2 urutan guard → POST → `$_GET['id']` → `find()`; H3 tanpa identitas kode/nama/lokasi dari URL; H4 kontrak form POST + CSRF + `id_barang` dinamis; H5 flash + redirect saat id invalid/tidak ada; H6 tanpa SQL mentah & tanpa aksi ganda; H7 payload form edit → **status 0 tersimpan di database** + baris utuh; H8 id tampil pada filter Semua & Nonaktif, hilang dari Aktif (total 27/3/24); H9 id tidak valid ditolak (`InvalidArgumentException`); H10 RBAC statis entry + handle; H11 reaktivasi id 7 kembali → **regresi Aktifkan Kembali hijau**. jsdom baru `/tmp/jstest/petugas-edit-barang.test.js`: **17/17 PASS, 0 FAIL** — kontrak sumber nyata (E1–E8) + perilaku dialog dengan `app.js` asli: klik → dialog terbuka tanpa submit (D4–D5), **batalkan konfirmasi → tidak ada submit** (D6), konfirmasi → `form.submit()` mengirim POST `edit-barang.php` berisi `action=deactivate_item` + `id_barang` (D7–D9). Regresi penuh: barang **104/104**, verifikasi **80/80**, Admin/Mahasiswa **36/36**, dashboard **29/29**, jsdom detail **15/15**, PHP lint **0 gagal / 43 file**, `node --check` **0 gagal**, `git diff --check` bersih.
  - **Pengujian browser manual XAMPP — Edit Barang Petugas, alur Nonaktifkan: PASS (15 butir, dikonfirmasi pengguna).** *Terpisah dari pemeriksaan otomatis di atas (harness **104/104** & jsdom **17/17** tetap berlaku sebagai bukti otomatis).* Rincian: (1) navigasi Edit Barang dari daftar **PASS**; (2) URL membawa parameter ID barang **PASS**; (3) data yang ditampilkan sesuai dengan barang di database **PASS**; (4) dialog konfirmasi muncul **PASS**; (5) tombol Batal tidak mengubah status barang **PASS**; (6) tombol OK mengirim proses penonaktifan **PASS**; (7) proses POST dan CSRF berjalan sesuai harapan **PASS**; (8) status barang berhasil berubah menjadi `0` di database **PASS**; (9) redirect dan flash notification berhasil **PASS**; (10) badge Nonaktif tampil dengan benar **PASS**; (11) barang muncul pada filter Semua **PASS**; (12) barang muncul pada filter Nonaktif **PASS**; (13) barang tidak muncul pada filter Aktif **PASS**; (14) fitur Aktifkan Kembali tetap berfungsi **PASS**; (15) tidak ditemukan regresi fitur Data Barang **PASS**. **Di luar cakupan uji ini:** tombol **Simpan Perubahan TIDAK dinyatakan berfungsi** — implementasi penyimpanan perubahan barang masih di luar cakupan pekerjaan ini (belum diuji, belum diimplementasikan). **Minor UI (bukan kegagalan fungsionalitas):** posisi tombol Simpan Perubahan dan Nonaktifkan pada halaman Edit Barang masih perlu dirapikan — ditunda ke pekerjaan berikutnya dan tercatat sebagai pending di bagian C.
  - **Pengujian browser manual (XAMPP): PASS (dikonfirmasi pengguna).** Alur Nonaktifkan dari halaman Data Barang **PASS**, alur Edit Barang **PASS** (15 butir di atas), serta sisa skenario yang sebelumnya tercatat pending — pagination nyata >10 data di MySQL (halaman pertama/tengah/terakhir, q + filter tetap tersimpan), status nonaktif terlihat di katalog Admin, CSRF kedaluwarsa di browser, penolakan non-Petugas di browser, dan responsivitas — **sudah diuji pengguna dan tidak lagi berstatus pending**. *(Catatan historis: entri ini sebelumnya ditandai "SEBAGIAN"; hasil pengujian lama di atas tetap valid.)*

- **Modul Petugas — Manajemen Barang Fasilitas (Create & Update):**
  - **Pengujian browser manual XAMPP — Create & Update Barang: PASS (dikonfirmasi pengguna).** Rincian: (1) POST Tambah Barang berhasil menyimpan data ke database **PASS**; (2) Flash message berhasil muncul **PASS**; (3) Redirect menuju halaman Data Barang berhasil **PASS**; (4) Kode barang duplikat berhasil ditolak **PASS**; (5) POST Edit Barang berhasil menyimpan perubahan **PASS**; (6) Record yang berubah tetap menggunakan ID yang sama **PASS**; (7) Tidak menghasilkan record baru **PASS**; (8) Status aktif/nonaktif tetap dipertahankan **PASS**; (9) Flash message dan redirect berhasil **PASS**.
  - **Verifikasi database:** Record baru tersimpan di `facility_items` **PASS**; Perubahan record edit tersimpan pada ID yang sama **PASS**; Kode duplikat tidak menghasilkan record tambahan **PASS**; ENUM kondisi sesuai: `baik`, `ringan`, `berat` **PASS**.

- **Modul Petugas — Update Status Laporan (Diverifikasi → Diproses → Selesai):**
  - **Penyebab/kebutuhan:** alur PRD §7 berhenti di Diverifikasi — Petugas belum punya jalur melanjutkan penanganan; penyelesaian juga wajib memperbarui kondisi barang, dan pembaruan tersebut tidak boleh terpisah dari transaksi status (risiko status Selesai tersimpan sementara kondisi barang gagal).
  - **`app/controllers/PetugasController.php`:** dua aksi POST baru — `start_processing` (Diverifikasi → Diproses, **catatan perkembangan opsional**) dan `complete_report` (Diproses → Selesai, **catatan penyelesaian wajib** + **kondisi barang setelah perbaikan wajib**, divalidasi ulang di server terhadap `KONDISI_LIST`). Keduanya memakai helper yang sudah ada (`actorId()`, `postString()`, `assertValidCatatan()` — UTF-8 valid, ≤65.535 byte) dan mengirim `$expectedStatus` ke model sehingga transisi basi/double submit ditolak. Helper `loadActionableReport()` digeneralisasi: menerima daftar status asal yang diizinkan + pesan error (verifikasi/penolakan tetap hanya `Menunggu`, perilaku lama tidak berubah). Guard `Auth::guard([ROLE_PETUGAS])`, deteksi `post_max_size`, CSRF, dispatch `match`, catch bertipe, Post/Redirect/Get + flash type eksplisit, dan **proteksi penugasan** (laporan milik petugas lain ditolak; laporan tanpa penugasan boleh diproses petugas mana pun; **tanpa auto-assign**) tetap berlaku.
  - **`app/models/ReportModel::updateStatus()`:** parameter ke-7 **opsional** `?string $kondisiBarang = null`. Bila diisi, pembaruan `facility_items.kondisi` dilakukan **di dalam transaksi yang sama** dengan perubahan status, pengisian `selesai_at` (`COALESCE(selesai_at, NOW())`), dan pencatatan `report_status_history` — satu `beginTransaction()` → kunci baris laporan (`FOR UPDATE` khusus MySQL) → cek `$expectedStatus` → `UPDATE reports` → cek keberadaan + `UPDATE facility_items` → `INSERT` riwayat → `commit()`; kegagalan di langkah mana pun memicu `rollBack()`. Nilai kondisi divalidasi terhadap `KONDISI_LIST` sebelum transaksi dan dikirim lewat prepared statement. **Tanpa perubahan skema database** dan **tanpa perubahan call site lama**: Admin tetap memanggil 5 argumen, verifikasi/penolakan Petugas tetap 6 argumen.
  - **`pages/petugas/detail-laporan.php`:** form aksi kini mengikuti status — `Menunggu` (form Verifikasi/Tolak lama, tidak berubah), `Diverifikasi` (form **Tindak Lanjut**: catatan perkembangan opsional + tombol **Mulai Proses**), `Diproses` (form **Penyelesaian**: catatan penyelesaian wajib + dropdown **Kondisi Barang Setelah Perbaikan** dari `KONDISI_LIST` (Baik / Rusak Ringan / Rusak Berat) + tombol **Selesaikan Laporan**), `Selesai`/`Ditolak` (kartu **Status Akhir Laporan**, tanpa tombol perubahan status). Laporan yang ditugaskan kepada petugas lain tetap **view-only**: seluruh form aksi disembunyikan dan catatan hak melihat dipertahankan. Informasi laporan, foto, badge, timeline, dan layout lama tidak diubah; setiap form membawa `Helper::csrfField()` + `id_laporan`.
  - **`assets/js/pages/petugas/detail-laporan.js`:** disusun ulang menjadi tiga inisialisasi independen (`#verify-form`, `#process-form`, `#complete-form`) sehingga halaman tanpa salah satu form tidak lagi menghentikan skrip. Validasi: alasan penolakan wajib (regresi lama), catatan penyelesaian wajib, kondisi barang wajib, mulai proses **tidak** mewajibkan catatan. Error memakai kontrak `.field-error` + `.field.has-error`, anti double-submit tetap tanpa men-disable tombol (nilai `action` ikut terkirim), label "Memproses...".
  - **Pengujian otomatis (lulus seluruhnya — 218 pemeriksaan, 0 gagal):** dijalankan dengan harness baru (skema SQLite ekuivalen `database/schema.sql` termasuk FK, CHECK pengganti ENUM, dan view `v_laporan_detail`/`v_statistik_*`; memanggil **kode asli** `ReportModel`/`FacilityItemModel`/`PetugasController` serta **merender halaman asli** `pages/petugas/detail-laporan.php`):
    - **Model (A1–A33): 33/33 PASS** — Diverifikasi → Diproses & Diproses → Selesai; riwayat mencatat status sebelumnya/baru, id_user, catatan, waktu; `selesai_at` terisi saat Selesai; kondisi barang diperbarui (berat → baik) tanpa menyentuh barang lain; **rollback** saat pencatatan riwayat gagal (status tetap Diproses, `selesai_at` NULL, kondisi tidak berubah, tanpa baris riwayat baru, transaksi tertutup) dan saat pembaruan kondisi gagal (**status Selesai tidak tersimpan**); `expectedStatus` basi ditolak tanpa perubahan data; status terminal (Selesai/Ditolak) tidak dapat diproses ulang; validasi status/kondisi/ID user; parameter baru opsional (kompatibilitas call site lama).
    - **Controller (B1–B49): 55/55 PASS** — transisi sukses + flash/redirect detail; catatan opsional pada mulai proses; catatan penyelesaian kosong/tidak dikirim ditolak; kondisi kosong/array/nilai asing/label UI (`Baik`) ditolak; ketiga nilai `KONDISI_LIST` diterima; status salah & lompat alur ditolak; penugasan petugas lain diblokir sementara petugas penerima & laporan tanpa penugasan dapat diproses (**tanpa auto-assign**); ID `abc`/`0`/`-3`/array/999 ditolak dengan redirect fallback; catatan array/>65.535 byte/UTF-8 rusak ditolak; **manipulasi `status`/`kondisi` dari request diabaikan**; penyelesaian kedua (double submit) ditolak tanpa mengubah data.
    - **`handle()` end-to-end (E1–E12): 29/29 PASS** — role Mahasiswa & belum login ditolak RBAC; POST tanpa token / token palsu / token array ditolak (tanpa perubahan data maupun riwayat); alur penuh `start_processing` & `complete_report` (status, `selesai_at`, kondisi barang, riwayat, flash, header `Location` ke detail laporan); aksi tidak dikenal ditolak; penyelesaian tanpa kondisi ditolak **di server** (bukan hanya JS); IDOR penugasan diblokir; GET diarahkan ke daftar laporan; double submit pada laporan yang sudah Selesai ditolak.
    - **Tampilan (F1–F24): 24/24 PASS** — render halaman asli untuk setiap kombinasi status × penugasan: form yang benar muncul per status, form lain absen, dropdown kondisi berisi tiga opsi + opsi kosong, status terminal tanpa `name="action"`, penugasan petugas lain tanpa form apa pun tetapi detail/foto/timeline tetap tampil, badge/timeline/layout lama utuh.
    - **JavaScript jsdom (G1–J4): 29/29 PASS** — dijalankan pada **HTML hasil render asli** + file JS asli: catatan & kondisi kosong memblokir submit dengan pesan pada `.field-error` dan `.field.has-error`, error hilang saat mengetik/memilih, submit valid diteruskan dengan tombol tetap aktif (`action` terkirim) dan label "Memproses...", anti double-submit; mulai proses tanpa catatan tetap lolos; regresi verifikasi/penolakan utuh; halaman terminal & view-only tidak memicu error skrip.
    - **Regresi (C1–C19): 19/19 PASS** — verifikasi & penolakan lama (termasuk alasan wajib dan proteksi penugasan), Admin override (status + penugasan + `selesai_at`, kondisi barang tidak tersentuh, status mundur mengosongkan `selesai_at`), Dashboard Petugas (statistik bergeser benar, total tetap, laporan terbaru + jumlah barang), Mahasiswa melihat status/kondisi/riwayat terbaru beserta nama & peran, filter daftar laporan, serta `setStatus()`/`updateKondisi()` modul barang.
    - **Lint:** PHP lint (parse check) **43 file, 0 gagal**; `node --check` **11 file JS, 0 gagal**; `git diff --check` **bersih**. Perubahan hanya menyentuh 4 file (controller, model, view detail, JS detail) — modul lain tidak diubah.
    - *Catatan lingkungan:* sandbox tidak memiliki binary PHP native, sehingga seluruh pengujian PHP dijalankan pada runtime PHP 8.2 (WebAssembly) dengan `pdo_sqlite`; kode aplikasi yang diuji tetap kode asli repo dan **tidak** ada kode khusus-uji di dalam aplikasi.
  - **Pengujian browser manual (XAMPP): PENDING** — belum dijalankan; menunggu konfirmasi pengguna pada MySQL/XAMPP untuk: tombol Mulai Proses pada laporan Diverifikasi, form penyelesaian (catatan + dropdown kondisi) pada laporan Diproses, perubahan `kondisi` barang di tabel `facility_items` setelah Selesai, pengisian `selesai_at`, timeline riwayat baru, flash + redirect PRG, laporan terminal tanpa tombol aksi, laporan milik petugas lain view-only, CSRF kedaluwarsa, penolakan non-Petugas, serta responsivitas desktop/mobile.
  - **Di luar cakupan tahap ini (sesuai instruksi): Assign Petugas, auto-assign, upload foto hasil perbaikan, dan perubahan Admin override. Tombol Nonaktifkan/Aktifkan pada Edit Barang sudah berfungsi.

- **Integrasi hasil merge (commit `d80fb27 merge: fitur petugas dan riwayat laporan barang`):**
  - Fitur Petugas dari branch pengembangan digabung ke alur utama: **Update Status Laporan Diverifikasi → Diproses → Selesai** (dengan pembaruan kondisi barang dalam satu transaksi — rincian di entri "Modul Petugas — Update Status Laporan"), **manajemen barang fasilitas Petugas (tambah & edit barang, nonaktif/aktifkan kembali — per `id`)** (rincian di entri "Modul Petugas — Manajemen Barang Fasilitas" dan "Data Barang"), serta **riwayat laporan barang** pada halaman edit. Pengujian otomatis dan pengujian browser Petugas yang sudah dikonfirmasi pengguna tetap berlaku (lihat entri terkait); merge tidak mengubah kontrak Admin/Mahasiswa.

- **Penghapusan statistik contoh pada beranda (`index.php`):**
  - Blok statistik publik yang masih memakai angka contoh/hardcoded (**Total Laporan `1.248`, Menunggu Verifikasi `36`, Sedang Ditangani `58`, Laporan Selesai `1.154`**) beserta tautan navigasi "Statistik" (`#statistik`) dihapus. Angka contoh tidak lagi ditampilkan sebagai data nyata; statistik resmi tetap tersedia di dashboard sesuai role yang sudah dinamis.

## B. Sedang Dikerjakan

*(Belum ada pekerjaan yang sedang dikerjakan.)*

## C. Belum Dikerjakan

### Modul Profil Pengguna (semua role)
- [x] Profil dinamis untuk semua role (Mahasiswa, Petugas, Admin) — **selesai terintegrasi** pada `ProfileController.php` dengan parameter `$role` dan `$redirectUrl` dinamis; halaman `/pages/{role}/profil.php` terhubung ke database via `UserModel::findById()`; fitur update profil (nama, email, no_hp) dan ganti kata sandi sudah berfungsi dengan validasi server-side, CSRF, dan POST/Redirect/Get. Pengujian otomatis: password lama salah ditolak, konfirmasi beda ditolak, password baru berhasil diupdate.<br>
&nbsp;&nbsp;&nbsp;Catatan: Perlu pengujian browser manual untuk memverifikasi alur lengkap pada tiap role (Mahasiswa, Petugas, Admin) di lingkungan XAMPP.

### Modul Mahasiswa
- [x] Integrasi data real (`ReportModel`, `FacilityItemModel`) pada halaman mahasiswa (menggantikan data statis) — **selesai**; pengujian browser manual di XAMPP dikonfirmasi pengguna **PASS** (lihat bagian A).
- [x] Integrasi `Uploader` untuk foto bukti laporan + pengiriman laporan end-to-end — **selesai**; pengujian browser manual di XAMPP dikonfirmasi pengguna **PASS** (lihat bagian A).
- [x] Dashboard statistik dinamis — **selesai; pengujian otomatis lulus dan pengujian browser manual XAMPP dikonfirmasi pengguna PASS, termasuk regresi (lihat bagian A).**

### Modul Petugas
- [x] Verifikasi laporan (Menunggu → Diverifikasi/Ditolak) — **selesai; pengujian otomatis lulus dan pengujian browser manual XAMPP dikonfirmasi pengguna PASS** (lihat bagian A).
- [x] Dashboard dinamis — **selesai; pengujian otomatis lulus dan pengujian browser manual XAMPP dikonfirmasi pengguna PASS** (lihat bagian A).
- [x] Data Barang: pagination server-side & penonaktifkan barang — **selesai; pengujian otomatis lulus dan pengujian browser manual XAMPP dikonfirmasi pengguna PASS** (termasuk alur Nonaktifkan dari Data Barang & Edit Barang 15 butir, pagination >10 data di MySQL, dan status nonaktif pada katalog Admin — lihat bagian A).
- [x] Manajemen barang fasilitas (`FacilityItemModel`) — **selesai; pengujian otomatis lulus dan pengujian browser manual XAMPP dikonfirmasi pengguna PASS** (termasuk Create & Update barang — lihat bagian A).
- [x] Update status laporan (Diverifikasi → Diproses → Selesai) — **selesai pada tahap implementasi; seluruh pengujian otomatis lulus (218 pemeriksaan, 0 gagal — lihat bagian A)**; pengujian browser manual XAMPP sudah **PASS** (dikonfirmasi pengguna — lihat bagian A).
- [x] Assign petugas — **selesai terintegrasi** pada `PetugasController.php` via aksi `assign_petugas` dan `assign_laporan`; halaman `pages/admin/detail-laporan.php` menampilkan dropdown pilih petugas (terkirim via POST dengan CSRF), serta halaman `pages/petugas/detail-laporan.php` menunjukkan status penugasan ("Ditugaskan kepada Anda" / "Ditugaskan kepada [Nama]" / "Belum Ditugaskan"); relasi `id_petugas` pada tabel `reports` sudah terisi; pengujian otomatis: assign berhasil, petugas tidak boleh mengubah laporan yang ditugaskan kepada orang lain (halaman tetap terbuka untuk LIHAT), pembersihan data saat laporan ditolak.

### Infrastruktur & Pengujian
- [ ] Endpoint JSON API (`/api`).
- [ ] Pengujian End-to-End.

## D. Roadmap Pengembangan

1. CRUD Lokasi.
2. Manajemen pengguna (backend selesai, frontend integrasi selesai).
3. Manajemen laporan.
4. Dashboard Admin Dinamis - **Selesai**.
5. Halaman pemantauan Data Barang Admin (READ-ONLY selesai).
6. CRUD Barang Fasilitas Admin (Create & Update) - **Selesai** (dengan pagination, alignment, dan responsivitas); tambah & edit kini halaman standalone `pages/admin/tambah-barang.php` dan `pages/admin/edit-barang.php?id=…` (bukan modal) dengan `assets/js/form-cascade.js` bersama dan kartu Riwayat Laporan Barang. Pengujian otomatis kode saat ini: 32/32 PASS + 2 subproses redirect; **pengujian browser manual halaman standalone belum dijalankan** (menunggu konfirmasi pengguna).
7. Modul Mahasiswa — integrasi data real, Uploader foto bukti, dan pengiriman laporan end-to-end - **Selesai** (termasuk pengujian browser XAMPP yang dikonfirmasi pengguna).
8. Dashboard Statistik Dinamis Mahasiswa (kartu statistik) - **Selesai** (pengujian otomatis lulus, pengujian browser manual XAMPP dikonfirmasi pengguna PASS, termasuk regresi).
9. Modul Petugas — verifikasi laporan (Menunggu → Diverifikasi/Ditolak) - **Selesai** (implementasi, pengujian otomatis lulus, dan pengujian browser manual XAMPP dikonfirmasi pengguna PASS).
10. Assign Petugas (sebagai fitur tersendiri), endpoint JSON API, dan pengujian End-to-End - **Belum**. *(Update status Diproses/Selesai sudah dikerjakan — lihat butir 13.)*
11. Dashboard Petugas Dinamis - **Selesai** (pengujian otomatis lulus; pengujian browser manual XAMPP dikonfirmasi pengguna PASS).
12. Data Barang Petugas (pagination server-side, nonaktif/aktifkan kembali, Edit Barang per `id`) - **Selesai** (pengujian otomatis lulus; pengujian browser manual XAMPP dikonfirmasi pengguna PASS).
13. Modul Petugas — Update Status Laporan (Diverifikasi → Diproses → Selesai, termasuk pembaruan kondisi barang dalam satu transaksi) - **Selesai** pada tahap implementasi (pengujian otomatis lulus 218/218; pengujian browser manual XAMPP sudah **PASS**).
