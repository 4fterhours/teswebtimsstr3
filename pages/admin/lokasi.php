<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

$master = new MasterDataModel();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new AdminController())->handle();
}

$pageTitle = 'Lokasi Kampus';
$dataPage = 'lokasi';
$basePath = '../../';
$activeMenu = 'lokasi';

$locations = $master->allLocations();

$groupedLocations = [];
foreach ($locations as $loc) {
    $groupedLocations[$loc['gedung']][$loc['lantai']][] = $loc;
}

$itemsByLocation = $master->countItemsByLocation();

$flashes = Helper::allFlash();
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Lokasi Kampus</h1><p class="secondary">Kelola gedung, lantai, dan ruangan penempatan barang.</p></div>
      <div class="actions"><a class="btn btn-primary" href="<?= Helper::url('/pages/admin/form-lokasi.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Lokasi</a></div>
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

    <div class="card flush" style="padding: 16px;">
        <div class="saas-accordion">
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
                                <a class="icon-btn" href="form-lokasi.php?id=<?= $idLokasi ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
                                <form method="post" action="lokasi.php" style="display:inline;">
                                  <?= Helper::csrfField() ?>
                                  <input type="hidden" name="return_to" value="/pages/admin/lokasi.php">
                                  <input type="hidden" name="action" value="<?= $aktif ? 'deactivate_location' : 'activate_location' ?>">
                                  <input type="hidden" name="id_lokasi" value="<?= $idLokasi ?>">
                                  <button type="submit" class="icon-btn" title="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>"><span class="material-symbols-rounded" aria-hidden="true"><?= $aktif ? 'block' : 'check_circle' ?></span></button>
                                </form>
                                <form method="post" action="lokasi.php" style="display:inline;">
                                  <?= Helper::csrfField() ?>
                                  <input type="hidden" name="return_to" value="/pages/admin/lokasi.php">
                                  <input type="hidden" name="action" value="delete_location">
                                  <input type="hidden" name="id_lokasi" value="<?= $idLokasi ?>">
                                  <button type="button" class="icon-btn" title="Hapus" data-confirm="Lokasi ini akan dihapus secara permanen dan tidak dapat dikembalikan." data-confirm-title="Hapus Lokasi?" data-confirm-ok="Ya, Hapus Permanen"><span class="material-symbols-rounded" aria-hidden="true">delete</span></button>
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
        </div>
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