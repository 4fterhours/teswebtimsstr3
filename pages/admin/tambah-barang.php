<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new AdminController())->handle();
}

$oldInput = [];
if (isset($_SESSION['admin_item_old']) && is_array($_SESSION['admin_item_old'])) {
    $oldInput = $_SESSION['admin_item_old'];
    unset($_SESSION['admin_item_old']);
}

$oldKategori = (int) ($oldInput['id_kategori'] ?? 0);
$oldJenis = (int) ($oldInput['id_jenis'] ?? 0);
$oldLokasi = (int) ($oldInput['id_lokasi'] ?? 0);
$oldKode = (string) ($oldInput['kode_barang'] ?? '');
$oldNama = (string) ($oldInput['nama_label'] ?? '');
$oldKondisi = (string) ($oldInput['kondisi'] ?? KONDISI_BAIK);

$masterModel = new MasterDataModel();
$categoris = $masterModel->allCategories(true);
$allTypes = $masterModel->allFacilityTypes();
$allLocations = $masterModel->allLocations(true);
$kondisiList = KONDISI_LIST;

$typesByCategory = [];
foreach ($allTypes as $type) {
    $typesByCategory[(int) ($type['id_kategori'] ?? 0)][] = $type;
}

$flashes = Helper::allFlash();

$pageTitle = 'Tambah Barang';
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
      <div class="titles"><h1 class="t-display-m">Tambah Barang</h1><p class="secondary">Daftarkan barang baru agar dapat dipilih mahasiswa saat membuat laporan.</p></div>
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
<form id="item-form" method="post" action="<?= Helper::url('/pages/admin/tambah-barang.php') ?>" data-done="Barang baru berhasil disimpan." novalidate>
  <?= Helper::csrfField() ?>
  <input type="hidden" name="action" value="store_item">
  <input type="hidden" name="return_to" value="/pages/admin/tambah-barang.php">
  <div class="form-row"><div class="field"><label for="f-kode">Kode Barang</label>
  <input class="input" id="f-kode" name="kode_barang" type="text" placeholder="mis. KOM-001" value="<?= Helper::e($oldKode) ?>" required maxlength="20"></div><div class="field"><label for="f-nama">Nama Barang</label>
  <input class="input" id="f-nama" name="nama_label" type="text" placeholder="Nama lengkap barang" value="<?= Helper::e($oldNama) ?>" required maxlength="120"></div></div>
  <div class="field"><label for="f-kategori">Kategori</label><select class="select" id="f-kategori" name="id_kategori" required><option value="">Pilih kategori</option><?php foreach ($categoris as $cat): ?><option value="<?= (int) ($cat['id_kategori'] ?? 0) ?>"<?= (int) ($cat['id_kategori'] ?? 0) === $oldKategori ? ' selected' : '' ?>><?= Helper::e($cat['nama_kategori'] ?? '') ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="id_jenis" required><option value="">Pilih jenis fasilitas</option><?php foreach (($typesByCategory[$oldKategori] ?? []) as $type): ?><option value="<?= (int) ($type['id_jenis'] ?? 0) ?>"<?= (int) ($type['id_jenis'] ?? 0) === $oldJenis ? ' selected' : '' ?>><?= Helper::e($type['nama_fasilitas'] ?? '') ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-kondisi">Kondisi</label><select class="select" id="f-kondisi" name="kondisi" required><?php foreach ($kondisiList as $k): ?><option value="<?= Helper::e($k) ?>"<?= $oldKondisi === $k ? ' selected' : '' ?>><?= Helper::e($k) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-lokasi">Lokasi</label><select class="select" id="f-lokasi" name="id_lokasi" required><option value="">Pilih lokasi</option><?php foreach ($allLocations as $loc): ?><option value="<?= (int) ($loc['id_lokasi'] ?? 0) ?>"<?= (int) ($loc['id_lokasi'] ?? 0) === $oldLokasi ? ' selected' : '' ?>><?= Helper::e(($loc['gedung'] ?? '-') . ' · Lantai ' . ($loc['lantai'] ?? '-') . ' · ' . ($loc['nama_ruangan'] ?? '-')) ?></option><?php endforeach; ?></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/admin/data-barang.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Barang</button></div>
</form>
  </div>
  <aside class="card info-card"><h2 class="t-headline-sm">Alur Pendataan Barang</h2><div class="hint-list"><div class="hint-item"><span class="num">1</span><span>Pilih kategori lalu jenis fasilitas yang tersedia.</span></div><div class="hint-item"><span class="num">2</span><span>Tentukan lokasi penempatan barang.</span></div><div class="hint-item"><span class="num">3</span><span>Masukkan kode barang dan nama barang.</span></div><div class="hint-item"><span class="num">4</span><span>Simpan. Barang langsung dapat dipilih mahasiswa.</span></div></div></aside>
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
