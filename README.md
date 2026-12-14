# SIGAP

**Sistem Pelaporan Kerusakan Fasilitas Kampus.**

Aplikasi web berbasis PHP 8 Native OOP untuk melaporkan, memverifikasi, dan memantau penanganan kerusakan fasilitas kampus. Sistem memiliki tiga role: **Mahasiswa**, **Petugas**, dan **Admin**, dengan alur laporan lima status: **Menunggu → Diverifikasi → Diproses → Selesai / Ditolak**.

Mahasiswa membuat laporan kerusakan fasilitas, petugas memverifikasi dan menindaklanjuti, serta admin mengelola data pengguna, kategori, dan lokasi.

---

## 1. Tentang Proyek

SIGAP (Sistem Pelaporan Kerusakan Fasilitas Kampus) adalah sistem informasi web untuk pelaporan kerusakan fasilitas di lingkungan kampus. Tujuan utamanya adalah memudahkan warga kampus melaporkan kerusakan fasilitas, memetakan prioritas penanganan, dan mencatat riwayat status laporan dari awal hingga selesai.

### Tiga Role Pengguna

| Role | Tanggung Jawab Utama |
|------|---------------------|
| **Mahasiswa** | Membuat laporan kerusakan fasilitas, melacak riwayat dan status laporan, mengelola profil dan ganti password |
| **Petugas** | Memverifikasi laporan masuk, mengelola data barang fasilitas (tambah/edit/nonaktifkan), mengupdate status laporan |
| **Admin** | Mengelola data pengguna (mahasiswa & petugas), kategori fasilitas, lokasi, serta manajemen laporan secara menyeluruh |

### Alur Status Laporan

Laporan melewati lima status ENUM berikut, dengan alur transisi yang disarankan:

**Menunggu → Diverifikasi → Diproses → Selesai**

- **Menunggu** — Laporan baru dibuat oleh mahasiswa, belum diverifikasi petugas.
- **Diverifikasi** — Petugas memverifikasi laporan layak diproses.
- **Diproses** — Petugas sedang menangani perbaikan fasilitas.
- **Selesai** — Perbaikan selesai, laporan ditutup.
- **Ditolak** — Laporan ditolak (dari status Menunggu, Diverifikasi, atau Diproses), alur berakhir.

Kode laporan dibentuk secara otomatis dengan format `LPR-YYYYMMDD-XXXX` (contoh: `LPR-20261202-0001`) dengan mekanisme retry-on-duplicate hingga 5 kali jika bentrok.

---

## 2. Tech Stack & Arsitektur Folder

### Tech Stack

- **Backend:** PHP 8+ Native OOP (`declare(strict_types=1)`, class `final`, PDO Singleton)
- **Database:** MySQL 8+ / MariaDB, charset `utf8mb4`, engine InnoDB, foreign keys, 4 database views
- **Query:** PDO Prepared Statements (`emulate prepares = false`), transaksi untuk pembuatan laporan dan update status
- **Frontend:** Vanilla JavaScript (tidak ada framework/build step), CSS terpusat di `assets/css/style.css`
- **Font & Ikon:** Plus Jakarta Sans (Google Fonts), Material Symbols Rounded (CDN)
- **Lingkungan pengembangan:** XAMPP atau Laragon (lokal)
- **Keamanan:** bcrypt (`password_hash` / `password_verify`), session-based RBAC (`Auth::guard`), `htmlspecialchars()` untuk output escaping, CSRF token, soft delete (`status_aktif`)

### Arsitektur Folder

```
projek-uas-web/
├── index.php                      # Beranda publik (entry point)
├── README.md
├── .gitignore                     # Mengabaikan uploads/reports/*, .env, file OS
├── AGENTS.md                      # Pedoman pengembangan proyek
├── docs/
│   ├── prd.md                     # Kebutuhan produk
│   ├── design.md                  # Design system
│   └── progress.md                # Progres pengembangan
├── database/
│   ├── schema.sql                 # 9 tabel + 4 view (database pelaporan_fasilitas)
│   └── seed.sql                   # Role, akun staf bawaan, dan master data sampel
├── app/
│   ├── config/
│   │   ├── Database.php           # PDO Singleton (host 127.0.0.1:3306, user root, db pelaporan_fasilitas; override via env)
│   │   └── Constants.php          # Konstanta ENUM (status laporan, kondisi, prioritas), role, BASE_URL, upload, sesi
│   ├── core/
│   │   ├── Auth.php               # Session, attempt/login, logout, user(), guard(), userScript()
│   │   ├── Helper.php             # htmlspecialchars escaper, CSRF, flash, generator kode laporan
│   │   └── Uploader.php           # Validasi MIME & ukuran foto (maks 5 MB)
│   ├── controllers/
│   │   ├── AdminController.php    # Handler POST Admin: CRUD kategori (store/update/deactivate/activate), guard ROLE_ADMIN, CSRF, try/catch, PRG redirect
│   │   ├── AuthController.php     # Register Mahasiswa (id_role=1 hardcode), single login + redirect per role, logout
│   │   └── ProfileController.php  # Handler POST profil Mahasiswa: update profil & ganti password
│   ├── models/
│   │   ├── UserModel.php          # CRUD user, role, password tidak pernah dikembalikan, soft delete (nonaktif)
│   │   ├── MasterDataModel.php    # CRUD kategori, jenis fasilitas, lokasi dengan toggle status; countItemsByCategory()
│   │   ├── FacilityItemModel.php  # Katalog barang fasilitas (kode, kondisi, lokasi, soft delete/restore)
│   │   └── ReportModel.php        # CRUD laporan, transaksi, kode retry, stats by status/kategori, history
│   └── views/
│       └── layouts/
│           ├── sidebar.php        # Sidebar terpusat (digunakan semua halaman role)
│           └── topbar.php         # Topbar terpusat (digunakan semua halaman role)
├── api/                           # Endpoint JSON (Fase 3 — saat ini .gitkeep saja)
├── assets/
│   ├── css/
│   │   └── style.css              # CSS global terpusat (scroll, safe-area, font, badge status)
│   ├── img/                       # Aset gambar/ikon SVG
│   └── js/
│       ├── config/tailwind-config.js
│       ├── data/facilities.js     # Data dummy (diganti API Fase 3)
│       ├── services/              # api-client (belum ada — Fase 3)
│       ├── components/layout.js   # App shell (sidebar + topbar)
│       └── pages/                 # JS per halaman (mahasiswa/petugas/admin)
├── pages/
│   ├── auth/                      # login.php, register.php, logout.php (3 halaman)
│   ├── mahasiswa/                 # dashboard, daftar-fasilitas, buat-laporan, riwayat-laporan, detail-laporan, profil (6 halaman)
│   ├── petugas/                   # dashboard, daftar-laporan, detail-laporan, data-barang, tambah-barang, edit-barang, profil (7 halaman)
│   └── admin/                     # dashboard, manajemen-laporan, detail-laporan, data-mahasiswa, data-petugas, kategori, lokasi, profil (8 halaman)
└── uploads/
    └── reports/                   # Foto bukti laporan (eksekusi PHP dimatikan via .htaccess, diabaikan Git)
```

