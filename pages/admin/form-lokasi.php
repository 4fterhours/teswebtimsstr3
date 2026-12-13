<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new AdminController())->handle();
}

$master = new MasterDataModel();

$isEdit = false;
$editLocation = null;
$editId = (int) ($_GET['id'] ?? 0);
if ($editId > 0) {
    $editLocation = $master->findLocation($editId);
    if ($editLocation === null) {
        Helper::flash('error', 'Lokasi tidak ditemukan.');
        Helper::redirect('/pages/admin/lokasi.php');
    }
    $isEdit = true;
}

$oldKey = $isEdit ? 'admin_location_edit_old' : 'admin_location_old';
$oldInput = [];
if (isset($_SESSION[$oldKey]) && is_array($_SESSION[$oldKey])) {
    $oldInput = $_SESSION[$oldKey];
    unset($_SESSION[$oldKey]);
}

$gedung = (string) ($oldInput['gedung'] ?? ($editLocation['gedung'] ?? ''));
$lantai = (string) ($oldInput['lantai'] ?? ($editLocation['lantai'] ?? ''));
$namaRuangan = (string) ($oldInput['nama_ruangan'] ?? ($editLocation['nama_ruangan'] ?? ''));
$keterangan = (string) ($oldInput['keterangan'] ?? ($editLocation['keterangan'] ?? ''));
$status = (string) ($oldInput['status'] ?? ($isEdit
    ? (((int) ($editLocation['status_aktif'] ?? 1)) === 1 ? 'Aktif' : 'Nonaktif')
    : 'Aktif'));

$flashes = Helper::allFlash();

$pageTitle = $isEdit ? 'Edit Lokasi' : 'Tambah Lokasi';
$dataPage = 'form-lokasi';
$basePath = '../../';
$activeMenu = 'lokasi';
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m"><?= $pageTitle ?></h1><p class="secondary"><?= $isEdit ? 'Perbarui data lokasi fasilitas.' : 'Tambahkan lokasi fasilitas baru.' ?></p></div>
    </div>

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

    <div class="card form-narrow">
<form id="form-lokasi" method="post" action="<?= Helper::url('/pages/admin/form-lokasi.php') ?>" novalidate>
  <?= Helper::csrfField() ?>
  <?php if ($isEdit): ?>
  <input type="hidden" name="action" value="update_location">
  <input type="hidden" name="id_lokasi" value="<?= (int) $editLocation['id_lokasi'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_location">
  <?php endif; ?>
  <div class="field"><label for="f-gedung">Gedung</label>
  <input class="input" id="f-gedung" name="gedung" type="text" placeholder="mis. Gedung A" value="<?= Helper::e($gedung) ?>" required maxlength="80"></div>
  <div class="field"><label for="f-lantai">Lantai</label>
  <input class="input" id="f-lantai" name="lantai" type="text" placeholder="mis. 2" value="<?= Helper::e($lantai) ?>" required maxlength="20"></div>
  <div class="field"><label for="f-ruangan">Nama Ruangan</label>
  <input class="input" id="f-ruangan" name="nama_ruangan" type="text" placeholder="mis. Ruang 203" value="<?= Helper::e($namaRuangan) ?>" required maxlength="80"></div>
  <div class="field"><label for="f-keterangan">Keterangan</label>
  <input class="input" id="f-keterangan" name="keterangan" type="text" placeholder="Keterangan lokasi" value="<?= Helper::e($keterangan) ?>" maxlength="255"></div>
  <div class="field"><label for="f-status">Status</label>
  <select class="select" id="f-status" name="status"><option value="">Pilih status</option><option value="Aktif"<?= $status === 'Aktif' ? ' selected' : '' ?>>Aktif</option><option value="Nonaktif"<?= $status === 'Nonaktif' ? ' selected' : '' ?>>Nonaktif</option></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/admin/lokasi.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan</button></div>
</form>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>