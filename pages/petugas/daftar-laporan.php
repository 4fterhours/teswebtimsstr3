<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';

$currentUser = Auth::guard(['Petugas']);

$rawSearch = $_GET['q'] ?? '';
$search = is_string($rawSearch) ? trim($rawSearch) : '';

// Antrean verifikasi (Menunggu) sebagai tampilan awal; chip lain mengikuti
// kemampuan PRD §6.6 (lihat seluruh laporan + filter status).
$rawStatus = $_GET['status'] ?? '';
$status = is_string($rawStatus) ? trim($rawStatus) : STATUS_LAPORAN_MENUNGGU;
if ($status === '') {
    $status = STATUS_LAPORAN_MENUNGGU;
}
if ($status !== 'Semua' && !in_array($status, STATUS_LAPORAN_LIST, true)) {
    $status = STATUS_LAPORAN_MENUNGGU;
}

$reportModel = new ReportModel();
$limit = 10;

// Kebijakan visibilitas PRD §4.2/§6.6: seluruh petugas melihat seluruh
// laporan yang masuk — TANPA filter id_petugas pada query, pencarian,
// pagination, maupun jumlah. Penugasan ditampilkan sebagai badge agar
// jelas laporan "Belum Ditugaskan", "Ditugaskan kepada Anda", atau
// "Ditugaskan kepada [Nama]"; hak aksi Verifikasi/Tolak tetap
// dikendalikan di halaman detail (validasi server-side).
$myId = (int) ($currentUser['id_user'] ?? 0);

$filters = [
    'search'         => $search !== '' ? $search : null,
    'status_laporan' => $status !== 'Semua' ? $status : null,
];

$totalReports = $reportModel->countAll($filters);
$totalPages = max(1, (int) ceil($totalReports / $limit));

$pageRaw = $_GET['page'] ?? '1';
$page = 1;
if (is_string($pageRaw) && preg_match('/^[1-9][0-9]*$/', $pageRaw)) {
    $page = (int) $pageRaw;
}
if ($page > $totalPages) {
    $page = $totalPages;
}

$reports = $reportModel->all(array_merge($filters, [
    'limit'  => $limit,
    'offset' => ($page - 1) * $limit,
    'sort'   => 'terbaru',
]));

$flashes = Helper::allFlash();

$pageTitle = 'Daftar Laporan';
$activeMenu = 'daftar-laporan';

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];

$kondisiMap = [
    KONDISI_BAIK   => 'Baik',
    KONDISI_RINGAN => 'Rusak Ringan',
    KONDISI_BERAT  => 'Rusak Berat',
];

$emptyMessage = ($status === STATUS_LAPORAN_MENUNGGU && $search === '')
    ? 'Tidak ada laporan yang perlu diverifikasi saat ini.'
    : 'Tidak ada data yang cocok dengan pencarian Anda.';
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
<body data-page="daftar-laporan" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Daftar Laporan</h1><p class="secondary">Periksa, verifikasi, atau tolak laporan kerusakan yang masuk.</p></div>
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

    <div class="stack">
        <form method="GET" class="filters">
            <div class="searchbox"><span class="material-symbols-rounded" aria-hidden="true">search</span><input class="input" type="search" name="q" placeholder="Cari kode laporan atau nama barang" aria-label="Cari kode laporan atau nama barang" value="<?= Helper::e($search) ?>"></div>
            <div class="chips">
                <input type="hidden" name="status" value="<?= Helper::e($status) ?>">
                <?php foreach (['Semua', STATUS_LAPORAN_MENUNGGU, STATUS_LAPORAN_DIVERIFIKASI, STATUS_LAPORAN_DIPROSES, STATUS_LAPORAN_SELESAI, STATUS_LAPORAN_DITOLAK] as $s):
                    $isActive = ($status === $s);
                ?>
                <button type="button" class="chip<?= $isActive ? ' active' : '' ?>" onclick="this.form.status.value='<?= Helper::e($s) ?>';this.form.submit();" aria-pressed="<?= $isActive ? 'true' : 'false' ?>"><?= Helper::e($s) ?></button>
                <?php endforeach; ?>
            </div>
        </form>
        <div class="card flush">
            <div class="table-wrap"><table id="tbl-laporan" style="min-width:960px"><thead><tr><th scope='col'>Kode Laporan</th><th scope='col'>Barang</th><th scope='col'>Pelapor</th><th scope='col'>Lokasi</th><th scope='col'>Tanggal</th><th scope='col'>Kondisi</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
                <?php if ($reports === []): ?>
                <tr class="empty-row"><td colspan="8"><?= Helper::e($emptyMessage) ?></td></tr>
                <?php else: ?>
                <?php foreach ($reports as $report):
                    $st = (string) ($report['status_laporan'] ?? '');
                    $badgeClass = $statusBadgeMap[$st] ?? '';
                    $kondisiLabel = $kondisiMap[(string) ($report['kondisi'] ?? '')] ?? '-';
                    $ts = strtotime((string) ($report['created_at'] ?? ''));

                    $idPetugasRow = ($report['id_petugas'] ?? null) !== null ? (int) $report['id_petugas'] : null;
                    if ($idPetugasRow === null) {
                        $assignmentLabel = 'Belum Ditugaskan';
                    } elseif ($idPetugasRow === $myId) {
                        $assignmentLabel = 'Ditugaskan kepada Anda';
                    } else {
                        $assignedName = trim((string) ($report['nama_petugas'] ?? ''));
                        $assignmentLabel = 'Ditugaskan kepada ' . ($assignedName !== '' ? $assignedName : ('Petugas #' . $idPetugasRow));
                    }
                ?>
                <tr>
                    <td><?= Helper::e($report['kode_laporan'] ?? '') ?></td>
                    <td><?= Helper::e($report['kode_barang'] ?? '') ?> · <?= Helper::e($report['nama_label'] ?? '') ?></td>
                    <td><?= Helper::e($report['nama_pelapor'] ?? '') ?></td>
                    <td><?= Helper::e($report['gedung'] ?? '') ?>, <?= Helper::e($report['nama_ruangan'] ?? '') ?></td>
                    <td><?= ($ts > 0) ? date('d M Y', $ts) : '-' ?></td>
                    <td><?= Helper::e($kondisiLabel) ?></td>
                    <td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($st) ?></span><div style="margin-top:6px"><span class="badge nonaktif" style="white-space:normal"><?= Helper::e($assignmentLabel) ?></span></div></td>
                    <td class="actions"><div class="row"><a class="icon-btn" href="detail-laporan.php?id=<?= (int) ($report['id_laporan'] ?? 0) ?>" aria-label="Lihat detail" title="Lihat detail"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a></div></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody></table></div>
            <div class="pager"><span class="t-caption muted">Menampilkan <?= count($reports) ?> dari <?= number_format($totalReports, 0, ',', '.') ?> laporan</span>
            <div class="pages">
            <?php
            for ($i = 1; $i <= $totalPages; $i++):
                $linkParams = [];
                if ($search !== '') $linkParams['q'] = $search;
                if ($status !== 'Semua') $linkParams['status'] = $status;
                if ($i > 1) $linkParams['page'] = $i;

                $isActive = ($page === $i);
            ?>
            <a href="?<?= Helper::e(http_build_query($linkParams)) ?>" class="page-btn<?= $isActive ? ' active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            </div></div>
        </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
