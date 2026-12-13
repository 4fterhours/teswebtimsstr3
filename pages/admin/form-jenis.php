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
$editType = null;
$editId = (int) ($_GET['id'] ?? 0);
if ($editId > 0) {
    $editType = $master->findFacilityType($editId);
    if ($editType === null) {
        Helper::flash('error', 'Jenis fasilitas tidak ditemukan.');
        Helper::redirect('/pages/admin/kategori.php');
    }
    $isEdit = true;
}

$oldKey = $isEdit ? 'admin_jenis_edit_old' : 'admin_jenis_old';
$oldInput = [];
if (isset($_SESSION[$oldKey]) && is_array($_SESSION[$oldKey])) {
    $oldInput = $_SESSION[$oldKey];
    unset($_SESSION[$oldKey]);
}

$categories = $master->allCategories();

$idKategori = (int) ($oldInput['id_kategori'] ?? ($editType['id_kategori'] ?? 0));
$nama = (string) ($oldInput['nama'] ?? ($editType['nama_fasilitas'] ?? ''));
$deskripsi = (string) ($oldInput['deskripsi'] ?? ($editType['deskripsi'] ?? ''));
$status = (string) ($oldInput['status'] ?? ($isEdit
    ? (((int) ($editType['status_aktif'] ?? 1)) === 1 ? 'Aktif' : 'Nonaktif')
    : 'Aktif'));

$flashes = Helper::allFlash();

$pageTitle = $isEdit ? 'Edit Jenis Fasilitas' : 'Tambah Jenis Fasilitas';
$dataPage = 'form-jenis';
$basePath = '../../';
$activeMenu = 'kategori';
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m"><?= $pageTitle ?></h1><p class="secondary"><?= $isEdit ? 'Perbarui data jenis fasilitas.' : 'Tambahkan jenis fasilitas ke dalam kategori.' ?></p></div>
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
<form id="form-jenis" method="post" action="<?= Helper::url('/pages/admin/form-jenis.php') ?>" novalidate>
  <?= Helper::csrfField() ?>
  <?php if ($isEdit): ?>
  <input type="hidden" name="action" value="update_facility_type">
  <input type="hidden" name="id_jenis" value="<?= (int) $editType['id_jenis'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_facility_type">
  <?php endif; ?>
  <div class="field"><label for="f-id-kategori">Kategori</label>
  <select class="select" id="f-id-kategori" name="id_kategori" required>
    <option value="">Pilih kategori</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= (int) $cat['id_kategori'] ?>"<?= (int) $cat['id_kategori'] === $idKategori ? ' selected' : '' ?>><?= Helper::e($cat['nama_kategori']) ?></option>
    <?php endforeach; ?>
  </select></div>
  <div class="field"><label for="f-jenis-nama">Nama Jenis Fasilitas</label>
  <input class="input" id="f-jenis-nama" name="nama" type="text" placeholder="mis. AC" value="<?= Helper::e($nama) ?>" required maxlength="80"></div>
  <div class="field"><label for="f-jenis-deskripsi">Deskripsi</label>
  <input class="input" id="f-jenis-deskripsi" name="deskripsi" type="text" placeholder="Keterangan singkat" value="<?= Helper::e($deskripsi) ?>" maxlength="255"></div>
  <div class="field"><label for="f-jenis-status">Status</label>
  <select class="select" id="f-jenis-status" name="status"><option value="Aktif"<?= $status === 'Aktif' ? ' selected' : '' ?>>Aktif</option><option value="Nonaktif"<?= $status === 'Nonaktif' ? ' selected' : '' ?>>Nonaktif</option></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/admin/kategori.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan</button></div>
</form>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
