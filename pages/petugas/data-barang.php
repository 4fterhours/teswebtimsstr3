<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

$data = PetugasController::getDataBarang();
$search = $data['search'];
$selectedCategory = $data['kategori_id'];
$selectedKondisi = $data['kondisi'];
$selectedStatus = $data['status'];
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

$hasFilters = $search !== '' || $selectedCategory > 0 || $selectedKondisi !== '' || $selectedStatus !== '';
$emptyMessage = (count($items) === 0 && !$hasFilters)
    ? 'Belum ada data barang.'
    : 'Tidak ada data yang cocok dengan pencarian Anda.';

$pageTitle = 'Data Barang';
$activeMenu = 'data-barang';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="data-barang" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Data Barang</h1><p class="secondary">Daftar semua barang fasilitas kampus untuk pemantauan administrasi.</p></div>
    </div>

    <section class="filter-card">
      <form method="GET" class="filter-grid">
        <div class="field field--search">
          <label for="search">Cari Barang</label>
          <svg viewBox="0 0 24 24" stroke="1.75" stroke-linecap="round" stroke-linejoin="round" width="18px" height="18px" xmlns="http://www.w3.org/2000/svg"><path d="M21 21l-4.35-4.35m.75-4.65a7 7 0 1 0-14 0 7 7 0 0 0 14 0Z" fill="none"/></svg>
          <input type="text" id="search" name="search" value="<?= Helper::e($search) ?>" placeholder="Kode, nama, gedung, ruangan..." maxlength="120" autocomplete="off">
        </div>
        <div class="field">
          <label for="kategori">Kategori</label>
          <div class="select-wrap">
            <select id="kategori" name="kategori">
              <option value="">Semua Kategori</option>
              <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id_kategori'] ?>" <?= $selectedCategory == (int) $cat['id_kategori'] ? 'selected' : '' ?>><?= Helper::e($cat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="field">
          <label for="kondisi">Kondisi</label>
          <div class="select-wrap">
            <select id="kondisi" name="kondisi">
              <option value="">Semua Kondisi</option>
              <?php foreach (KONDISI_LIST as $k): ?>
              <option value="<?= Helper::e($k) ?>" <?= ($selectedKondisi ?? '') == $k ? 'selected' : '' ?>><?= Helper::e($k === 'baik' ? 'Baik' : ($k === 'ringan' ? 'Rusak Ringan' : 'Rusak Berat')) ?></option>
              <?php endforeach; ?>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="field">
          <label for="status">Status</label>
          <div class="select-wrap">
            <select id="status" name="status">
              <option value="">Semua</option>
              <option value="1" <?= (string) $selectedStatus == '1' ? 'selected' : '' ?>>Aktif</option>
              <option value="0" <?= (string) $selectedStatus == '0' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="filter-actions flex-between">
          <button type="submit" class="btn btn-primary">Terapkan Filter</button>
          <a href="?page=1" class="filter-btn" <?= !$hasFilters ? 'data-disabled' : '' ?>>Reset</a>
        </div>
      </form>
      <div class="active-filters">
        <?php if ($hasFilters): ?>
        <?php if ($search !== ''): ?>
        <span class="filter-chip">Cari: <?= Helper::e($search) ?></span>
        <?php endif; ?>
        <?php if ($selectedCategory > 0): ?>
        <?php foreach ($categories as $cat): ?>
          <?php if ($selectedCategory == (int) $cat['id_kategori']): ?>
          <span class="filter-chip">Kategori: <?= Helper::e($cat['nama_kategori']) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($selectedKondisi !== ''): ?>
        <span class="filter-chip">Kondisi: <?= Helper::e($selectedKondisi === 'baik' ? 'Baik' : ($selectedKondisi === 'ringan' ? 'Rusak Ringan' : 'Rusak Berat')) ?></span>
        <?php endif; ?>
        <?php if ($selectedStatus !== ''): ?>
        <span class="filter-chip">Status: <?= Helper::e($selectedStatus === '1' ? 'Aktif' : 'Nonaktif') ?></span>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($flashes !== []): ?>
      <div class="stack-sm">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true)
                ? $flash['type']
                : 'info';
          ?>
          <div class="note <?= $flashType ?>" role="alert">
            <span class="material-symbols-rounded" aria-hidden="true"><?= $flashType === 'error' ? 'error' : ($flashType === 'success' ? 'check_circle' : 'info') ?></span>
            <span><?= Helper::e($flash['message'] ?? '') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="card flush">
      <div class="card-head">
        <div class="titles">
          <h2 class="t-headline-sm">Daftar Barang</h2>
          <span class="t-label-md secondary"><?= number_format($totalItems, 0, ',', '.') ?> data</span>
        </div>
        <a class="btn btn-primary" href="tambah-barang.php"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Barang</a>
      </div>
      <div class="table-wrap">
        <table id="tbl-barang" class="min-w-960">
          <thead>
            <tr>
              <th scope="col">Kode Barang</th>
              <th scope="col">Nama Barang</th>
              <th scope="col">Kategori</th>
              <th scope="col">Jenis Fasilitas</th>
              <th scope="col">Kondisi</th>
              <th scope="col">Gedung / Ruangan</th>
              <th scope="col">Status</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($items === []): ?>
            <tr class="empty-row" data-empty><td colspan="8"><?= Helper::e($emptyMessage) ?></td></tr>
            <?php else: ?>
            <?php foreach ($items as $item):
              $isActive = (int) ($item['status_aktif'] ?? 1) === 1;
              $statusClass = $isActive ? 'aktif' : 'nonaktif';
              $statusText = $isActive ? 'Aktif' : 'Nonaktif';
              $kondisiLabel = $kondisiMap[$item['kondisi'] ?? 'baik'] ?? 'Baik';
            ?>
            <tr data-item>
              <td><?= Helper::e($item['kode_barang'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_label'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_kategori'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_fasilitas'] ?? '-') ?></td>
              <td><?= Helper::e($kondisiLabel) ?></td>
              <td>
                <?php if (!empty($item['gedung']) || !empty($item['nama_ruangan'])): ?>
                  <span class="row-text"><?= Helper::e($item['gedung'] ?? '-') ?></span>
                  <span class="row-text muted">/ <?= Helper::e($item['nama_ruangan'] ?? '-') ?></span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td><span class="badge <?= Helper::e($statusClass) ?>"><?= Helper::e($statusText) ?></span></td>
              <td class="actions">
                <div class="row">
                  <a class="icon-btn" href="edit-barang.php?id=<?= (int)($item['id_barang'] ?? 0) ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
                  <form method="post" action="data-barang.php" style="display:inline" onsubmit="return confirm('Yakin untuk mengubah status barang ini?');">
                    <?= Helper::csrfField() ?>
                    <input type="hidden" name="action" value="<?= $isActive ? 'deactivate_item' : 'activate_item' ?>">
                    <input type="hidden" name="id_barang" value="<?= (int)($item['id_barang'] ?? 0) ?>">
                    <button type="submit" class="icon-btn" aria-label="<?= $isActive ? 'Nonaktifkan barang' : 'Aktifkan barang' ?>" title="<?= $isActive ? 'Nonaktifkan barang' : 'Aktifkan barang' ?>">
                      <span class="material-symbols-rounded" aria-hidden="true"><?= $isActive ? 'block' : 'check_circle' ?></span>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <?php if ($totalPages > 1): ?>
    <div class="pager">
      <span class="t-caption muted">Halaman <?= $page ?> dari <?= $totalPages ?></span>
      <div class="pages">
        <?php
        $pagerParams = [];
        if ($search !== '') $pagerParams['search'] = $search;
        if ($selectedCategory > 0) $pagerParams['kategori'] = $selectedCategory;
        if ($selectedKondisi !== '') $pagerParams['kondisi'] = $selectedKondisi;
        if ($selectedStatus !== '') $pagerParams['status'] = $selectedStatus;
        ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?><?= $pagerParams !== [] ? '&' . http_build_query($pagerParams) : '' ?>" class="page-btn<?= $i == $page ? ' active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>

    <dialog id="confirm-dialog" aria-labelledby="dlg-title">
      <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
      <p data-dialog-text></p>
      <div class="form-actions">
        <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
        <button type="button" class="btn btn-danger" data-dialog-ok>Ya, lanjutkan</button>
      </div>
    </dialog>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>