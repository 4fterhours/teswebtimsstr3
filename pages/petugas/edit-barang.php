<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

$rawId = $_GET['id'] ?? '';
$idBarang = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($idBarang === false || $idBarang === null) {
    Helper::flash('error', 'ID barang tidak valid.', 'error');
    Helper::redirect('/pages/petugas/data-barang.php');
}
$idBarang = (int) $idBarang;

$itemModel = new FacilityItemModel();
$item = $itemModel->find($idBarang);

if ($item === null) {
    Helper::flash('error', 'Barang tidak ditemukan.', 'error');
    Helper::redirect('/pages/petugas/data-barang.php');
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

$masterModel = new MasterDataModel();
$jenisOptions = $masterModel->allFacilityTypes(null, true);
$lokasiOptions = $masterModel->allLocations(true);

$kodeBarang = (string) ($item['kode_barang'] ?? '');
$namaBarang = (string) ($item['nama_label'] ?? '');
$idJenis = (int) ($item['id_jenis'] ?? 0);
$idLokasi = (int) ($item['id_lokasi'] ?? 0);
$kondisiBarang = (string) ($item['kondisi'] ?? KONDISI_BAIK);
$isActive = ((int) ($item['status_aktif'] ?? 1)) === 1;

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
      <div class="titles"><h1 class="t-display-m">Edit Barang</h1><p class="secondary">Perbarui identitas, lokasi, atau kondisi barang <?= Helper::e($kodeBarang) ?>.</p></div>
    </div>
<div class="split form-barang">
<div class="card">
<form id="item-form" method="post" action="<?= Helper::url('/pages/petugas/edit-barang.php') ?>" data-done="Perubahan barang berhasil disimpan." novalidate>
  <?= Helper::csrfField() ?>
  <input type="hidden" name="action" value="update_item">
  <input type="hidden" name="id_barang" value="<?= (int) $idBarang ?>">
  <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="id_jenis" required><option value="">Pilih jenis fasilitas</option><?php foreach ($jenisOptions as $jenis): ?><option value="<?= (int) ($jenis['id_jenis'] ?? 0) ?>"<?= (int) ($jenis['id_jenis'] ?? 0) === $idJenis ? ' selected' : '' ?>><?= Helper::e($jenis['nama_fasilitas'] ?? '') ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-lokasi">Lokasi Penempatan</label><select class="select" id="f-lokasi" name="id_lokasi" required><option value="">Pilih lokasi</option><?php foreach ($lokasiOptions as $lokasi): ?><option value="<?= (int) ($lokasi['id_lokasi'] ?? 0) ?>"<?= (int) ($lokasi['id_lokasi'] ?? 0) === $idLokasi ? ' selected' : '' ?>><?= Helper::e(($lokasi['gedung'] ?? '') . ', ' . ($lokasi['nama_ruangan'] ?? '')) ?></option><?php endforeach; ?></select></div>
  <div class="form-row"><div class="field"><label for="f-kode">Kode Inventaris</label>
  <input class="input" id="f-kode" name="kode_barang" type="text" value="<?= Helper::e($kodeBarang) ?>" required maxlength="20"></div><div class="field"><label for="f-nama">Nama / Identitas Barang</label>
  <input class="input" id="f-nama" name="nama_label" type="text" value="<?= Helper::e($namaBarang) ?>" required maxlength="120"></div></div>
  <div class="field"><label for="f-kondisi">Kondisi Barang</label><select class="select" id="f-kondisi" name="kondisi" required><option value="">Pilih kondisi</option><option value="baik"<?= $kondisiBarang === 'baik' ? ' selected' : '' ?>>Baik</option><option value="ringan"<?= $kondisiBarang === 'ringan' ? ' selected' : '' ?>>Rusak Ringan</option><option value="berat"<?= $kondisiBarang === 'berat' ? ' selected' : '' ?>>Rusak Berat</option></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/petugas/data-barang.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Perubahan</button></div>
</form>
</div>
<div class="stack">
<aside class="card"><h2 class="t-headline-sm">Aksi Barang</h2><?php if ($isActive): ?><form method="post" action="<?= Helper::url('/pages/petugas/edit-barang.php') ?>" style="margin-top:12px"><input type="hidden" name="action" value="deactivate_item"><?= Helper::csrfField() ?><input type="hidden" name="id_barang" value="<?= (int) $idBarang ?>"><button type="submit" class="btn btn-danger" data-confirm="Barang '<?= Helper::e($kodeBarang) ?>' tidak akan muncul lagi di pilihan laporan mahasiswa. Laporan lama tetap dapat dilihat." data-confirm-title="Nonaktifkan barang <?= Helper::e($kodeBarang) ?>?"><span class="material-symbols-rounded" aria-hidden="true">block</span>Nonaktifkan Barang</button></form><?php else: ?><form method="post" action="<?= Helper::url('/pages/petugas/edit-barang.php') ?>" style="margin-top:12px"><input type="hidden" name="action" value="activate_item"><?= Helper::csrfField() ?><input type="hidden" name="id_barang" value="<?= (int) $idBarang ?>"><button type="submit" class="btn btn-success" data-confirm="Barang '<?= Helper::e($kodeBarang) ?>' akan muncul kembali di pilihan laporan mahasiswa." data-confirm-title="Aktifkan barang <?= Helper::e($kodeBarang) ?>?"><span class="material-symbols-rounded" aria-hidden="true">check_circle</span>Aktifkan Barang</button></form><?php endif; ?></aside>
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
    <div class="mini-item"><div><div class="t-body-strong"><?= Helper::e($report['kode_laporan'] ?? '') ?></div><div class="t-caption muted"><?= $reportTs > 0 ? date('d M Y', $reportTs) : '-' ?></div></div><span class="badge <?= Helper::e($reportBadge) ?>"><i></i><?= Helper::e($reportStatus) ?></span></div>
  <?php endforeach; ?>
  </div>
  <div class="note verified"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Barang yang pernah memiliki laporan tidak dapat dihapus permanen. Gunakan Nonaktifkan agar riwayat tetap terjaga.</span></div>
<?php endif; ?>
</aside>
</div>
</div>
  </main>
</div>
</div>
<dialog id="confirm-dialog" aria-labelledby="dlg-title">
  <h3 id="dlg-title" data-dialog-title="Konfirmasi tindakan">
  <p data-dialog-text></p>
  <div class="form-actions">
    <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
    <button type="button" class="btn btn-danger" data-dialog-ok>Ya, lanjutkan</button>
  </div>
</dialog>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
