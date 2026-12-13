<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new AdminController())->handle();
}

$rawId = $_GET['id'] ?? '';
$idBarang = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($idBarang === false || $idBarang === null) {
    Helper::flash('error', 'ID barang tidak valid.', 'error');
    Helper::redirect('/pages/admin/data-barang.php');
}
$idBarang = (int) $idBarang;

$itemModel = new FacilityItemModel();
$item = $itemModel->find($idBarang);

if ($item === null) {
    Helper::flash('error', 'Barang tidak ditemukan.', 'error');
    Helper::redirect('/pages/admin/data-barang.php');
}

// Isian POST yang gagal validasi dipertahankan lewat sesi.
$old = $_SESSION['admin_item_edit_old'] ?? null;
unset($_SESSION['admin_item_edit_old']);
$hasOld = is_array($old);

$valKode = $hasOld ? (string) ($old['kode_barang'] ?? '') : (string) ($item['kode_barang'] ?? '');
$valNama = $hasOld ? (string) ($old['nama_label'] ?? '') : (string) ($item['nama_label'] ?? '');
$valKategori = $hasOld ? (int) ($old['id_kategori'] ?? 0) : (int) ($item['id_kategori'] ?? 0);
$valJenis = $hasOld ? (int) ($old['id_jenis'] ?? 0) : (int) ($item['id_jenis'] ?? 0);
$valLokasi = $hasOld ? (int) ($old['id_lokasi'] ?? 0) : (int) ($item['id_lokasi'] ?? 0);
$valKondisi = $hasOld ? (string) ($old['kondisi'] ?? KONDISI_BAIK) : (string) ($item['kondisi'] ?? KONDISI_BAIK);

$masterModel = new MasterDataModel();
$categoris = $masterModel->allCategories(true);
$allTypes = $masterModel->allFacilityTypes();
$allLocations = $masterModel->allLocations(true);
$kondisiList = KONDISI_LIST;

$typesByCategory = [];
foreach ($allTypes as $type) {
    $typesByCategory[(int) ($type['id_kategori'] ?? 0)][] = $type;
}

$reportsModel = new ReportModel();
$itemReports = $reportsModel->all(['id_barang' => $idBarang, 'limit' => 5]);

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];

$flashes = Helper::allFlash();

$pageTitle = 'Edit Barang';
$dataPage = 'form-barang';
$basePath = '../../';
$activeMenu = 'data-barang';
?>
<?php require __DIR__ . '/../../app/views/layouts/head.php'; ?>
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Edit Barang</h1><p class="secondary">Perbarui identitas, lokasi, atau kondisi barang <?= Helper::e($item['kode_barang'] ?? '') ?>.</p></div>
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

<div class="split form-barang">
  <div class="card">
<form id="item-form" method="post" action="<?= Helper::url('/pages/admin/edit-barang.php?id=' . $idBarang) ?>" data-done="Perubahan barang berhasil disimpan." novalidate>
  <?= Helper::csrfField() ?>
  <input type="hidden" name="action" value="update_item">
  <input type="hidden" name="id_barang" value="<?= $idBarang ?>">
  <div class="form-row"><div class="field"><label for="f-kode">Kode Barang</label>
  <input class="input" id="f-kode" name="kode_barang" type="text" placeholder="mis. KOM-001" value="<?= Helper::e($valKode) ?>" required maxlength="20"></div><div class="field"><label for="f-nama">Nama Barang</label>
  <input class="input" id="f-nama" name="nama_label" type="text" placeholder="Nama lengkap barang" value="<?= Helper::e($valNama) ?>" required maxlength="120"></div></div>
  <div class="field"><label for="e-kategori">Kategori</label><select class="select" id="e-kategori" name="id_kategori" required><option value="">Pilih kategori</option><?php foreach ($categoris as $cat): ?><option value="<?= (int) ($cat['id_kategori'] ?? 0) ?>"<?= (int) ($cat['id_kategori'] ?? 0) === $valKategori ? ' selected' : '' ?>><?= Helper::e($cat['nama_kategori'] ?? '') ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="e-jenis-fasilitas">Jenis Fasilitas</label><select class="select" id="e-jenis-fasilitas" name="id_jenis" required><option value="">Pilih jenis fasilitas</option><?php foreach (($typesByCategory[$valKategori] ?? []) as $type): ?><option value="<?= (int) ($type['id_jenis'] ?? 0) ?>"<?= (int) ($type['id_jenis'] ?? 0) === $valJenis ? ' selected' : '' ?>><?= Helper::e($type['nama_fasilitas'] ?? '') ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-kondisi">Kondisi</label><select class="select" id="f-kondisi" name="kondisi" required><?php foreach ($kondisiList as $k): ?><option value="<?= Helper::e($k) ?>"<?= $valKondisi === $k ? ' selected' : '' ?>><?= Helper::e($k) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-lokasi">Lokasi</label><select class="select" id="f-lokasi" name="id_lokasi" required><option value="">Pilih lokasi</option><?php foreach ($allLocations as $loc): ?><option value="<?= (int) ($loc['id_lokasi'] ?? 0) ?>"<?= (int) ($loc['id_lokasi'] ?? 0) === $valLokasi ? ' selected' : '' ?>><?= Helper::e(($loc['gedung'] ?? '-') . ' · Lantai ' . ($loc['lantai'] ?? '-') . ' · ' . ($loc['nama_ruangan'] ?? '-')) ?></option><?php endforeach; ?></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/admin/data-barang.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Perubahan</button></div>
</form>
  </div>
  <aside class="card info-card"><h2 class="t-headline-sm">Riwayat Laporan Barang</h2>
  <?php if ($itemReports === []): ?>
    <p class="t-caption muted">Belum ada laporan untuk barang ini.</p>
  <?php else: ?>
    <div class="stack-sm">
    <?php foreach ($itemReports as $report):
        $reportStatus = (string) ($report['status_laporan'] ?? '');
        $reportBadge = $statusBadgeMap[$reportStatus] ?? '';
        $reportTs = strtotime((string) ($report['created_at'] ?? ''));
    ?>
      <div class="mini-item"><div><div class="t-body-strong"><a href="<?= Helper::url('/pages/admin/detail-laporan.php?id=' . (int) ($report['id_laporan'] ?? 0)) ?>"><?= Helper::e($report['kode_laporan'] ?? '') ?></a></div><div class="t-caption muted"><?= $reportTs > 0 ? date('d M Y', $reportTs) : '-' ?></div></div><span class="badge <?= Helper::e($reportBadge) ?>"><i></i><?= Helper::e($reportStatus) ?></span></div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
  </aside>
</div>
  </main>
</div>
</div>
<?php
    $typesJson = json_encode($typesByCategory, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
  ?>
  <script>window.typesByCategory = <?= $typesJson ?>;</script>
  <?= Auth::userScript() ?>
  <script src="../../assets/js/app.js"></script>
  <script src="../../assets/js/form-cascade.js"></script>
</body>
</html>
