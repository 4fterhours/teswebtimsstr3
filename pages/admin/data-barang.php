<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

$statusParam = $_GET['status'] ?? '';
$selectedStatus = is_string($statusParam) ? $statusParam : '';

if (!in_array($selectedStatus, ['', '0', '1'], true)) {
    $selectedStatus = '';
}

$filters = [
    'search'      => isset($_GET['search']) && is_string($_GET['search']) ? trim((string) $_GET['search']) : '',
    'id_kategori' => isset($_GET['kategori']) && is_string($_GET['kategori']) && $_GET['kategori'] !== '' ? (int) $_GET['kategori'] : 0,
    'kondisi'     => isset($_GET['kondisi']) && is_string($_GET['kondisi']) ? (string) $_GET['kondisi'] : '',
];

$selectedCategory = $filters['id_kategori'] ?? 0;

if ($filters['id_kategori'] < 1) {
    unset($filters['id_kategori']);
}

if ($selectedStatus !== '') {
    $filters['status_aktif'] = (int) $selectedStatus;
}

$itemsPage = AdminController::listItems($filters);

$pageTitle = 'Data Barang';
$dataPage = 'data-barang';
$basePath = '../../';
$activeMenu = 'data-barang';

$masterModel = new MasterDataModel();
$categoris = $masterModel->allCategories(true);

$kondisiList = KONDISI_LIST;
$statusList = [
    ''     => 'Semua',
    '1'    => 'Aktif',
    '0'    => 'Nonaktif',
];

$page = (int) $itemsPage['page'];
$totalPages = $itemsPage['total_pages'];

$flashes = Helper::allFlash();
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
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
          <input type="text" id="search" name="search" value="<?= Helper::e($filters['search']) ?>" placeholder="Kode, nama, gedung, ruangan..." maxlength="120" autocomplete="off">
        </div>
        <div class="field">
          <label for="kategori">Kategori</label>
          <div class="select-wrap">
            <select id="kategori" name="kategori">
              <option value="">Semua Kategori</option>
              <?php foreach ($categoris as $cat): ?>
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
              <?php foreach ($kondisiList as $k): ?>
              <option value="<?= Helper::e($k) ?>" <?= ($filters['kondisi'] ?? '') == $k ? 'selected' : '' ?>><?= Helper::e($k) ?></option>
              <?php endforeach; ?>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="field">
          <label for="status">Status</label>
          <div class="select-wrap">
            <select id="status" name="status">
              <?php foreach ($statusList as $val => $label): ?>
              <option value="<?= Helper::e($val) ?>" <?= (string) $selectedStatus == $val ? 'selected' : '' ?>><?= Helper::e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="filter-actions flex-between">
          <button type="submit" class="btn btn-primary">Terapkan Filter</button>
          <a href="?page=1" class="filter-btn" <?= ($filters['search'] === '' && $selectedCategory === 0 && $filters['kondisi'] === '' && $selectedStatus === '') ? 'data-disabled' : '' ?>>Reset</a>
        </div>
      </form>
      <div class="active-filters">
        <?php if ($filters['search'] !== '' || $selectedCategory !== 0 || $filters['kondisi'] !== '' || $selectedStatus !== ''): ?>
        <?php if ($filters['search'] !== ''): ?>
        <span class="filter-chip">Cari: <?= Helper::e($filters['search']) ?></span>
        <?php endif; ?>
        <?php if ($selectedCategory !== 0): ?>
        <?php foreach ($categoris as $cat): ?>
          <?php if ($selectedCategory == (int) $cat['id_kategori']): ?>
          <span class="filter-chip">Kategori: <?= Helper::e($cat['nama_kategori']) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($filters['kondisi'] !== ''): ?>
        <span class="filter-chip">Kondisi: <?= Helper::e($filters['kondisi']) ?></span>
        <?php endif; ?>
        <?php if ($selectedStatus !== ''): ?>
        <span class="filter-chip">Status: <?= Helper::e($statusList[$selectedStatus] ?? '') ?></span>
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
          <span class="t-label-md secondary"><?= number_format($itemsPage['total'], 0, ',', '.') ?> data</span>
        </div>
        <a class="btn btn-primary" href="<?= Helper::url('/pages/admin/tambah-barang.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Barang</a>
      </div>
      <div class="table-wrap">
        <table id="tbl-data-barang" class="min-w-960">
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
            <?php if ($itemsPage['items'] === []): ?>
            <tr class="empty-row" data-empty><td colspan="8">Belum ada data barang yang cocok.</td></tr>
            <?php else: ?>
            <?php foreach ($itemsPage['items'] as $item):
              $isActive = (int) ($item['status_aktif'] ?? 1) === 1;
              $statusClass = $isActive ? 'aktif' : 'nonaktif';
              $statusText = $isActive ? 'Aktif' : 'Nonaktif';
              $editUrl = Helper::url('/pages/admin/edit-barang.php?id=' . (int) $item['id_barang']);
            ?>
            <tr data-item>
              <td><?= Helper::e($item['kode_barang'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_label'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_kategori'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_fasilitas'] ?? '-') ?></td>
              <td><?= Helper::e($item['kondisi'] ?? '-') ?></td>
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
                <a class="icon-btn" href="<?= Helper::e($editUrl) ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPages > 1): ?>
      <div class="pager">
        <span class="t-caption muted">Halaman <?= $page ?> dari <?= $totalPages ?></span>
        <div class="pages">
          <?php
          $searchVal = $filters['search'] ?? '';
          $kategoriVal = $filters['id_kategori'] ?? 0;
          $kondisiVal = $filters['kondisi'] ?? '';
          $statusVal = $selectedStatus !== '' ? (string) $selectedStatus : null;

          $baseParams = [];
          if ($searchVal !== '') $baseParams['search'] = $searchVal;
          if ($kategoriVal > 0) $baseParams['kategori'] = $kategoriVal;
          if ($kondisiVal !== '') $baseParams['kondisi'] = $kondisiVal;
          if ($statusVal !== null) $baseParams['status'] = $statusVal;
          ?>
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="?page=<?= $i ?><?= $baseParams !== [] ? '&' . http_build_query($baseParams) : '' ?>" class="page-btn<?= $i == $page ? ' active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <dialog id="confirm-dialog" aria-labelledby="dlg-title">
      <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
      <p data-dialog-text></p>
      <div class="form-actions">
        <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
        <button type="button" class="btn btn-danger" data-dialog-ok data-dialog-ok-label>Ya, lanjutkan</button>
      </div>
    </dialog>

  </main>
</div>
</div>

<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>