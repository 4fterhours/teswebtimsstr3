<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/models/UserModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

Auth::guard([ROLE_ADMIN]);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new AdminController())->handle();
}

$userModel = new UserModel();

$isEdit = false;
$editUser = null;
$editId = (int) ($_GET['id'] ?? 0);
if ($editId > 0) {
    $editUser = $userModel->findById($editId);
    if ($editUser === null || (string) ($editUser['nama_role'] ?? '') !== ROLE_MAHASISWA) {
        Helper::flash('error', 'Mahasiswa tidak ditemukan.');
        Helper::redirect('/pages/admin/data-mahasiswa.php');
    }
    $isEdit = true;
}

$oldKey = $isEdit ? 'admin_mahasiswa_edit_old' : 'admin_mahasiswa_old';
$oldInput = [];
if (isset($_SESSION[$oldKey]) && is_array($_SESSION[$oldKey])) {
    $oldInput = $_SESSION[$oldKey];
    unset($_SESSION[$oldKey]);
}

$formNama = (string) ($oldInput['nama'] ?? ($editUser['nama'] ?? ''));
$formEmail = (string) ($oldInput['email'] ?? ($editUser['email'] ?? ''));
$formNimNip = (string) ($oldInput['nim_nip'] ?? ($editUser['nim_nip'] ?? ''));
$formNoHp = (string) ($oldInput['no_hp'] ?? ($editUser['no_hp'] ?? ''));

$flashes = Helper::allFlash();

$pageTitle = $isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa';
$dataPage = 'form-mahasiswa';
$basePath = '../../';
$activeMenu = 'data-mahasiswa';
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m"><?= $pageTitle ?></h1><p class="secondary"><?= $isEdit ? 'Perbarui data akun mahasiswa.' : 'Tambahkan akun mahasiswa baru.' ?></p></div>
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
<form id="form-mahasiswa" method="post" action="<?= Helper::url('/pages/admin/form-mahasiswa.php' . ($isEdit ? '?id=' . $editId : '')) ?>">
  <?= Helper::csrfField() ?>
  <?php if ($isEdit): ?>
  <input type="hidden" name="action" value="update_mahasiswa">
  <input type="hidden" name="id_user" value="<?= (int) $editUser['id_user'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_mahasiswa">
  <?php endif; ?>
  <div class="field"><label for="f-nama">Nama Lengkap</label>
  <input class="input" id="f-nama" name="nama" type="text" placeholder="Nama lengkap" value="<?= Helper::e($formNama) ?>" required maxlength="100"></div>
  <div class="field"><label for="f-email">Email</label>
  <input class="input" id="f-email" name="email" type="email" placeholder="email@kampus.ac.id" value="<?= Helper::e($formEmail) ?>" required maxlength="120"></div>
  <div class="field"><label for="f-nim">NIM</label>
  <input class="input" id="f-nim" name="nim_nip" type="text" placeholder="Nomor Induk Mahasiswa" value="<?= Helper::e($formNimNip) ?>" required maxlength="20"></div>
  <div class="field"><label for="f-nohp">Nomor HP</label>
  <input class="input" id="f-nohp" name="no_hp" type="text" placeholder="08xx-xxxx-xxxx" value="<?= Helper::e($formNoHp) ?>" maxlength="20"></div>
  <div class="field"><label for="f-password">Password</label>
  <input class="input" id="f-password" name="password" type="password" placeholder="<?= $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>"<?= $isEdit ? '' : ' required' ?> minlength="8" autocomplete="new-password"></div>
  <?php if ($isEdit): ?><p class="t-caption muted">Kosongkan jika tidak ingin mengubah kata sandi.</p><?php endif; ?>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/admin/data-mahasiswa.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan</button></div>
</form>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
