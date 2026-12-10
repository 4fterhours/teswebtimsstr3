<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);
$namaDepan = preg_split('/\s+/u', trim((string) ($currentUser['nama'] ?? '')))[0] ?? 'Mahasiswa';

$idPelapor = (int) ($currentUser['id_user'] ?? 0);
if ($idPelapor < 1) {
    Helper::flash('error', 'Sesi Anda tidak valid. Silakan masuk kembali.');
    Helper::redirect('/pages/auth/login.php');
}

// Laporan terbaru milik mahasiswa yang sedang login (maks. 5).
$reportModel = new ReportModel();

// Statistik kartu — selalu dibatasi id_pelapor mahasiswa yang sedang login.
$stats = $reportModel->statsSummaryByPelapor($idPelapor);

$latestReports = $reportModel->all([
    'id_pelapor' => $idPelapor,
    'limit'      => 5,
    'sort'       => 'terbaru',
]);

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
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
<body data-page="dashboard" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Halo, <?= Helper::e($namaDepan) ?></h1><p class="secondary">Pantau laporan kerusakan fasilitas Anda di sini.</p></div>
      <div class="actions"><a class="btn btn-primary" href="buat-laporan.php" ><span class="material-symbols-rounded" aria-hidden="true">add_circle</span>Buat Laporan</a></div>
    </div>
    <section class="stats" aria-label="Ringkasan">
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">assignment</span></span><span class="t-label-md secondary">Total Laporan</span></div><div class="t-display"><?= number_format((int) ($stats['total'] ?? 0), 0, ',', '.') ?></div></div>
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">hourglass_top</span></span><span class="t-label-md secondary">Laporan Menunggu</span></div><div class="t-display"><?= number_format((int) ($stats['menunggu'] ?? 0), 0, ',', '.') ?></div></div>
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">build</span></span><span class="t-label-md secondary">Laporan Diproses</span></div><div class="t-display"><?= number_format((int) ($stats['diproses'] ?? 0), 0, ',', '.') ?></div></div>
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></span><span class="t-label-md secondary">Laporan Selesai</span></div><div class="t-display"><?= number_format((int) ($stats['selesai'] ?? 0), 0, ',', '.') ?></div></div>
    </section>
    <div class="card flush">
        <div class="card-head"><h2 class="t-headline-sm">Laporan Terbaru</h2><a class="t-label-md primary-text" href="riwayat-laporan.php">Lihat semua</a></div>
        <div class="table-wrap"><table id="tbl-dashboard" class="min-w-760"><thead><tr><th scope='col'>Kode Laporan</th><th scope='col'>Barang</th><th scope='col'>Lokasi</th><th scope='col'>Tanggal</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
        <?php if ($latestReports === []): ?>
        <tr class="empty-row"><td colspan="6">Anda belum mengirim laporan apa pun.</td></tr>
        <?php else: ?>
        <?php foreach ($latestReports as $report):
            $st = (string) ($report['status_laporan'] ?? '');
            $badgeClass = $statusBadgeMap[$st] ?? '';
            $ts = strtotime((string) ($report['created_at'] ?? ''));
        ?>
        <tr><td><?= Helper::e($report['kode_laporan'] ?? '') ?></td><td><?= Helper::e($report['kode_barang'] ?? '') ?> · <?= Helper::e($report['nama_label'] ?? '') ?></td><td><?= Helper::e($report['gedung'] ?? '') ?>, <?= Helper::e($report['nama_ruangan'] ?? '') ?></td><td><?= ($ts > 0) ? date('d M Y', $ts) : '-' ?></td><td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($st) ?></span></td><td class="actions"><div class="row"><a class="icon-btn" href="detail-laporan.php?id=<?= (int) ($report['id_laporan'] ?? 0) ?>" aria-label="Lihat detail" title="Lihat detail"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a></div></td></tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody></table></div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
