<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentPage = 'kategori';
$pageTitle = 'Kategori Fasilitas';
$dataPage = 'kategori';
$basePath = '../../';
$activeMenu = 'kategori';

$currentUser = Auth::guard(['Admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

$master = new MasterDataModel();
$categories = $master->allCategories();

// Kolom "Jenis Fasilitas" dan "Barang" dihitung dari database, bukan hardcoded.
$allTypes = $master->allFacilityTypes();
$typesByCategory = [];
foreach ($allTypes as $type) {
    $typesByCategory[(int) $type['id_kategori']][] = $type;
}
$itemsByCategory = $master->countItemsByCategory();

$flashes = Helper::allFlash();
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Kategori Fasilitas</h1><p class="secondary">Kelola kategori beserta jenis fasilitas di dalamnya.</p></div>
      <div class="actions">
        <a class="btn btn-primary" href="<?= Helper::url('/pages/admin/form-kategori.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Kategori</a>
        <a class="btn btn-secondary" href="<?= Helper::url('/pages/admin/form-jenis.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Jenis</a>
      </div>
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

<div class="card flush" style="padding: 16px;"><div class="saas-accordion">
<?php foreach ($categories as $category): ?>
  <?php
    $idKategori = (int) $category['id_kategori'];
    $namaKategori = (string) $category['nama_kategori'];
    $aktif = (int) $category['status_aktif'] === 1;
    $jenisList = $typesByCategory[$idKategori] ?? [];
    $itemCount = (int) ($itemsByCategory[$idKategori] ?? 0);
  ?>
  <details class="acc-item">
    <summary class="acc-header">
      <div class="acc-header-left">
        <span class="material-symbols-rounded acc-chevron" aria-hidden="true">chevron_right</span>
        <span><?= Helper::e($namaKategori) ?></span>
        <?= $aktif ? '<span class="pill aktif">Aktif</span>' : '<span class="pill">Nonaktif</span>' ?>
      </div>
      <div class="acc-header-left">
        <span class="acc-badge"><?= count($jenisList) ?> Jenis Fasilitas</span>
        <div class="actions" style="margin-left: 8px;">
          <div class="row">
            <a class="icon-btn" href="form-kategori.php?id=<?= $idKategori ?>" aria-label="Edit <?= Helper::e($namaKategori) ?>" title="Edit" onclick="event.stopPropagation();"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
            <form method="post" action="kategori.php" style="display:inline;" onclick="event.stopPropagation();">
              <?= Helper::csrfField() ?>
              <input type="hidden" name="action" value="<?= $aktif ? 'deactivate_category' : 'activate_category' ?>">
              <input type="hidden" name="id_kategori" value="<?= $idKategori ?>">
              <button type="submit" class="icon-btn" aria-label="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= Helper::e($namaKategori) ?>" title="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>"<?php if ($aktif): ?> data-confirm="Kategori <?= Helper::e($namaKategori) ?> tidak akan tampil saat petugas menambah barang." data-confirm-title="Nonaktifkan kategori?"<?php endif; ?>><span class="material-symbols-rounded" aria-hidden="true"><?= $aktif ? 'block' : 'check_circle' ?></span></button>
            </form>
            <form method="post" action="kategori.php" style="display:inline;" onclick="event.stopPropagation();">
              <?= Helper::csrfField() ?>
              <input type="hidden" name="action" value="delete_category">
              <input type="hidden" name="id_kategori" value="<?= $idKategori ?>">
              <button type="button" class="icon-btn" aria-label="Hapus <?= Helper::e($namaKategori) ?>" title="Hapus" data-confirm="Kategori ini akan dihapus secara permanen dan tidak dapat dikembalikan. Pastikan tidak ada jenis fasilitas yang masih terhubung." data-confirm-title="Hapus Kategori?" data-confirm-ok="Ya, Hapus Permanen"><span class="material-symbols-rounded" aria-hidden="true">delete</span></button>
            </form>
          </div>
        </div>
      </div>
    </summary>
    <div class="acc-content">
    <?php if (empty($jenisList)): ?>
      <div style="padding: 12px; text-align: center; color: var(--text-muted); font-size: 13px;">Belum ada jenis fasilitas di kategori ini.</div>
    <?php else: ?>
      <?php foreach ($jenisList as $jenis): ?>
        <?php
          $jenisId = (int) $jenis['id_jenis'];
          $jenisNama = (string) $jenis['nama_fasilitas'];
          $jenisAktif = (int) $jenis['status_aktif'] === 1;
        ?>
        <div class="acc-row-item">
          <div class="acc-row-left" style="gap: 16px;">
            <span class="acc-row-title"><?= Helper::e($jenisNama) ?></span>
            <?= $jenisAktif ? '' : '<span class="pill" style="font-size:10px; padding:2px 8px;">Nonaktif</span>' ?>
          </div>
          <div class="acc-row-right">
             <div class="actions">
               <div class="row">
                 <a href="form-jenis.php?id=<?= $jenisId ?>" class="icon-btn" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
                 <form method="post" action="kategori.php" style="display:inline;">
                    <?= Helper::csrfField() ?>
                    <input type="hidden" name="action" value="<?= $jenisAktif ? 'deactivate_facility_type' : 'activate_facility_type' ?>">
                    <input type="hidden" name="id_jenis" value="<?= $jenisId ?>">
                    <button type="submit" class="icon-btn" title="<?= $jenisAktif ? 'Nonaktifkan' : 'Aktifkan' ?>"<?php if ($jenisAktif): ?> data-confirm="Jenis fasilitas <?= Helper::e($jenisNama) ?> tidak akan bisa dipilih." data-confirm-title="Nonaktifkan jenis fasilitas?"<?php endif; ?>><span class="material-symbols-rounded" aria-hidden="true"><?= $jenisAktif ? 'block' : 'check_circle' ?></span></button>
                 </form>
                 <form method="post" action="kategori.php" style="display:inline;">
                    <?= Helper::csrfField() ?>
                    <input type="hidden" name="action" value="delete_facility_type">
                    <input type="hidden" name="id_jenis" value="<?= $jenisId ?>">
                    <button type="button" class="icon-btn" aria-label="Hapus <?= Helper::e($jenisNama) ?>" title="Hapus" data-confirm="Jenis fasilitas ini akan dihapus secara permanen dan tidak dapat dikembalikan. Pastikan data ini belum digunakan oleh barang atau laporan." data-confirm-title="Hapus Jenis Fasilitas?" data-confirm-ok="Ya, Hapus Permanen"><span class="material-symbols-rounded" aria-hidden="true">delete</span></button>
                 </form>
               </div>
             </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    </div>
  </details>
<?php endforeach; ?>
</div></div>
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
