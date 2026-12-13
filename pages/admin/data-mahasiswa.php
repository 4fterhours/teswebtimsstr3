<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/UserModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard([ROLE_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

$usersModel = new UserModel();

$pageTitle = 'Data Mahasiswa';
$dataPage = 'data-mahasiswa';
$basePath = '../../';
$activeMenu = 'data-mahasiswa';

// Validasi parameter GET
$searchRaw = $_GET['search'] ?? null;
$search = null;
if (is_string($searchRaw)) {
    $trimmed = trim($searchRaw);
    if ($trimmed !== '') {
        $search = $trimmed;
    }
}

$statusRaw = $_GET['status'] ?? null;
$status = null;
if (is_string($statusRaw) && in_array($statusRaw, STATUS_AKUN_LIST, true)) {
    $status = $statusRaw;
}

$mahasiswaList = $usersModel->getByRole(ROLE_MAHASISWA, $status, $search);

$flashes = Helper::allFlash();
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
<main class="content">
    <?php if ($flashes !== []): ?>
      <div class="stack-sm">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $rawFlashType = $flash['type'] ?? 'info';
            $flashType = in_array($rawFlashType, ['success', 'error', 'info'], true)
                ? $rawFlashType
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
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Data Mahasiswa</h1><p class="secondary">Kelola akun mahasiswa pelapor.</p></div>
      <div class="actions"><a class="btn btn-primary" href="<?= Helper::url('/pages/admin/form-mahasiswa.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Mahasiswa</a></div>
    </div>
<div data-filter-scope class="stack">
<div class="filters"><form method="GET" class="searchbox"><span class="material-symbols-rounded" aria-hidden="true">search</span><input class="input" name="search" type="search" placeholder="Cari NIM, nama, atau email" value="<?= Helper::e((string)($search ?? '')) ?>" aria-label="Cari NIM, nama, atau email"></form><div class="chips"><a href="<?= Helper::e('data-mahasiswa.php' . ($search !== null ? '?' . http_build_query(['search' => $search]) : '')) ?>" class="chip <?= $status === null ? 'active' : '' ?>">Semua</a><a href="<?= Helper::e('data-mahasiswa.php?' . http_build_query(array_filter(['search' => $search, 'status' => STATUS_AKUN_AKTIF], static fn ($value) => $value !== null && $value !== ''))) ?>" class="chip <?= $status === STATUS_AKUN_AKTIF ? 'active' : '' ?>">Aktif</a><a href="<?= Helper::e('data-mahasiswa.php?' . http_build_query(array_filter(['search' => $search, 'status' => STATUS_AKUN_NONAKTIF], static fn ($value) => $value !== null && $value !== ''))) ?>" class="chip <?= $status === STATUS_AKUN_NONAKTIF ? 'active' : '' ?>">Nonaktif</a></div></div>
<div class="card flush"><div class="table-wrap"><table id="tbl-mahasiswa" style="min-width:860px"><thead><tr><th scope='col'>NIM</th><th scope='col'>Nama Lengkap</th><th scope='col'>Email</th><th scope='col'>Telepon</th><th scope='col'>Terdaftar</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
<?php foreach ($mahasiswaList as $u): ?>
<tr><td><?= Helper::e((string)$u['nim_nip']) ?></td><td><?= Helper::e((string)$u['nama']) ?></td><td><?= Helper::e((string)$u['email']) ?></td><td><?= Helper::e((string)($u['no_hp'] ?? '-')) ?></td><td><?= Helper::e(date('d M Y', strtotime((string)$u['created_at']))) ?></td><td><span class="pill <?= ($u['status_akun'] === STATUS_AKUN_AKTIF) ? 'aktif' : '' ?>"><?= Helper::e((string)$u['status_akun']) ?></span></td><td class="actions"><div class="row">
<a class="icon-btn" href="<?= Helper::e('form-mahasiswa.php?id=' . (int)$u['id_user']) ?>" aria-label="Edit <?= Helper::e((string)$u['nama']) ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
<form method="POST" action="data-mahasiswa.php"><input type="hidden" name="csrf_token" value="<?= Helper::csrfToken() ?>"><input type="hidden" name="return_to" value="/pages/admin/data-mahasiswa.php"><input type="hidden" name="action" value="<?= ($u['status_akun'] === STATUS_AKUN_AKTIF) ? 'deactivate_user' : 'activate_user' ?>"><input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>"><button type="submit" class="icon-btn" aria-label="<?= ($u['status_akun'] === STATUS_AKUN_AKTIF) ? 'Nonaktifkan' : 'Aktifkan' ?>" title="<?= ($u['status_akun'] === STATUS_AKUN_AKTIF) ? 'Nonaktifkan' : 'Aktifkan' ?>"><span class="material-symbols-rounded" aria-hidden="true"><?= ($u['status_akun'] === STATUS_AKUN_AKTIF) ? 'block' : 'check_circle' ?></span></button></form>
</div></td></tr>
<?php endforeach; ?>
<?php if (empty($mahasiswaList)): ?><tr class="empty-row"><td colspan="7">Tidak ada data mahasiswa ditemukan.</td></tr><?php endif; ?>
</tbody></table></div></div>
</div>

  </main>
</div>
</div>
<dialog id="confirm-dialog" aria-labelledby="dlg-title">
  <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
  <p data-dialog-text></p>
  <div class="form-actions">
    <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
    <button type="button" class="btn btn-danger" data-dialog-ok>Ya, lanjutkan</button>
  </div>
</dialog>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
