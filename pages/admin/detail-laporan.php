<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/models/UserModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

// Handle POST request before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

// Get report ID from GET
$rawId = $_GET['id'] ?? '';
$idLaporan = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($idLaporan === false || $idLaporan === null) {
    Helper::flash('error', 'ID laporan tidak valid.');
    Helper::redirect('/pages/admin/manajemen-laporan.php');
}

$reportModel = new ReportModel();
$report = $reportModel->find($idLaporan);

if ($report === null) {
    Helper::flash('error', 'Laporan tidak ditemukan.');
    Helper::redirect('/pages/admin/manajemen-laporan.php');
}

// Fetch related data
$photos = $reportModel->photos($idLaporan);
$history = $reportModel->history($idLaporan);

// Get active petugas for assignment dropdown
$userModel = new UserModel();
$petugasList = $userModel->getByRole(ROLE_PETUGAS, STATUS_AKUN_AKTIF);

// Current status and badge mapping
$statusSaatIni = (string) $report['status_laporan'];

// Status badge mapping
$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];
$badgeClass = $statusBadgeMap[$statusSaatIni] ?? '';

// Format date helper
$fmtDate = fn($val) => ($ts = strtotime((string) $val)) > 0 ? date('d M Y', $ts) : '-';
$fmtDateTime = fn($val) => ($ts = strtotime((string) $val)) > 0 ? date('d M Y · H:i', $ts) : '-';

// Preserve query params for back navigation
$returnTo = Helper::url('/pages/admin/detail-laporan.php?id=' . $idLaporan);
$pageTitle = 'Detail Laporan ' . Helper::e($report['kode_laporan']);
$activeMenu = 'manajemen-laporan';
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
      <div class="titles">
        <h1 class="t-display-m"><?= Helper::e($report['kode_laporan']) ?></h1>
        <p class="secondary"><?= Helper::e($report['kode_barang'] ?? '') ?> · <?= Helper::e($report['gedung'] ?? '') ?>, <?= Helper::e($report['nama_ruangan'] ?? '') ?></p>
      </div>
      <div class="actions">
        <span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($statusSaatIni) ?></span>
        <a class="btn btn-secondary" href="manajemen-laporan.php" ><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Kembali</a>
      </div>
    </div>

    <div class="split wide-side">
      <div class="stack">
        <section class="card">
          <h2 class="t-headline-sm">Informasi Laporan</h2>
          <div class="kv-grid">
            <div class="kv"><div class="k">Pelapor</div><div class="v"><?= Helper::e($report['nama_pelapor'] ?? '-') ?></div></div>
            <div class="kv"><div class="k">NIM</div><div class="v"><?= Helper::e($report['nim_pelapor'] ?? '-') ?></div></div>
            <div class="kv"><div class="k">Kode Inventaris</div><div class="v"><?= Helper::e($report['kode_barang'] ?? '-') ?></div></div>
            <div class="kv"><div class="k">Barang</div><div class="v"><?= Helper::e($report['nama_label'] ?? '-') ?></div></div>
            <div class="kv"><div class="k">Kategori</div><div class="v"><?= Helper::e($report['nama_kategori'] ?? '-') ?></div></div>
            <div class="kv"><div class="k">Lokasi</div><div class="v"><?= Helper::e($report['gedung'] ?? '') ?>, <?= Helper::e($report['nama_ruangan'] ?? '') ?></div></div>
            <div class="kv"><div class="k">Tanggal Lapor</div><div class="v"><?= $fmtDate($report['created_at'] ?? '') ?></div></div>
            <div class="kv"><div class="k">Prioritas</div><div class="v"><span class="badge <?= strtolower(Helper::e($report['prioritas'] ?? '')) ?>"><i></i><?= Helper::e($report['prioritas'] ?? '-') ?></span></div></div>
            <div class="kv"><div class="k">Status</div><div class="v"><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($statusSaatIni) ?></span></div></div>
            <div class="kv"><div class="k">Petugas Ditugaskan</div><div class="v"><?= Helper::e($report['nama_petugas'] ?? 'Belum ditugaskan') ?></div></div>
          </div>
          <div class="kv">
            <div class="k">Deskripsi Kerusakan</div>
            <div class="v"><?= nl2br(Helper::e($report['deskripsi'] ?? '')) ?></div>
          </div>
        </section>

        <section class="card">
          <h2 class="t-headline-sm">Foto Kerusakan</h2>
          <?php if ($photos === []): ?>
            <div class="empty-state">
              <span class="material-symbols-rounded" aria-hidden="true">photo_library</span>
              <p>Tidak ada foto bukti untuk laporan ini.</p>
            </div>
          <?php else: ?>
            <div class="photos">
              <?php foreach ($photos as $photo): ?>
                <div class="photo">
                  <a href="<?= Helper::e(BASE_URL . '/' . $photo['path_file']) ?>" target="_blank" rel="noopener" aria-label="Lihat foto bukti">
                    <img src="<?= Helper::e(BASE_URL . '/' . $photo['path_file']) ?>" alt="Foto bukti kerusakan" loading="lazy">
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <div class="stack">
        <!-- Form Update Status -->
        <form class="card" method="POST" action="<?= Helper::e($returnTo) ?>" data-confirm-form="true">
          <input type="hidden" name="action" value="update_report_status">
          <input type="hidden" name="id_laporan" value="<?= (int) $idLaporan ?>">
          <input type="hidden" name="return_to" value="<?= Helper::e($returnTo) ?>">
          <?= Helper::csrfField() ?>
          <h2 class="t-headline-sm">Ubah Status Laporan</h2>

          <div class="field">
            <label for="status">Status Baru</label>
            <select class="select" id="status" name="status" required>
              <option value="">Pilih status</option>
              <?php foreach (STATUS_LAPORAN_LIST as $option): ?>
                <option value="<?= Helper::e($option) ?>"><?= Helper::e($option) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="catatan">Catatan Perubahan Status</label>
            <textarea class="textarea" id="catatan" name="catatan" rows="3" placeholder="Wajib diisi untuk status Ditolak. Opsional untuk status lain."></textarea>
            <p class="t-caption muted" id="catatan-hint">Catatan wajib diisi jika memilih status <strong>Ditolak</strong>.</p>
          </div>

