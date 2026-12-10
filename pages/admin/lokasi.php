<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

$pageTitle = 'Lokasi Kampus';
$activeMenu = 'lokasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

$master = new MasterDataModel();
$locations = $master->allLocations();

// Grouping
$groupedLocations = [];
foreach ($locations as $loc) {
    $groupedLocations[$loc['gedung']][$loc['lantai']][] = $loc;
}

// Jumlah barang per lokasi untuk kolom "Barang"
$itemsByLocation = $master->countItemsByLocation();

// Mode edit: ?edit=<id> memuat data lokasi ke form samping.
$editLocation = null;
$editRaw = $_GET['edit'] ?? '';
$editId = filter_var($editRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($editId !== false && $editId !== null) {
    $editLocation = $master->findLocation($editId);
    if ($editLocation === null) {
        Helper::flash('error', 'Lokasi yang akan diedit tidak ditemukan.');
    }
}

$flashes = Helper::allFlash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?? 'Lokasi Kampus' ?> | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="lokasi" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Lokasi Kampus</h1><p class="secondary">Kelola gedung, lantai, dan ruangan penempatan barang.</p></div>
      <div class="actions"></div>
    </div>

    <?php if ($flashes !== []): ?>
      <div class="stack-sm">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true)
                ? $flash['type']
                : 'info';
            $flashStyle = match ($flashType) {
                'success' => 'background:var(--completed-bg);color:var(--completed-text);border-color:var(--completed-border)',
                'error'   => 'background:var(--error-bg);color:var(--error-text);border-color:var(--error-border)',
                default   => 'background:var(--verified-bg);color:var(--verified-text);border-color:var(--verified-border)',
            };
            $flashIcon = match ($flashType) {
                'success' => 'check_circle',
                'error'   => 'error',
                default   => 'info',
            };
          ?>
          <div class="note" role="alert" style="<?= $flashStyle ?>; margin-bottom:12px">
            <span class="material-symbols-rounded" aria-hidden="true"><?= $flashIcon ?></span>
            <span><?= Helper::e($flash['message'] ?? '') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

<div class="split">
<div class="card flush" style="padding: 16px;"><div class="saas-accordion">
<?php foreach ($groupedLocations as $gedung => $lantais): ?>
  <details class="acc-item">
    <summary class="acc-header">
      <div class="acc-header-left">
        <span class="material-symbols-rounded acc-chevron" aria-hidden="true">chevron_right</span>
        <span><?= Helper::e($gedung) ?></span>
      </div>
      <span class="acc-badge"><?= array_sum(array_map('count', $lantais)) ?> Ruangan</span>
    </summary>
    <div class="acc-content">
    <?php foreach ($lantais as $lantai => $rooms): ?>
      <details class="acc-item-nested">
        <summary class="acc-header acc-header-nested">
          <div class="acc-header-left">
            <span class="material-symbols-rounded acc-chevron" aria-hidden="true">chevron_right</span>
            <span>Lantai <?= Helper::e($lantai) ?></span>
          </div>
          <span class="acc-badge"><?= count($rooms) ?> Ruangan</span>
        </summary>
        <div class="acc-content">
        <?php foreach ($rooms as $location): ?>
          <?php
            $idLokasi = (int) $location['id_lokasi'];
            $ruangan = (string) $location['nama_ruangan'];
            $keterangan = (string) ($location['keterangan'] ?? '');
            $aktif = (int) $location['status_aktif'] === 1;
          ?>
          <div class="acc-row-item">
            <div class="acc-row-left">
              <span class="acc-row-title"><?= Helper::e($ruangan) ?></span>
              <?= $aktif ? '' : '<span class="pill" style="font-size:10px; padding:2px 6px; margin-left:8px;">Nonaktif</span>' ?>
              <span style="font-size: 12px; color: var(--text-muted); margin-left:12px;"><?= Helper::e($keterangan) ?></span>
            </div>
            <div class="acc-row-right">
              <span style="font-size:12px; font-weight:600; color:var(--primary-container);"><?= (int) ($itemsByLocation[$idLokasi] ?? 0) ?> Barang</span>
              <div class="actions">
                <div class="row">
                  <a class="icon-btn" href="lokasi.php?edit=<?= $idLokasi ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
                  <form method="post" action="lokasi.php" style="display:inline;">
                    <?= Helper::csrfField() ?>
                    <input type="hidden" name="action" value="<?= $aktif ? 'deactivate_location' : 'activate_location' ?>">
                    <input type="hidden" name="id_lokasi" value="<?= $idLokasi ?>">
                    <button type="submit" class="icon-btn" title="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>"><span class="material-symbols-rounded" aria-hidden="true"><?= $aktif ? 'block' : 'check_circle' ?></span></button>
                  </form>
                  <form method="post" action="lokasi.php" style="display:inline;">
                    <?= Helper::csrfField() ?>
                    <input type="hidden" name="action" value="delete_location">
                    <input type="hidden" name="id_lokasi" value="<?= $idLokasi ?>">
                    <button type="button" class="icon-btn" title="Hapus"><span class="material-symbols-rounded" aria-hidden="true">delete</span></button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
      </details>
    <?php endforeach; ?>
    </div>
  </details>
