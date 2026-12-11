<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

$pageTitle = 'Tambah Barang';
$activeMenu = 'data-barang';

$masterModel = new MasterDataModel();
$jenisOptions = $masterModel->allFacilityTypes(null, true);
$lokasiOptions = $masterModel->allLocations(true);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | <?= Helper::e(APP_NAME) ?></title>
<meta name="description" content="<?= Helper::e(APP_NAME) ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css?v=2">
</head>
<body data-page="form-barang" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Tambah Barang</h1><p class="secondary">Daftarkan barang baru agar dapat dipilih mahasiswa saat membuat laporan.</p></div>
    </div>
<div class="split">
<div class="card" style="gap:18px;padding:28px">
<form id="item-form" method="post" action="<?= Helper::url('/pages/petugas/tambah-barang.php') ?>" data-done="Barang baru berhasil disimpan." novalidate style="display:contents">
  <?= Helper::csrfField() ?>
  <input type="hidden" name="action" value="create_item">
  <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="id_jenis" required><option value="">Pilih jenis fasilitas</option><?php foreach ($jenisOptions as $jenis): ?><option value="<?= (int) ($jenis['id_jenis'] ?? 0) ?>"><?= Helper::e($jenis['nama_fasilitas'] ?? '') ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-lokasi">Lokasi Penempatan</label><select class="select" id="f-lokasi" name="id_lokasi" required><option value="">Pilih lokasi</option><?php foreach ($lokasiOptions as $lokasi): ?><option value="<?= (int) ($lokasi['id_lokasi'] ?? 0) ?>"><?= Helper::e(($lokasi['gedung'] ?? '') . ', ' . ($lokasi['nama_ruangan'] ?? '')) ?></option><?php endforeach; ?></select></div>
  <div class="form-row"><div class="field"><label for="f-kode">Kode Inventaris</label>
  <input class="input" id="f-kode" name="kode_barang" type="text" placeholder="mis. AC-003" value="" required maxlength="20"></div><div class="field"><label for="f-nama">Nama / Identitas Barang</label>
  <input class="input" id="f-nama" name="nama_label" type="text" placeholder="mis. AC Split 2 PK" value="" required maxlength="120"></div></div>
  <div class="field"><label for="f-kondisi">Kondisi Barang</label><select class="select" id="f-kondisi" name="kondisi" required><option value="">Pilih kondisi</option><option value="baik">Baik</option><option value="ringan">Rusak Ringan</option><option value="berat">Rusak Berat</option></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= Helper::url('/pages/petugas/data-barang.php') ?>">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Barang</button></div>
</form>
<aside class="card"><h2 class="t-headline-sm">Alur Pendataan Barang</h2><div class="hint-list"><div class="hint-item"><span class="num">1</span><span>Pilih jenis fasilitas yang tersedia.</span></div><div class="hint-item"><span class="num">2</span><span>Tentukan lokasi penempatan barang.</span></div><div class="hint-item"><span class="num">3</span><span>Masukkan kode inventaris dan identitas barang.</span></div><div class="hint-item"><span class="num">4</span><span>Simpan. Barang langsung dapat dipilih mahasiswa.</span></div></div></aside>
</div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>