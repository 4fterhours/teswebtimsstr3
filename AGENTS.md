# AGENTS.md - SIGAP

## 1. Project Overview
SIGAP adalah Sistem Pelaporan Kerusakan Fasilitas Kampus dengan tiga role:
Mahasiswa, Petugas, dan Admin.

## 2. Technology Stack
- PHP 8+ Native OOP.
- MySQL 8+ / MariaDB.
- PDO dan Prepared Statements.
- Vanilla JavaScript.
- HTML dan CSS.
- XAMPP sebagai lingkungan pengembangan lokal.

## 3. Architecture Rules
- Gunakan pola Model, View, Controller yang konsisten dengan proyek.
- Query database hanya melalui model.
- Jangan meletakkan SQL di halaman view.
- Gunakan core dan helper yang sudah tersedia.
- Jangan membuat fungsi atau class duplikat tanpa alasan.
- Periksa implementasi aktual sebelum menggunakan suatu method.

## 4. Security Rules
- Setiap halaman dan operasi harus menerapkan RBAC.
- Semua POST wajib memiliki validasi CSRF.
- Gunakan PDO Prepared Statements.
- Seluruh output dinamis wajib di-escape.
- Password menggunakan password_hash dan password_verify.
- Validasi seluruh input di server.
- Gunakan soft delete sesuai ketentuan proyek.
- Upload file wajib mengikuti validasi Uploader.
- Jangan mengungkap informasi sensitif.

## 5. Database Rules
- Gunakan schema dan model yang sudah ada.
- Jangan menjalankan migrasi tanpa pemeriksaan.
- Jangan mengubah struktur tabel tanpa alasan dan persetujuan.
- Jangan menjalankan schema.sql pada database yang berisi data penting karena skrip tersebut dapat menghapus database sebelumnya.
- Gunakan transaksi ketika operasi membutuhkan konsistensi beberapa perubahan.

## 6. Frontend Rules
- Pertahankan design system yang sudah ada.
- Jangan mengubah assets/css/style.css tanpa persetujuan.
- Jangan mengubah sidebar.php dan topbar.php tanpa persetujuan.
- Semua halaman role harus menggunakan layout terpusat.
- Jangan menambahkan sidebar atau header duplikat.
- Jangan mengubah tampilan hanya untuk mempermudah implementasi backend.
- Semua tombol harus memiliki fungsi nyata atau dinyatakan belum aktif.

## 7. Development Workflow
Setiap pekerjaan harus melalui:
1. Pemeriksaan kode yang sudah ada.
2. Analisis dampak perubahan.
3. Rencana implementasi.
4. Implementasi dalam lingkup terbatas.
5. Pemeriksaan syntax dan validasi.
6. Pengujian runtime jika lingkungan memungkinkan.
7. Laporan file yang dibuat dan diubah.
8. Menunggu review pengguna sebelum melanjutkan fitur berikutnya.

Jangan membangun ulang fitur yang sudah tersedia dan berfungsi.

## 8. Skills Usage
Sebelum mengerjakan tugas:
- Periksa skill yang tersedia.
- Identifikasi skill yang relevan.
- Load instruksi lengkap skill menggunakan mekanisme skill OpenCode.
- Gunakan skill hanya jika sesuai dengan pekerjaan.
- Jangan mengklaim skill digunakan apabila belum dimuat.
- Jika tidak tersedia, kerjakan berdasarkan dokumentasi proyek.

## 9. Git Workflow
- Selalu periksa branch dan working tree sebelum perubahan.
- Jangan mengubah branch secara sepihak.
- Jangan menjalankan git reset atau force push.
- Jangan commit atau push tanpa persetujuan pengguna.
- Remote personal: https://github.com/4fterhours/tespwkkelompok.git
- Remote origin: https://github.com/rafinurhidayah/UAS_WEB_KELOMPOK_2.git
- Branch pengembangan: feat/sigap-development
- Push pengembangan hanya ke remote personal.
- Jangan push langsung ke origin/main.
- Integrasi ke repository kelompok dilakukan melalui Pull Request.

## 10. Collaboration Rules
Pengguna adalah reviewer dan pengambil keputusan implementasi.
OpenCode bertugas menganalisis dan mengimplementasikan pekerjaan.

- Jangan mengerjakan banyak modul sekaligus.
- Selesaikan satu fitur sebelum berpindah.
- Jelaskan keputusan teknis yang berdampak pada arsitektur.
- Laporkan error dan keterbatasan secara jujur.
- Jangan mengubah ruang lingkup pekerjaan tanpa persetujuan.

## 11. Definition of Done
Fitur tidak boleh dinyatakan selesai hanya karena UI sudah tampil atau kode sudah dibuat.

Fitur dianggap selesai ketika:
- Backend dan database terintegrasi.
- Validasi berjalan.
- RBAC dan CSRF berjalan.
- Tidak ada masalah syntax.
- Fungsi utama lolos pengujian.
- Tidak merusak fitur yang sudah ada.

## Batasan Pembuatan File
- Hanya buat AGENTS.md dan revisi AGENTS.md: aturan "Jangan mengedit file aplikasi lainnya", "Jangan mengubah database", dan "Jangan menjalankan migrasi" hanya berlaku selama sedang mengerjakan tugas pembuatan atau revisi AGENTS.md sendiri. Aturan tersebut **tidak boleh menghalangi** implementasi fitur aplikasi pada pekerjaan berikutnya.
- Selama mengerjakan fitur aplikasi selanjutnya, patuhi arsitektur, keamanan, dan workflow standar proyek (seperti tertera di section 3–8).
- Jangan membuat ulang dokumentasi yang sudah tersedia.
- Pastikan isi AGENTS.md sesuai keadaan aktual repository.