<?php endforeach; ?>
</div></div>
<form class="card" id="form-lokasi" method="post" action="lokasi.php">
  <h2 class="t-headline-sm"><?= $editLocation !== null ? 'Edit Lokasi' : 'Tambah Lokasi' ?></h2>
  <?= Helper::csrfField() ?>
  <?php if ($editLocation !== null): ?>
  <input type="hidden" name="action" value="update_location">
  <input type="hidden" name="id_lokasi" value="<?= (int) $editLocation['id_lokasi'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_location">
  <?php endif; ?>
  <div class="field"><label for="f-gedung">Gedung</label>
  <input class="input" id="f-gedung" name="gedung" type="text" placeholder="mis. Gedung A" value="<?= Helper::e($editLocation['gedung'] ?? '') ?>" required maxlength="80"></div>
  <div class="field"><label for="f-lantai">Lantai</label>
  <input class="input" id="f-lantai" name="lantai" type="text" placeholder="mis. 2" value="<?= Helper::e($editLocation['lantai'] ?? '') ?>" required maxlength="20"></div>
  <div class="field"><label for="f-ruangan">Nama Ruangan</label>
  <input class="input" id="f-ruangan" name="nama_ruangan" type="text" placeholder="mis. Ruang 203" value="<?= Helper::e($editLocation['nama_ruangan'] ?? '') ?>" required maxlength="80"></div>
  <div class="field"><label for="f-keterangan">Keterangan</label>
  <input class="input" id="f-keterangan" name="keterangan" type="text" placeholder="Keterangan lokasi" value="<?= Helper::e($editLocation['keterangan'] ?? '') ?>" maxlength="255"></div>
  <div class="field"><label for="f-status">Status</label><select class="select" id="f-status" name="status" required><option value="">Pilih status</option><option value="Aktif"<?php if (($editLocation['status_aktif'] ?? 1) == 1): ?> selected<?php endif; ?>>Aktif</option><option value="Nonaktif"<?php if ($editLocation !== null && (int) $editLocation['status_aktif'] !== 1): ?> selected<?php endif; ?>>Nonaktif</option></select></div>
  <div class="form-actions"><?php if ($editLocation !== null): ?><a class="btn btn-secondary" href="lokasi.php">Batal</a><?php else: ?><button class="btn btn-secondary" type="reset">Batal</button><?php endif; ?><button class="btn btn-primary" type="submit"><?= $editLocation !== null ? 'Simpan Perubahan' : 'Simpan' ?></button></div>
</form>
</div>
  </main>
</div>
</div>
<dialog id="confirm-dialog" aria-labelledby="dlg-title">
  <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
  <p data-dialog-text></p>
  <div class="form-actions">
    <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
    <button type="button" class="btn btn-danger" data-dialog-ok data-dialog-ok-label>Ya, lanjutkan</button>
  </div>
</dialog>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
