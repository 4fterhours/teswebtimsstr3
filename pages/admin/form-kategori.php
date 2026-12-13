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
$editCategory = null;
$editId = (int) ($_GET['id'] ?? 0);
if ($editId > 0) {
    $editCategory = $master->findCategory($editId);
    if ($editCategory === null) {
        Helper::flash('error', 'Kategori tidak ditemukan.');
        Helper::redirect('/pages/admin/kategori.php');
    }
    $isEdit = true;
}

$oldKey = $isEdit ? 'admin_category_edit_old' : 'admin_category_old';
$oldInput = [];
if (isset($_SESSION[$oldKey]) && is_array($_SESSION[$oldKey])) {
    $oldInput = $_SESSION[$oldKey];
    unset($_SESSION[$oldKey]);
}

$nama = (string) ($oldInput['nama'] ?? ($editCategory['nama_kategori'] ?? ''));
$deskripsi = (string) ($oldInput['deskripsi'] ?? ($editCategory['deskripsi'] ?? ''));
$status = (string) ($oldInput['status'] ?? ($isEdit
    ? (((int) ($editCategory['status_aktif'] ?? 1)) === 1 ? 'Aktif' : 'Nonaktif')
    : 'Aktif'));

$flashes = Helper::allFlash();

$pageTitle = $isEdit ? 'Edit Kategori' : 'Tambah Kategori';
$dataPage = 'form-kategori';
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
      <div class="titles"><h1 class="t-display-m"><?= $pageTitle ?></h1><p class="secondary"><?= $isEdit ? 'Perbarui data kategori fasilitas.' : 'Tambahkan kategori fasilitas baru.' ?></p></div>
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
<form id="form-kategori" method="post" action="<?= Helper::url('/pages/admin/form-kategori.php') ?>" novalidate>
  <?= Helper::csrfField() ?>
  <?php if ($isEdit): ?>
  <input type="hidden" name="action" value="update_category">
  <input type="hidden" name="id_kategori" value="<?= (int) $editCategory['id_kategori'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_category">
  <?php endif; ?>
  <div class="field"><label for="f-nama">Nama Kategori</label>
  <input class="input" id="f-nama" name="nama" type="text" placeholder="mis. Elektronik" value="<?= Helper::e($nama) ?>" required maxlength="60"></div>
  <div class="field"><label for="f-deskripsi">Deskripsi</label>
  <input class="input" id="f-deskripsi" name="deskripsi" type="text" placeholder="Keterangan singkat kategori" value="<?= Helper::e($deskripsi) ?>" maxlength="255"></div>
  <div class="field"><label for="f-status">Status</label>
  <select class="select" id="f-status" name="status"><option value="">Pilih status</option><option value="Aktif"<?= $status === 'Aktif' ? ' selected' : '' ?>>Aktif</option><option value="Nonaktif"<?= $status === 'Nonaktif' ? ' selected' : '' ?>>Nonaktif</option></select></div>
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
