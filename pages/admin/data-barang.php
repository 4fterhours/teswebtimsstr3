<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/models/UserModel.php';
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

$dataPage = AdminController::listItems($filters);

$pageTitle = 'Data Barang';
$activeMenu = 'data-barang';

$masterModel = new MasterDataModel();
$categoris = $masterModel->allCategories(true);

$kondisiList = KONDISI_LIST;
$statusList = [
    ''     => 'Semua',
    '1'    => 'Aktif',
    '0'    => 'Nonaktif',
];

$page = (int) $dataPage['page'];
$totalPages = $dataPage['total_pages'];

$allTypes = $masterModel->allFacilityTypes();
$typesByCategory = [];
foreach ($allTypes as $type) {
    $typesByCategory[(int) $type['id_kategori']][] = $type;
}

$allLocations = $masterModel->allLocations(true);

$editItem = null;
$editItemId = (int) ($_GET['edit'] ?? 0);
if ($editItemId > 0) {
    $itemModel = new FacilityItemModel();
    $editItem = $itemModel->find($editItemId);
    if ($editItem === null) {
        Helper::flash('error', 'Barang yang akan diedit tidak ditemukan.');
    }
}

$flashes = Helper::allFlash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | <?= APP_NAME ?></title>
<meta name="description" content="Daftar semua barang fasilitas kampus untuk data pemantauan administrasi.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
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
          <span class="t-label-md secondary"><?= number_format($dataPage['total'], 0, ',', '.') ?> data</span>
        </div>
        <button type="button" class="btn btn-primary" id="btn-tambah-barang"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Barang</button>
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
            <?php if ($dataPage['items'] === []): ?>
            <tr class="empty-row" data-empty><td colspan="8">Belum ada data barang yang cocok.</td></tr>
            <?php else: ?>
            <?php foreach ($dataPage['items'] as $item):
              $isActive = (int) ($item['status_aktif'] ?? 1) === 1;
              $statusClass = $isActive ? 'aktif' : 'nonaktif';
              $statusText = $isActive ? 'Aktif' : 'Nonaktif';
              $editUrl = 'data-barang.php?edit=' . (int) $item['id_barang'] . '&page=' . (int) $dataPage['page'];
              if ($filters['search'] !== '') {
                $editUrl .= '&search=' . urlencode($filters['search']);
              }
              if ($selectedCategory !== 0) {
                $editUrl .= '&kategori=' . (int) $selectedCategory;
              }
              if ($filters['kondisi'] !== '') {
                $editUrl .= '&kondisi=' . urlencode($filters['kondisi']);
              }
              if ($selectedStatus !== '') {
                $editUrl .= '&status=' . urlencode($selectedStatus);
              }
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
              <td>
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

    <dialog id="modal-tambah-barang" class="modal" aria-labelledby="modal-tambah-title">
      <form method="post" action="data-barang.php" id="form-tambah-barang" novalidate>
        <h3 id="modal-tambah-title">Tambah Barang Baru</h3>
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="store_item">
        <div class="grid-2">
          <div class="field">
            <label for="t-kode-barang">Kode Barang</label>
            <input class="input" id="t-kode-barang" name="kode_barang" type="text" placeholder="mis. KOM-001" required maxlength="20">
          </div>
          <div class="field">
            <label for="t-nama-label">Nama Barang</label>
            <input class="input" id="t-nama-label" name="nama_label" type="text" placeholder="Nama lengkap barang" required maxlength="120">
          </div>
          <div class="field">
            <label for="t-kategori">Kategori</label>
            <select class="select" id="t-kategori" name="id_kategori" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categoris as $cat): ?>
                <option value="<?= (int) $cat['id_kategori'] ?>"><?= Helper::e($cat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="t-jenis-fasilitas">Jenis Fasilitas</label>
            <select class="select" id="t-jenis-fasilitas" name="id_jenis" required>
              <option value="">Pilih jenis fasilitas</option>
            </select>
          </div>
          <div class="field">
            <label for="t-kondisi">Kondisi</label>
            <select class="select" id="t-kondisi" name="kondisi" required>
              <?php foreach ($kondisiList as $k): ?>
                <option value="<?= Helper::e($k) ?>"><?= Helper::e($k) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="t-id-lokasi">Lokasi</label>
            <select class="select" id="t-id-lokasi" name="id_lokasi" required>
              <option value="">Pilih lokasi</option>
              <?php foreach ($allLocations as $loc): ?>
                <option value="<?= (int) $loc['id_lokasi'] ?>">
                  <?= Helper::e($loc['gedung'] ?? '-') ?> · Lantai <?= Helper::e($loc['lantai'] ?? '-') ?> · <?= Helper::e($loc['nama_ruangan'] ?? '-') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </dialog>

    <dialog id="modal-edit-barang" class="modal" aria-labelledby="modal-edit-title">
      <form method="post" action="data-barang.php" id="form-edit-barang" novalidate>
        <h3 id="modal-edit-title">Edit Barang</h3>
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="update_item">
        <input type="hidden" name="id_barang" id="e-id-barang">
        <div class="grid-2">
          <div class="field">
            <label for="e-kode-barang">Kode Barang</label>
            <input class="input" id="e-kode-barang" name="kode_barang" type="text" placeholder="Kode barang" required maxlength="20">
          </div>
          <div class="field">
            <label for="e-nama-label">Nama Barang</label>
            <input class="input" id="e-nama-label" name="nama_label" type="text" placeholder="Nama barang" required maxlength="120">
          </div>
          <div class="field">
            <label for="e-kategori">Kategori</label>
            <select class="select" id="e-kategori" name="id_kategori" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categoris as $cat): ?>
                <option value="<?= (int) $cat['id_kategori'] ?>"><?= Helper::e($cat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="e-jenis-fasilitas">Jenis Fasilitas</label>
            <select class="select" id="e-jenis-fasilitas" name="id_jenis" required>
              <option value="">Pilih jenis fasilitas</option>
            </select>
          </div>
          <div class="field">
            <label for="e-kondisi">Kondisi</label>
            <select class="select" id="e-kondisi" name="kondisi" required>
              <?php foreach ($kondisiList as $k): ?>
                <option value="<?= Helper::e($k) ?>"><?= Helper::e($k) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="e-id-lokasi">Lokasi</label>
            <select class="select" id="e-id-lokasi" name="id_lokasi" required>
              <option value="">Pilih lokasi</option>
              <?php foreach ($allLocations as $loc): ?>
                <option value="<?= (int) $loc['id_lokasi'] ?>">
                  <?= Helper::e($loc['gedung'] ?? '-') ?> · Lantai <?= Helper::e($loc['lantai'] ?? '-') ?> · <?= Helper::e($loc['nama_ruangan'] ?? '-') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </dialog>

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
<script>
document.addEventListener('DOMContentLoaded', function() {
  const categoris = <?= json_encode($categoris, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const typesByCategory = <?= json_encode($typesByCategory, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const allLocations = <?= json_encode($allLocations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  const kategoriSelects = document.querySelectorAll('.select');
  kategoriSelects.forEach(function(select) {
    if (select.id === 't-kategori' || select.id === 'e-kategori') {
      select.addEventListener('change', function() {
        const kategoriId = this.value;
        const jenisSelect = document.getElementById(this.id === 't-kategori' ? 't-jenis-fasilitas' : 'e-jenis-fasilitas');

        if (!jenisSelect) return;

        jenisSelect.innerHTML = '<option value="">Pilih jenis fasilitas</option>';
        const types = typesByCategory[kategoriId] || [];
        types.forEach(function(type) {
          const opt = document.createElement('option');
          opt.value = type.id_jenis;
          opt.textContent = type.nama_fasilitas;
          jenisSelect.appendChild(opt);
        });
      });
    }
  });

  const modals = {
    'tambah': document.getElementById('modal-tambah-barang'),
    'edit': document.getElementById('modal-edit-barang')
  };

  const editItem = <?= json_encode($editItem, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  if (editItem) {
    const eKategori = document.getElementById('e-kategori');
    eKategori.value = editItem.id_kategori;
    const jenisList = typesByCategory[editItem.id_kategori] || [];
    const jenisSelect = document.getElementById('e-jenis-fasilitas');
    jenisSelect.innerHTML = '<option value="">Pilih jenis fasilitas</option>';
    jenisList.forEach(function(type) {
      const opt = document.createElement('option');
      opt.value = type.id_jenis;
      opt.textContent = type.nama_fasilitas;
      if (type.id_jenis == editItem.id_jenis) opt.selected = true;
      jenisSelect.appendChild(opt);
    });

    document.getElementById('e-id-barang').value = editItem.id_barang;
    document.getElementById('e-kode-barang').value = editItem.kode_barang;
    document.getElementById('e-nama-label').value = editItem.nama_label;
    document.getElementById('e-kondisi').value = (editItem.kondisi ?? 'baik');
    document.getElementById('e-id-lokasi').value = (editItem.id_lokasi ?? '');

    const editDialog = document.getElementById('modal-edit-barang');
    editDialog.showModal();
  }

  const tambahBtn = document.getElementById('btn-tambah-barang');
  if (tambahBtn) {
    tambahBtn.addEventListener('click', function() {
      document.getElementById('t-kategori').value = '';
      document.getElementById('t-jenis-fasilitas').innerHTML = '<option value="">Pilih jenis fasilitas</option>';
      document.getElementById('t-kode-barang').value = '';
      document.getElementById('t-nama-label').value = '';
      document.getElementById('t-kondisi').value = 'baik';
      document.getElementById('t-id-lokasi').value = '';
      document.getElementById('t-jenis-fasilitas').value = '';
      document.getElementById('modal-tambah-barang').showModal();
    });
  }

  document.querySelectorAll('[data-dialog-cancel]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      const dialog = this.closest('dialog');
      if (dialog) dialog.close();
    });
  });

  document.getElementById('form-tambah-barang').addEventListener('submit', function() {
    const dialog = document.getElementById('modal-tambah-barang');
    if (dialog) dialog.close();
  });

  document.getElementById('form-edit-barang').addEventListener('submit', function() {
    const dialog = document.getElementById('modal-edit-barang');
    if (dialog) dialog.close();
  });
});
</script>
</body>
</html>