<div class="field">
            <label for="id_petugas">Petugas (Opsional)</label>
            <select class="select" id="id_petugas" name="id_petugas">
              <option value="">Tidak mengubah penugasan petugas</option>
              <option value="0">Hapus penugasan petugas</option>
              <?php foreach ($petugasList as $petugas): ?>
                <option value="<?= (int) $petugas['id_user'] ?>" <?= ($report['id_petugas'] ?? 0) === (int) $petugas['id_user'] ? 'selected' : '' ?>>
                  <?= Helper::e($petugas['nama'] ?? '') ?> (<?= Helper::e($petugas['nim_nip'] ?? '') ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <p class="t-caption muted">Penghapusan penugasan dilakukan melalui form <strong>Assign Petugas</strong> yang terpisah di bawah ini.</p>
            <p class="t-caption muted">Pilih petugas untuk ditugaskan, atau "Hapus penugasan" untuk mengosongkan.</p>
          </div>

          <div class="actions" style="margin-top: 1rem;">
            <button class="btn btn-primary" type="submit" data-confirm="Konfirmasi mengubah status laporan?" data-confirm-title="Ubah Status">
              <span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Perubahan
            </button>
          </div>
        </form>

        <!-- Form Assign Petugas (Separate) -->
        <form class="card" method="POST" action="<?= Helper::e($returnTo) ?>" data-confirm-form="true">
          <input type="hidden" name="action" value="assign_petugas">
          <input type="hidden" name="id_laporan" value="<?= (int) $idLaporan ?>">
          <input type="hidden" name="return_to" value="<?= Helper::e($returnTo) ?>">
          <?= Helper::csrfField() ?>
          <h2 class="t-headline-sm">Tugaskan Petugas</h2>

          <div class="field">
            <label for="assign_petugas">Petugas</label>
            <select class="select" id="assign_petugas" name="id_petugas" required>
              <option value="">Pilih petugas</option>
              <option value="0">Hapus penugasan petugas</option>
              <?php foreach ($petugasList as $petugas): ?>
                <option value="<?= (int) $petugas['id_user'] ?>" <?= ($report['id_petugas'] ?? 0) === (int) $petugas['id_user'] ? 'selected' : '' ?>>
                  <?= Helper::e($petugas['nama'] ?? '') ?> (<?= Helper::e($petugas['nim_nip'] ?? '') ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="actions" style="margin-top: 1rem;">
            <button class="btn btn-primary" type="submit" data-confirm="Konfirmasi mengubah penugasan petugas?" data-confirm-title="Tugaskan Petugas">
              <span class="material-symbols-rounded" aria-hidden="true">assignment_ind</span>Simpan Penugasan
            </button>
          </div>
        </form>

        <!-- Riwayat Status -->
        <section class="card">
          <h2 class="t-headline-sm">Riwayat Perubahan Status</h2>
          <?php if ($history === []): ?>
            <div class="empty-state">
              <span class="material-symbols-rounded" aria-hidden="true">history</span>
              <p>Belum ada riwayat perubahan status.</p>
            </div>
          <?php else: ?>
            <div class="timeline">
              <?php foreach ($history as $item): ?>
                <div class="tl-item">
                  <?php
                    $histBadge = $statusBadgeMap[$item['status_baru'] ?? ''] ?? '';
                    $prevStatus = $item['status_sebelumnya'] ?? '—';
                    $newStatus = $item['status_baru'] ?? '—';
                    $actor = $item['nama_user'] ?? 'Sistem';
                    $role = $item['nama_role'] ?? '';
                  ?>
                  <span class="tl-dot <?= Helper::e($histBadge) ?>"></span>
                  <div class="tl-body">
                    <span class="badge <?= Helper::e($histBadge) ?>"><i></i><?= Helper::e($newStatus) ?></span>
                    <?php if ($item['catatan']): ?>
                      <p class="secondary"><?= nl2br(Helper::e($item['catatan'])) ?></p>
                    <?php endif; ?>
                    <span class="t-caption muted">
                      <?= $fmtDateTime($item['created_at']) ?>
                      <?php if ($actor !== 'Sistem'): ?>· <?= Helper::e($actor) ?> (<?= Helper::e($role) ?>)<?php endif; ?>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
<script src="../../assets/js/pages/admin/detail-laporan.js"></script>
</body>
</html>