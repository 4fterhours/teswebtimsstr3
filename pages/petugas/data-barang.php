<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

// Tangani POST (Nonaktifkan / Aktifkan barang) sebelum render — pola sama
// dengan pages/petugas/detail-laporan.php; handle() selalu berakhir
// dengan redirect (exit).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

// Pemisahan MVC: pembacaan parameter, validasi, pengambilan data, dan
// perhitungan pagination sepenuhnya di PetugasController::getDataBarang();
// view hanya menerima variabel siap tampil.
$data = PetugasController::getDataBarang();
$search = $data['search'];
$kategoriId = $data['kategori_id'];
$statusFilter = $data['status'];
$page = $data['page'];
$totalPages = $data['total_pages'];
$totalItems = $data['total'];
$items = $data['items'];
$categories = $data['categories'];

$flashes = Helper::allFlash();

$kondisiMap = [
    KONDISI_BAIK   => 'Baik',
    KONDISI_RINGAN => 'Rusak Ringan',
    KONDISI_BERAT  => 'Rusak Berat',
];

$emptyMessage = ($search === '' && $kategoriId === 0 && $statusFilter === '')
    ? 'Belum ada data barang.'
    : 'Tidak ada data yang cocok dengan pencarian Anda.';

$pageTitle = 'Data Barang';
$activeMenu = 'data-barang';

// View di-include SETELAH kontroler menyiapkan seluruh data (delapan kunci
// hasil getDataBarang() dibuka menjadi variabel siap tampil di bawah).
require __DIR__ . '/../../app/views/petugas/data-barang.php';
