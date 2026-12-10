<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

// Tangani POST (Nonaktifkan barang) sebelum render — pola sama dengan
// pages/petugas/detail-laporan.php. Form mem-post ke halaman ini tanpa
// query string, sehingga wajib diproses sebelum validasi GET id di bawah;
// handle() selalu berakhir dengan redirect (exit) dan tujuan aksi barang
// adalah data-barang.php (PRG + flash).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

// Identitas barang: id_barang dari database adalah satu-satunya kunci sah.
// Kode/nama/lokasi BUKAN identitas unik dan tidak dibaca dari query string.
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

// Nilai tampilan diambil dari baris database (bukan dari parameter URL).
$kodeBarang = (string) ($item['kode_barang'] ?? '');
$namaBarang = (string) ($item['nama_label'] ?? '');
$jenisBarang = (string) ($item['nama_fasilitas'] ?? '');
$gedungBarang = (string) ($item['gedung'] ?? '');
$ruanganBarang = (string) ($item['nama_ruangan'] ?? '');
$lokasiBarang = trim($gedungBarang . ', ' . $ruanganBarang);
if ($lokasiBarang === '' || $lokasiBarang === ',') {
    $lokasiBarang = '-';
}
$kondisiBarang = (string) ($item['kondisi'] ?? '');

$pageTitle = 'Edit Barang';
$activeMenu = 'data-barang';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?> | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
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
      <div class="titles"><h1 class="t-display-m">Edit Barang</h1><p class="secondary">Perbarui identitas, lokasi, atau kondisi barang <?= Helper::e($kodeBarang) ?>.</p></div>
    </div>
<div class="split">
<div class="card" style="gap:18px;padding:28px">
<form id="item-form" data-done="Perubahan barang berhasil disimpan." novalidate style="display:contents">
  <input type="hidden" name="id" value="<?= $idBarang ?>">
  <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="jenis"><option value="">Pilih salah satu</option><?php $jenisOptions = ['AC', 'Proyektor', 'Komputer', 'Meja dan Kursi', 'Kran Air', 'Access Point']; foreach ($jenisOptions as $jenisOption): ?><option value="<?= Helper::e($jenisOption) ?>"<?= $jenisBarang === $jenisOption ? ' selected' : '' ?>><?= Helper::e($jenisOption) ?></option><?php endforeach; ?><?php if ($jenisBarang !== '' && !in_array($jenisBarang, $jenisOptions, true)): ?><option value="<?= Helper::e($jenisBarang) ?>" selected><?= Helper::e($jenisBarang) ?></option><?php endif; ?></select></div>
  <div class="field"><label for="f-lokasi">Lokasi Penempatan</label><select class="select" id="f-lokasi" name="lokasi"><option value="">Pilih salah satu</option><?php $lokasiOptions = ['Gedung A, Ruang 101', 'Gedung A, Ruang 201', 'Gedung B, Ruang Seminar', 'Gedung B, Lantai 2', 'Gedung C, Lantai 1', 'Laboratorium Komputer']; foreach ($lokasiOptions as $lokasiOption): ?><option value="<?= Helper::e($lokasiOption) ?>"<?= $lokasiBarang === $lokasiOption ? ' selected' : '' ?>><?= Helper::e($lokasiOption) ?></option><?php endforeach; ?><?php if ($lokasiBarang !== '-' && !in_array($lokasiBarang, $lokasiOptions, true)): ?><option value="<?= Helper::e($lokasiBarang) ?>" selected><?= Helper::e($lokasiBarang) ?></option><?php endif; ?></select></div>
  <div class="form-row"><div class="field"><label for="f-kode">Kode Inventaris</label>
<input class="input" id="f-kode" name="kode" type="text" placeholder="" value="<?= Helper::e($kodeBarang) ?>"></div><div class="field"><label for="f-nama">Nama / Identitas Barang</label>
<input class="input" id="f-nama" name="nama" type="text" placeholder="" value="<?= Helper::e($namaBarang) ?>"></div></div>
  <div class="field"><label for="f-kondisi">Kondisi Barang</label><select class="select" id="f-kondisi" name="kondisi"><option value="">Pilih kondisi</option><option value="<?= KONDISI_BAIK ?>"<?= $kondisiBarang === KONDISI_BAIK ? ' selected' : '' ?>>Baik</option><option value="<?= KONDISI_RINGAN ?>"<?= $kondisiBarang === KONDISI_RINGAN ? ' selected' : '' ?>>Rusak Ringan</option><option value="<?= KONDISI_BERAT ?>"<?= $kondisiBarang === KONDISI_BERAT ? ' selected' : '' ?>>Rusak Berat</option></select></div>
</form>
<div class="form-actions split">
    <form method="post" action="edit-barang.php"><?= Helper::csrfField() ?><input type="hidden" name="action" value="deactivate_item"><input type="hidden" name="id_barang" value="<?= $idBarang ?>"><button type="submit" class="btn btn-danger" data-confirm="Barang yang pernah memiliki laporan tidak dihapus permanen, hanya dinonaktifkan agar riwayat tetap terjaga." data-confirm-title="Nonaktifkan barang <?= Helper::e($kodeBarang) ?>?"><span class="material-symbols-rounded" aria-hidden="true">block</span>Nonaktifkan Barang</button></form>
    <div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn btn-secondary" href="data-barang.php">Batal</a><button class="btn btn-primary" type="submit" form="item-form"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Perubahan</button></div>
</div>
</div>
<aside class="card"><h2 class="t-headline-sm">Riwayat Laporan Barang</h2><div class="stack-sm"><div class="mini-item"><div><div class="t-body-strong">LPR-2611-012</div><div class="t-caption muted">29 Nov 2026</div></div><span class="badge menunggu"><i></i>Menunggu</span></div>
<div class="mini-item"><div><div class="t-body-strong">LPR-2610-002</div><div class="t-caption muted">28 Okt 2026</div></div><span class="badge selesai"><i></i>Selesai</span></div></div>
<div class="note verified"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Barang yang pernah memiliki laporan tidak dapat dihapus permanen. Gunakan Nonaktifkan agar riwayat tetap terjaga.</span></div></aside>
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
