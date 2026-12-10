<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

$data = AdminController::getDashboardData();

$pageTitle = 'Dashboard Admin';
$activeMenu = 'dashboard';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | <?= APP_NAME ?></title>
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
      <div class="titles"><h1 class="t-display-m">Dashboard Admin</h1><p class="secondary">Pantau seluruh aktivitas pelaporan dan statistik fasilitas kampus.</p></div>
      <div class="actions"><a class="btn btn-primary" href="manajemen-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">assignment</span>Manajemen Laporan</a></div>
    </div>
    <?php
    $statsSummary = $data['stats_summary'];
    $statsByCategory = $data['stats_by_category'];
    $latestReports = $data['latest_reports'];
    ?>
    <section class="stats" aria-label="Ringkasan">
      <div class="card stat">
        <div class="stat-top">
          <span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">assignment</span></span>
          <span class="t-label-md secondary">Total Laporan</span>
        </div>
        <div class="t-display"><?= number_format((int) ($statsSummary['total'] ?? 0), 0, ',', '.') ?></div>
      </div>
      <div class="card stat">
        <div class="stat-top">
          <span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">hourglass_top</span></span>
          <span class="t-label-md secondary">Menunggu</span>
        </div>
        <div class="t-display"><?= number_format((int) ($statsSummary['menunggu'] ?? 0), 0, ',', '.') ?></div>
      </div>
      <div class="card stat">
        <div class="stat-top">
          <span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">play_for_work</span></span>
          <span class="t-label-md secondary">Diproses</span>
        </div>
        <div class="t-display"><?= number_format((int) ($statsSummary['diproses'] ?? 0), 0, ',', '.') ?></div>
      </div>
      <div class="card stat">
        <div class="stat-top">
          <span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></span>
          <span class="t-label-md secondary">Selesai</span>
        </div>
        <div class="t-display"><?= number_format((int) ($statsSummary['selesai'] ?? 0), 0, ',', '.') ?></div>
      </div>
    </section>
    <div class="grid-2">
      <section class="card">
        <h2 class="t-headline-sm">Laporan per Status</h2>
        <div class="stack-sm" style="gap:14px">
          <?php
          $statusLabels = [
              STATUS_LAPORAN_MENUNGGU     => 'Menunggu',
              STATUS_LAPORAN_DIVERIFIKASI => 'Diverifikasi',
              STATUS_LAPORAN_DIPROSES     => 'Diproses',
              STATUS_LAPORAN_SELESAI      => 'Selesai',
              STATUS_LAPORAN_DITOLAK      => 'Ditolak',
          ];
          $totalAll = $statsSummary['total'] ?? 1;
          foreach ($statusLabels as $status => $label):
              $count = (int) ($statsSummary[$status] ?? 0);
              $width = $totalAll > 0 ? round(($count / $totalAll) * 100) : 0;
              $barClass = match($status) {
                  STATUS_LAPORAN_MENUNGGU     => 'menunggu',
                  STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
                  STATUS_LAPORAN_DIPROSES     => 'diproses',
                  STATUS_LAPORAN_SELESAI      => 'selesai',
                  STATUS_LAPORAN_DITOLAK      => 'ditolak',
                  default => '',
              };
          ?>
          <div class="bar-row">
            <span class="bar-label"><?= Helper::e($label) ?></span>
            <div class="bar-track" role="img" aria-label="<?= Helper::e($label) ?>: <?= $count ?>">
              <div class="bar-fill <?= Helper::e($barClass) ?>" data-w="<?= $width ?>"></div>
            </div>
            <span class="bar-val"><?= $count ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </section>
      <section class="card">
        <h2 class="t-headline-sm">Laporan per Kategori Fasilitas</h2>
        <div class="stack-sm" style="gap:14px">
          <?php
          if ($statsByCategory !== []):
              $maxCategory = max(array_column($statsByCategory, 'jumlah'));
              foreach ($statsByCategory as $cat):
                  $count = (int) $cat['jumlah'];
                  $width = $maxCategory > 0 ? round(($count / $maxCategory) * 100) : 0;
          ?>
          <div class="bar-row">
            <span class="bar-label"><?= Helper::e($cat['nama_kategori']) ?></span>
            <div class="bar-track" role="img" aria-label="<?= Helper::e($cat['nama_kategori']) ?>: <?= $count ?>">
              <div class="bar-fill" data-w="<?= $width ?>"></div>
            </div>
            <span class="bar-val"><?= $count ?></span>
          </div>
          <?php endforeach;
          else:
          ?>
          <p class="t-caption secondary">Belum ada data laporan per kategori.</p>
          <?php endif; ?>
        </div>
      </section>
    </div>
    <div class="card flush">
      <div class="card-head">
        <h2 class="t-headline-sm">Laporan Terbaru</h2>
        <a class="t-label-md primary-text" href="manajemen-laporan.php">Lihat semua</a>
      </div>
      <div class="table-wrap">
        <table id="tbl-dashboard" style="min-width:860px">
          <thead>
            <tr>
              <th scope="col">Kode Laporan</th>
              <th scope="col">Barang</th>
              <th scope="col">Pelapor</th>
              <th scope="col">Lokasi</th>
              <th scope="col">Tanggal</th>
              <th scope="col">Status</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($latestReports === []): ?>
            <tr class="empty-row" data-empty><td colspan="7">Belum ada laporan.</td></tr>
            <?php else: ?>
            <?php foreach ($latestReports as $report): ?>
            <?php
                $ts = strtotime((string) ($report['created_at'] ?? ''));
                $status = (string) ($report['status_laporan'] ?? '');
                $badgeClass = match($status) {
                    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
                    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
                    STATUS_LAPORAN_DIPROSES     => 'diproses',
                    STATUS_LAPORAN_SELESAI      => 'selesai',
                    STATUS_LAPORAN_DITOLAK      => 'ditolak',
                    default => '',
                };
            ?>
            <tr data-item data-cat="<?= Helper::e($status) ?>">
              <td><?= Helper::e($report['kode_laporan']) ?></td>
              <td><?= Helper::e($report['kode_barang']) ?> · <?= Helper::e($report['nama_label']) ?></td>
              <td><?= Helper::e($report['nama_pelapor']) ?></td>
              <td><?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></td>
              <td><?= ($ts > 0) ? date('d M Y', $ts) : '-' ?></td>
              <td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($status) ?></span></td>
              <td class="actions">
                <div class="row">
                  <a class="icon-btn" href="detail-laporan.php?id=<?= (int) ($report['id_laporan'] ?? 0) ?>" aria-label="Lihat detail" title="Lihat detail">
                    <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>