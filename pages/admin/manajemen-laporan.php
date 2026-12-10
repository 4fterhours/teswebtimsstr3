<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';

$currentUser = Auth::guard(['Admin']);

$search = $_GET['q'] ?? '';
if (is_array($search)) {
    $search = '';
}
$search = trim((string) $search);

$status = $_GET['status'] ?? '';
if (is_array($status)) {
    $status = 'Semua';
}
$status = trim((string) $status);
if ($status !== 'Semua' && !in_array($status, STATUS_LAPORAN_LIST, true)) {
    $status = 'Semua';
}

$reportModel = new ReportModel();
$limit = 10;

$filtersCount = [
    'search' => $search !== '' ? $search : null,
    'status_laporan' => $status !== 'Semua' ? $status : null,
];

$totalReports = $reportModel->countAll($filtersCount);
$totalPages = max(1, (int) ceil($totalReports / $limit));

$pageRaw = $_GET['page'] ?? '1';
$page = 1;
if (is_string($pageRaw) && preg_match('/^[1-9][0-9]*$/', $pageRaw)) {
    $page = (int) $pageRaw;
}

if ($page > $totalPages) {
    $page = $totalPages;
}

$filtersAll = array_merge($filtersCount, [
    'limit' => $limit,
    'offset' => ($page - 1) * $limit,
    'sort' => 'terbaru'
]);

$reports = $reportModel->all($filtersAll);

$pageTitle = 'Manajemen Laporan';
$activeMenu = 'manajemen-laporan';

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];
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
<body data-page="manajemen" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Manajemen Laporan</h1><p class="secondary">Cari, filter, dan pantau seluruh laporan beserta riwayat perubahan statusnya.</p></div>
    </div>
<div class="stack">
<form method="GET" class="filters">
<div class="searchbox"><span class="material-symbols-rounded" aria-hidden="true">search</span><input class="input" type="search" name="q" placeholder="Cari kode laporan, barang, atau pelapor" aria-label="Cari kode laporan, barang, atau pelapor" value="<?= Helper::e($search) ?>"></div>
<div class="chips">
<input type="hidden" name="status" value="<?= Helper::e($status ?: 'Semua') ?>">
<?php foreach (['Semua', ...STATUS_LAPORAN_LIST] as $s):
    $isActive = ($status === $s) || ($status === '' && $s === 'Semua');
?>
<button type="button" class="chip<?= $isActive ? ' active' : '' ?>" onclick="this.form.status.value='<?= Helper::e($s) ?>';this.form.submit();" aria-pressed="<?= $isActive ? 'true' : 'false' ?>"><?= $s ?></button>
<?php endforeach; ?>
</div>
</form>
<div class="card flush"><div class="table-wrap"><table id="tbl-manajemen" style="min-width:980px"><thead><tr><th scope='col'>Kode Laporan</th><th scope='col'>Barang</th><th scope='col'>Pelapor</th><th scope='col'>Petugas</th><th scope='col'>Lokasi</th><th scope='col'>Tanggal</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
<?php if ($reports === []): ?>
<tr class="empty-row"><td colspan="8">Tidak ada data yang cocok dengan pencarian Anda.</td></tr>
<?php else: ?>
<?php foreach ($reports as $report): ?>
<tr data-item>
<td><?= Helper::e($report['kode_laporan']) ?></td>
<td><?= Helper::e($report['kode_barang']) ?> · <?= Helper::e($report['nama_label']) ?></td>
<td><?= Helper::e($report['nama_pelapor']) ?></td>
<td><?= Helper::e($report['nama_petugas'] ?? '-') ?></td>
<td><?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></td>
<td><?php
    $ts = strtotime((string) ($report['created_at'] ?? ''));
    echo ($ts > 0) ? date('d M Y', $ts) : '-';
?></td>
<td><?php
    $st = (string) ($report['status_laporan'] ?? '');
    $badgeClass = $statusBadgeMap[$st] ?? '';
?><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($st) ?></span></td>
<td class="actions"><div class="row"><a class="icon-btn" href="detail-laporan.php?id=<?= (int) $report['id_laporan'] ?>" aria-label="Lihat detail" title="Lihat detail"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a></div></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody></table></div><div class="pager"><span class="t-caption muted">Menampilkan <?= count($reports) ?> dari <?= number_format($totalReports, 0, ',', '.') ?> laporan</span>
<div class="pages">
<?php
for ($i = 1; $i <= $totalPages; $i++):
    $linkParams = [];
    if ($search !== '') $linkParams['q'] = $search;
    if ($status !== 'Semua') $linkParams['status'] = $status;
    if ($i > 1) $linkParams['page'] = $i;

    $isActive = ($page === $i);
?>
<a href="?<?= http_build_query($linkParams) ?>" class="page-btn<?= $isActive ? ' active' : '' ?>"><?= $i ?></a>
<?php endfor; ?>
</div></div></div>
</div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
