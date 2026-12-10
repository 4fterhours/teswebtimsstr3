<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);

$idPelapor = (int) ($currentUser['id_user'] ?? 0);
if ($idPelapor < 1) {
    Helper::flash('error', 'Sesi Anda tidak valid. Silakan masuk kembali.');
    Helper::redirect('/pages/auth/login.php');
}

$rawId = $_GET['id'] ?? '';
$idLaporan = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($idLaporan === false || $idLaporan === null) {
    Helper::flash('error', 'ID laporan tidak valid.');
    Helper::redirect('/pages/mahasiswa/riwayat-laporan.php');
}

$reportModel = new ReportModel();
$report = $reportModel->find((int) $idLaporan);

// Mahasiswa hanya boleh melihat laporan miliknya sendiri.
if ($report === null || (int) ($report['id_pelapor'] ?? 0) !== $idPelapor) {
    Helper::flash('error', 'Laporan tidak ditemukan atau bukan milik Anda.');
    Helper::redirect('/pages/mahasiswa/riwayat-laporan.php');
}

$photos = $reportModel->photos((int) $idLaporan);
$history = $reportModel->history((int) $idLaporan);

$statusSaatIni = (string) ($report['status_laporan'] ?? '');

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];
$badgeClass = $statusBadgeMap[$statusSaatIni] ?? '';

$kondisiMap = [
    KONDISI_BAIK   => 'Baik',
    KONDISI_RINGAN => 'Rusak Ringan',
    KONDISI_BERAT  => 'Rusak Berat',
];
$kondisiLabel = $kondisiMap[(string) ($report['kondisi'] ?? '')] ?? '-';

$fmtDate = static fn ($val): string => (($ts = strtotime((string) $val)) > 0) ? date('d M Y', $ts) : '-';
$fmtDateTime = static fn ($val): string => (($ts = strtotime((string) $val)) > 0) ? date('d M Y · H:i', $ts) : '-';

// Catatan penanganan terakhir dari petugas (riwayat tersusun menaik).
$catatanPetugas = null;
for ($i = count($history) - 1; $i >= 0; $i--) {
    $entry = $history[$i];
    $catatan = trim((string) ($entry['catatan'] ?? ''));
    if ($catatan !== '' && (string) ($entry['nama_role'] ?? '') === ROLE_PETUGAS) {
        $catatanPetugas = $catatan;
        break;
    }
}

$pageTitle = 'Detail Laporan ' . Helper::e($report['kode_laporan'] ?? '');
$activeMenu = 'riwayat';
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
<body data-page="detail" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m"><?= Helper::e($report['kode_laporan'] ?? '') ?></h1><p class="secondary"><?= Helper::e($report['nama_label'] ?? '') ?> · <?= Helper::e($report['gedung'] ?? '') ?>, <?= Helper::e($report['nama_ruangan'] ?? '') ?></p></div>
      <div class="actions"><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($statusSaatIni) ?></span><a class="btn btn-secondary" href="riwayat-laporan.php" ><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Kembali</a></div>
    </div>
    <div class="split wide-side">
        <div class="stack">
          <section class="card"><h2 class="t-headline-sm">Informasi Barang</h2>
            <div class="kv-grid"><div class="kv"><div class="k">Kode Inventaris</div><div class="v"><?= Helper::e($report['kode_barang'] ?? '-') ?></div></div><div class="kv"><div class="k">Jenis Fasilitas</div><div class="v"><?= Helper::e($report['nama_fasilitas'] ?? '-') ?></div></div><div class="kv"><div class="k">Kategori</div><div class="v"><?= Helper::e($report['nama_kategori'] ?? '-') ?></div></div><div class="kv"><div class="k">Lokasi</div><div class="v"><?= Helper::e($report['gedung'] ?? '-') ?>, Lantai <?= Helper::e($report['lantai'] ?? '-') ?>, <?= Helper::e($report['nama_ruangan'] ?? '-') ?></div></div><div class="kv"><div class="k">Tanggal Lapor</div><div class="v"><?= $fmtDate($report['created_at'] ?? '') ?></div></div><div class="kv"><div class="k">Kondisi Barang Kini</div><div class="v"><?= Helper::e($kondisiLabel) ?></div></div></div>
            <div class="kv"><div class="k">Deskripsi Kerusakan</div><div class="v"><?= nl2br(Helper::e($report['deskripsi'] ?? '')) ?></div></div>
          </section>
          <section class="card"><h2 class="t-headline-sm">Foto Kerusakan</h2>
            <?php if ($photos === []): ?>
            <div class="empty-state">
              <span class="material-symbols-rounded" aria-hidden="true">photo_library</span>
              <p>Belum ada foto bukti untuk laporan ini.</p>
            </div>
            <?php else: ?>
            <div class="photos">
              <?php foreach ($photos as $photo): ?>
              <div class="photo">
                <a href="<?= Helper::e(BASE_URL . '/' . (string) ($photo['path_file'] ?? '')) ?>" target="_blank" rel="noopener" aria-label="Lihat foto bukti">
                  <img src="<?= Helper::e(BASE_URL . '/' . (string) ($photo['path_file'] ?? '')) ?>" alt="Foto bukti kerusakan" loading="lazy">
                </a>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </section>
        </div>
        <div class="stack">
          <section class="card"><h2 class="t-headline-sm">Riwayat Status</h2>
            <?php if ($history === []): ?>
            <div class="empty-state">
              <span class="material-symbols-rounded" aria-hidden="true">history</span>
              <p>Belum ada riwayat perubahan status.</p>
            </div>
            <?php else: ?>
            <div class="timeline">
              <?php foreach ($history as $item):
                $histBadge = $statusBadgeMap[(string) ($item['status_baru'] ?? '')] ?? '';
                $actor = (string) ($item['nama_user'] ?? '');
              ?>
              <div class="tl-item"><span class="tl-dot <?= Helper::e($histBadge) ?>"></span><div class="tl-body"><span class="badge <?= Helper::e($histBadge) ?>"><i></i><?= Helper::e($item['status_baru'] ?? '') ?></span><?php if (trim((string) ($item['catatan'] ?? '')) !== ''): ?><p class="secondary"><?= nl2br(Helper::e($item['catatan'])) ?></p><?php endif; ?><span class="t-caption muted"><?= $fmtDateTime($item['created_at'] ?? '') ?><?= $actor !== '' ? ' · ' . Helper::e($actor) : '' ?></span></div></div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </section>
          <section class="card gap-10"><h2 class="t-headline-sm">Catatan Petugas</h2>
            <?php if ($catatanPetugas !== null): ?>
            <p class="secondary"><?= nl2br(Helper::e($catatanPetugas)) ?></p>
            <?php else: ?>
            <p class="secondary">Belum ada catatan penanganan dari petugas.</p>
            <?php endif; ?>
          </section>
        </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
