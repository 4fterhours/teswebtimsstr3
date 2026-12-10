<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/controllers/ReportController.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new ReportController())->handle();
}

// Pilihan barang aktif beserta jenis fasilitas dan lokasinya.
$facilityItemModel = new FacilityItemModel();
$optionRows = $facilityItemModel->options();

$jenisList = [];
$lokasiList = [];
$barangOptions = [];

foreach ($optionRows as $row) {
    $jenis = (string) ($row['nama_fasilitas'] ?? '');
    $lokasi = (string) ($row['gedung'] ?? '')
        . ', Lantai ' . (string) ($row['lantai'] ?? '')
        . ', ' . (string) ($row['nama_ruangan'] ?? '');

    if ($jenis !== '' && !in_array($jenis, $jenisList, true)) {
        $jenisList[] = $jenis;
    }
    if (!in_array($lokasi, $lokasiList, true)) {
        $lokasiList[] = $lokasi;
    }

    $barangOptions[] = [
        'id'     => (int) ($row['id_barang'] ?? 0),
        'kode'   => (string) ($row['kode_barang'] ?? ''),
        'nama'   => (string) ($row['nama_label'] ?? ''),
        'jenis'  => $jenis,
        'lokasi' => $lokasi,
    ];
}

sort($lokasiList, SORT_STRING);

// Batas unggahan diambil dari konfigurasi proyek (bukan asumsi).
$allowedMimeList = implode(',', array_keys(ALLOWED_IMAGE_MIME));
$allowedExtLabel = implode(', ', array_map(
    static fn (string $ext): string => strtoupper($ext),
    array_values(ALLOWED_IMAGE_MIME)
));
$maxSizeMb = (int) round(MAX_PHOTO_SIZE / 1048576);

$flashes = Helper::allFlash();

$pageTitle = 'Buat Laporan';
$activeMenu = 'buat-laporan';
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
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="buat-laporan" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Buat Laporan Kerusakan</h1><p class="secondary">Lengkapi formulir berikut. Kode laporan dibuat otomatis oleh sistem.</p></div>
    </div>

    <?php if ($flashes !== []): ?>
      <div class="stack-sm" style="margin-bottom:16px">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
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
          <div class="note" role="alert" style="<?= $flashStyle ?>">
            <span class="material-symbols-rounded" aria-hidden="true"><?= $flashIcon ?></span>
            <span><?= Helper::e($flash['message'] ?? '') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="split">
      <form class="card gap-18-p-28" id="report-form" method="post" enctype="multipart/form-data" novalidate>
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="store_report">
        <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="jenis"><option value="">Pilih jenis fasilitas (mis. AC, Proyektor)</option><?php foreach ($jenisList as $jenis): ?><option value="<?= Helper::e($jenis) ?>"><?= Helper::e($jenis) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="f-lokasi">Lokasi Fasilitas</label><select class="select" id="f-lokasi" name="lokasi"><option value="">Terisi otomatis setelah memilih barang</option><?php foreach ($lokasiList as $lokasi): ?><option value="<?= Helper::e($lokasi) ?>"><?= Helper::e($lokasi) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="f-barang">Barang / Kode Inventaris</label><select class="select" id="f-barang" name="barang"><option value="">Pilih barang terdaftar (mis. AC-001)</option><?php foreach ($barangOptions as $barang): ?><option value="<?= Helper::e($barang['kode']) ?>" data-id="<?= $barang['id'] ?>" data-jenis="<?= Helper::e($barang['jenis']) ?>" data-nama="<?= Helper::e($barang['nama']) ?>" data-lokasi="<?= Helper::e($barang['lokasi']) ?>"><?= Helper::e($barang['kode']) ?> · <?= Helper::e($barang['nama']) ?></option><?php endforeach; ?></select></div>
        <input type="hidden" name="id_barang" id="f-id-barang" value="">
        <div class="field"><label for="f-deskripsi">Deskripsi Kerusakan</label><textarea class="textarea" id="f-deskripsi" name="deskripsi" rows="5" placeholder="Jelaskan kondisi kerusakan secara jelas dan objektif..." required aria-describedby="deskripsi-error"></textarea><p class="field-error" id="deskripsi-error" role="alert"></p></div>
        <div class="field" id="field-foto"><span class="field-label" id="foto-label">Foto Bukti Kerusakan</span>
            <label class="dropzone" id="dropzone" tabindex="0" aria-describedby="foto-hint foto-error"><span class="material-symbols-rounded" aria-hidden="true">cloud_upload</span><span class="t-body-strong">Unggah foto bukti kerusakan</span><span class="t-caption muted" id="foto-hint">Format <?= Helper::e($allowedExtLabel) ?>, ukuran maksimal <?= $maxSizeMb ?> MB</span><input type="file" id="f-foto" name="photos[]" accept="<?= Helper::e($allowedMimeList) ?>" multiple data-allowed-mime="<?= Helper::e($allowedMimeList) ?>" data-max-size="<?= (int) MAX_PHOTO_SIZE ?>"></label>
            <div class="preview-grid" id="previews"></div>
            <p class="field-error" id="foto-error" role="alert"></p>
        </div>
        <div class="form-actions"><a class="btn btn-secondary" href="dashboard.php">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">send</span>Kirim Laporan</button></div>
      </form>
      <aside class="card" aria-label="Ringkasan barang">
        <h2 class="t-headline-sm">Ringkasan Barang</h2>
        <div class="stack-sm"><div class="kv"><div class="k">Kode Inventaris</div><div class="v" id="sum-kode">-</div></div><div class="kv"><div class="k">Jenis Fasilitas</div><div class="v" id="sum-jenis">-</div></div><div class="kv"><div class="k">Lokasi</div><div class="v" id="sum-lokasi">-</div></div></div>
        <div class="note waiting"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Status awal laporan adalah Menunggu hingga diverifikasi petugas.</span></div>
      </aside>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
<script src="../../assets/js/pages/mahasiswa/buat-laporan.js"></script>
</body>
</html>