Total: **24 halaman UI Frontend v2** (3 auth + 6 mahasiswa + 7 petugas + 8 admin).

### Aturan Layout Terpusat

Sidebar dan topbar **tidak boleh diduplikasi** di halaman page. Setiap halaman memanggil:

```php
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
```

Jangan menambahkan elemen `<aside>` atau `<header>` baru di dalam file page. Semua perubahan layout harus dilakukan hanya pada:
- `app/views/layouts/sidebar.php`
- `app/views/layouts/topbar.php`

---

## 3. Dokumentasi Tambahan

Informasi detail mengenai pengembangan sistem dapat ditemukan pada dokumen berikut:

- **[PRD (Product Requirements Document)](docs/prd.md)**: Kebutuhan produk.
- **[Design System](docs/design.md)**: Panduan desain.
- **[Progress Log](docs/progress.md)**: Catatan perkembangan implementasi fitur.

---

## 4. Panduan Instalasi

1. **Clone / pindahkan proyek** ke direktori web server lokal (`htdocs` untuk XAMPP atau `www` untuk Laragon), mis. `C:\laragon\www\projek uas web`.

2. **Buat database** `pelaporan_fasilitas` (utf8mb4), lalu import skema dan seed berurutan:

   ```bash
   mysql -u root < database/schema.sql
   mysql -u root --default-character-set=utf8mb4 < database/seed.sql
   ```

   > `schema.sql` menjalankan `DROP DATABASE IF EXISTS pelaporan_fasilitas`. Jangan jalankan pada database yang berisi data penting.

3. **Periksa konfigurasi** di `app/config/Database.php`. Default: host `127.0.0.1`, port `3306`, user `root`, password kosong, database `pelaporan_fasilitas`. Nilai dapat dioverride via environment `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, atau `APP_URL`.

4. **Buka aplikasi** di browser:

   ```
   http://localhost/projek%20uas%20web/
   ```

### Akun Uji (dari `seed.sql`)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@kampus.ac.id` | `password123` |
| Petugas | `petugas@kampus.ac.id` | `password123` |

### Registrasi Mahasiswa

Mahasiswa dapat melakukan registrasi mandiri melalui `pages/auth/register.php`. Backend selalu menetapkan `id_role = 1` (Mahasiswa), sehingga akun Petugas/Admin **tidak dapat dibuat** dari form publik. Petugas dan Admin hanya dibuat melalui seed.sql atau oleh Admin melalui halaman manajemen pengguna.

---

## 5. Aturan Kerja Tim & Alur Git

### Aturan Kerja (Hard Constraint)

1. **Jangan edit secara sepihak** `assets/css/style.css` dan `app/views/layouts/` (sidebar.php + topbar.php). Perubahan layout/CSS harus melalui diskusi tim terlebih dahulu.
2. **Keamanan:** Selalu gunakan Model + PDO Prepared Statements untuk query database. Jangan gunakan query mentah/string interpolation. Escap semua output dengan `htmlspecialchars()`. Hapusan data menggunakan soft delete (`status_aktif = 0`), bukan `DELETE` hard.
3. **Setiap halaman baru** harus menggunakan layout terpusat (`sidebar.php` + `topbar.php`), tidak boleh menambahkan `<aside>` atau `<header>` sendiri.

### Alur Git Harian

1. `git pull origin main` — selalu tarik terlebih dahulu sebelum mulai bekerja.
2. Buat branch fitur dari `main`, contoh:
   - `feat/modul-petugas`
   - `feat/modul-admin`
   - `feat/modul-mahasiswa`
3. Commit pada branch fitur dengan pesan yang jelas dan deskriptif.
4. Buka Pull Request ke `main`, tunggu review tim, lalu merge setelah disetujui.
5. Jangan push langsung ke `main` tanpa PR kecuali perbaikan urgent yang telah disetujui tim.

---