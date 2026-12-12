<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);

$facilityItemModel = new FacilityItemModel();
$masterModel = new MasterDataModel();

// Katalog barang aktif dari view v_fasilitas (hanya barang, jenis, dan kategori aktif).
$items = $facilityItemModel->catalog(['limit' => 500]);
$categories = $masterModel->allCategories(true);
$totalItems = count($items);

$kondisiMap = [
    KONDISI_BAIK   => ['class' => 'baik',  'label' => 'Baik'],
    KONDISI_RINGAN => ['class' => 'cukup', 'label' => 'Rusak Ringan'],
    KONDISI_BERAT  => ['class' => 'buruk', 'label' => 'Rusak Berat'],
];

$pageTitle = 'Daftar Fasilitas';
$dataPage = 'fasilitas';
$basePath = '../../';
$activeMenu = 'fasilitas';
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Daftar Fasilitas</h1><p class="secondary">Pilih barang untuk melaporkan kerusakan.</p></div>
    </div>
    <div data-filter-scope class="stack">
      <div class="filters">
        <div class="searchbox"><span class="material-symbols-rounded" aria-hidden="true">search</span><input class="input" type="search" data-search placeholder="Cari nama barang atau kode" aria-label="Cari nama barang atau kode"></div>
        <div class="chips">
          <button type="button" class="chip active" data-chip="Semua" aria-pressed="true">Semua</button>
          <?php foreach ($categories as $category): ?>
          <button type="button" class="chip" data-chip="<?= Helper::e($category['nama_kategori']) ?>" aria-pressed="false"><?= Helper::e($category['nama_kategori']) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="fac-grid">
        <?php foreach ($items as $item):
          $kondisiKey = (string) ($item['status'] ?? '');
          $kondisi = $kondisiMap[$kondisiKey] ?? ['class' => 'baik', 'label' => 'Baik'];
          $kode = (string) ($item['code'] ?? '');
        ?>
        <article class="card fac-card" data-item data-cat="<?= Helper::e($item['category'] ?? '') ?>">
          <div class="fac-head"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true"><?= Helper::e($item['icon'] ?? 'build') ?></span></span><div><h3 class="t-headline-sm"><?= Helper::e($item['name'] ?? '') ?></h3><div class="t-caption muted"><?= Helper::e($kode) ?> · <?= Helper::e($item['category'] ?? '') ?></div></div></div>
          <div class="fac-loc"><span class="material-symbols-rounded" aria-hidden="true">location_on</span><span><?= Helper::e($item['building'] ?? '') ?></span></div>
          <span class="quality <?= Helper::e($kondisi['class']) ?>"><i></i><?= Helper::e($kondisi['label']) ?></span>
          <a class="btn btn-secondary btn-block" href="buat-laporan.php?kode=<?= rawurlencode($kode) ?>"><span class="material-symbols-rounded" aria-hidden="true">report</span>Laporkan</a>
        </article>
        <?php endforeach; ?>
      </div>
      <p class="empty-row text-center-py" data-empty hidden>Tidak ada barang yang cocok dengan pencarian Anda.</p>
      <div class="card flush"><div class="pager"><span class="t-caption muted">Menampilkan <span data-count><?= $totalItems ?></span> dari <?= $totalItems ?> barang</span></div></div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
