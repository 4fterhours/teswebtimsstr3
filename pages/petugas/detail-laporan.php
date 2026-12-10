<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

// Tangani POST sebelum validasi GET apa pun. Form verifikasi mem-post ke
// detail-laporan.php tanpa query string, sehingga $_GET['id'] kosong saat
// submit — validasi GET di bawah akan salah menolak permintaan yang sah.
// Pola sama dengan pages/admin/detail-laporan.php; handle() selalu
// berakhir dengan redirect (exit).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

$rawId = $_GET['id'] ?? '';
$idLaporan = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($idLaporan === false || $idLaporan === null) {
    Helper::flash('error', 'ID laporan tidak valid.', 'error');
    Helper::redirect('/pages/petugas/daftar-laporan.php');
}
$idLaporan = (int) $idLaporan;

$reportModel = new ReportModel();
$report = $reportModel->find($idLaporan);

// Petugas dapat melihat seluruh laporan yang masuk (PRD §6.6).
if ($report === null) {
    Helper::flash('error', 'Laporan tidak ditemukan.', 'error');
    Helper::redirect('/pages/petugas/daftar-laporan.php');
}

$photos = $reportModel->photos($idLaporan);
$history = $reportModel->history($idLaporan);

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

// Hak akses penugasan: laporan belum ditugaskan dapat diproses petugas
// mana pun; laporan yang sudah ditugaskan hanya oleh petugas yang bersangkutan.
$idPetugasRow = ($report['id_petugas'] ?? null) !== null ? (int) $report['id_petugas'] : null;
$myId = (int) ($currentUser['id_user'] ?? 0);
$assignedOther = $idPetugasRow !== null && $idPetugasRow !== $myId;

// Form aksi mengikuti status saat ini (PRD §7): Menunggu → verifikasi/tolak,
// Diverifikasi → mulai proses, Diproses → penyelesaian; Selesai/Ditolak
// bersifat terminal (hanya informasi). Validasi server tetap penentu.
$canVerify = $statusSaatIni === STATUS_LAPORAN_MENUNGGU && !$assignedOther;
$canStartProcessing = $statusSaatIni === STATUS_LAPORAN_DIVERIFIKASI && !$assignedOther;
$canComplete = $statusSaatIni === STATUS_LAPORAN_DIPROSES && !$assignedOther;
$isTerminal = in_array($statusSaatIni, [STATUS_LAPORAN_SELESAI, STATUS_LAPORAN_DITOLAK], true);

// Label penugasan sesuai keputusan UI: "Belum Ditugaskan" /
// "Ditugaskan kepada Anda" / "Ditugaskan kepada [Nama]".
$assignedName = '';
if ($idPetugasRow !== null) {
    $assignedName = trim((string) ($report['nama_petugas'] ?? ''));
    if ($assignedName === '') {
        $assignedName = 'Petugas #' . $idPetugasRow;
    }
}
$assignmentDisplay = match (true) {
    $idPetugasRow === null  => 'Belum Ditugaskan',
    $idPetugasRow === $myId => 'Ditugaskan kepada Anda',
    default                 => 'Ditugaskan kepada ' . $assignedName,
};

$flashes = Helper::allFlash();

$pageTitle = 'Detail Laporan ' . Helper::e($report['kode_laporan'] ?? '');
$activeMenu = 'daftar-laporan';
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
<body data-page="petugas-detail" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m"><?= Helper::e($report['kode_laporan'] ?? '') ?></h1><p class="secondary"><?= Helper::e($report['nama_label'] ?? '') ?> · <?= Helper::e($report['gedung'] ?? '') ?>, <?= Helper::e($report['nama_ruangan'] ?? '') ?></p></div>
      <div class="actions"><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($statusSaatIni) ?></span><a class="btn btn-secondary" href="daftar-laporan.php" ><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Kembali</a></div>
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

<div class="split wide-side">
<div class="stack">
  <section class="card"><h2 class="t-headline-sm">Informasi Laporan</h2>
    <div class="kv-grid"><div class="kv"><div class="k">Pelapor</div><div class="v"><?= Helper::e($report['nama_pelapor'] ?? '-') ?></div></div><div class="kv"><div class="k">NIM</div><div class="v"><?= Helper::e($report['nim_pelapor'] ?? '-') ?></div></div><div class="kv"><div class="k">Tanggal Lapor</div><div class="v"><?= $fmtDate($report['created_at'] ?? '') ?></div></div><div class="kv"><div class="k">Kode Inventaris</div><div class="v"><?= Helper::e($report['kode_barang'] ?? '-') ?></div></div><div class="kv"><div class="k">Jenis Fasilitas</div><div class="v"><?= Helper::e($report['nama_fasilitas'] ?? '-') ?></div></div><div class="kv"><div class="k">Lokasi</div><div class="v"><?= Helper::e($report['gedung'] ?? '-') ?>, Lantai <?= Helper::e($report['lantai'] ?? '-') ?>, <?= Helper::e($report['nama_ruangan'] ?? '-') ?></div></div><div class="kv"><div class="k">Kondisi Barang Saat Ini</div><div class="v"><?= Helper::e($kondisiLabel) ?></div></div><div class="kv"><div class="k">Penugasan</div><div class="v"><?= Helper::e($assignmentDisplay) ?></div></div></div>
    <div class="kv"><div class="k">Deskripsi Kerusakan</div><div class="v"><?= nl2br(Helper::e($report['deskripsi'] ?? '')) ?></div></div></section>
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
  <?php if ($canVerify): ?>
  <form class="card" id="verify-form" method="post" action="detail-laporan.php" novalidate>
    <h2 class="t-headline-sm">Verifikasi Laporan</h2>
    <?= Helper::csrfField() ?>
    <input type="hidden" name="id_laporan" value="<?= $idLaporan ?>">
    <div class="field" id="field-catatan">
      <label for="f-catatan">Alasan Penolakan / Catatan</label>
      <textarea class="textarea" id="f-catatan" name="catatan" rows="3" placeholder="Wajib diisi saat menolak laporan. Opsional saat verifikasi." aria-describedby="catatan-hint catatan-error"></textarea>
      <p class="t-caption muted" id="catatan-hint">Wajib diisi saat menolak laporan; opsional saat memberi verifikasi.</p>
      <p class="field-error" id="catatan-error" role="alert"></p>
    </div>
    <div class="stack-sm" style="margin-top:12px">
      <button class="btn btn-primary btn-block" type="submit" name="action" value="verify_report" id="btn-verify"><span class="material-symbols-rounded" aria-hidden="true">verified</span>Verifikasi Laporan</button>
      <button class="btn btn-danger btn-block" type="submit" name="action" value="reject_report" id="btn-reject"><span class="material-symbols-rounded" aria-hidden="true">cancel</span>Tolak Laporan</button>
    </div>
  </form>
  <?php elseif ($canStartProcessing): ?>
  <form class="card" id="process-form" method="post" action="detail-laporan.php" novalidate>
    <h2 class="t-headline-sm">Tindak Lanjut Laporan</h2>
    <?= Helper::csrfField() ?>
    <input type="hidden" name="id_laporan" value="<?= $idLaporan ?>">
    <div class="field" id="field-catatan-proses">
      <label for="f-catatan-proses">Catatan Perkembangan (Opsional)</label>
      <textarea class="textarea" id="f-catatan-proses" name="catatan" rows="3" placeholder="Misalnya: suku cadang sedang dipesan." aria-describedby="catatan-proses-hint catatan-proses-error"></textarea>
      <p class="t-caption muted" id="catatan-proses-hint">Opsional — catatan ini tersimpan pada riwayat status laporan.</p>
      <p class="field-error" id="catatan-proses-error" role="alert"></p>
    </div>
    <div class="stack-sm" style="margin-top:12px">
      <button class="btn btn-primary btn-block" type="submit" name="action" value="start_processing" id="btn-start-processing"><span class="material-symbols-rounded" aria-hidden="true">build</span>Mulai Proses</button>
    </div>
  </form>
  <?php elseif ($canComplete): ?>
  <form class="card" id="complete-form" method="post" action="detail-laporan.php" novalidate>
    <h2 class="t-headline-sm">Penyelesaian Laporan</h2>
    <?= Helper::csrfField() ?>
    <input type="hidden" name="id_laporan" value="<?= $idLaporan ?>">
    <div class="field" id="field-catatan-selesai">
      <label for="f-catatan-selesai">Catatan Penyelesaian</label>
      <textarea class="textarea" id="f-catatan-selesai" name="catatan" rows="3" placeholder="Wajib diisi. Jelaskan tindakan perbaikan yang dilakukan." aria-describedby="catatan-selesai-hint catatan-selesai-error"></textarea>
      <p class="t-caption muted" id="catatan-selesai-hint">Wajib diisi — tersimpan pada riwayat status laporan.</p>
      <p class="field-error" id="catatan-selesai-error" role="alert"></p>
    </div>
    <div class="field" id="field-kondisi">
      <label for="f-kondisi">Kondisi Barang Setelah Perbaikan</label>
      <select class="select" id="f-kondisi" name="kondisi" aria-describedby="kondisi-hint kondisi-error">
        <option value="">Pilih kondisi barang</option>
        <?php foreach (KONDISI_LIST as $kondisiOption): ?>
        <option value="<?= Helper::e($kondisiOption) ?>"><?= Helper::e($kondisiMap[$kondisiOption] ?? $kondisiOption) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="t-caption muted" id="kondisi-hint">Wajib dipilih — memperbarui kondisi barang pada data fasilitas.</p>
      <p class="field-error" id="kondisi-error" role="alert"></p>
    </div>
    <div class="stack-sm" style="margin-top:12px">
      <button class="btn btn-primary btn-block" type="submit" name="action" value="complete_report" id="btn-complete"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span>Selesaikan Laporan</button>
    </div>
  </form>
  <?php elseif ($assignedOther): ?>
  <div class="card"><h2 class="t-headline-sm">Aksi Laporan</h2>
    <div class="note" role="status"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Laporan ini ditugaskan kepada <?= Helper::e($assignedName) ?>. Anda hanya memiliki hak melihat, bukan mengubah status laporan ini — tombol Verifikasi, Tolak, Mulai Proses, dan Selesaikan Laporan hanya tersedia bagi petugas penerima penugasan.</span></div>
  </div>
  <?php elseif ($isTerminal): ?>
  <div class="card"><h2 class="t-headline-sm">Status Akhir Laporan</h2>
    <div class="note" role="status"><span class="material-symbols-rounded" aria-hidden="true"><?= $statusSaatIni === STATUS_LAPORAN_SELESAI ? 'task_alt' : 'cancel' ?></span><span>
      <?php if ($statusSaatIni === STATUS_LAPORAN_SELESAI): ?>
        Laporan ini sudah <strong>Selesai</strong><?= ($report['selesai_at'] ?? null) !== null ? ' pada ' . $fmtDateTime($report['selesai_at']) : '' ?> dan tidak dapat diubah lagi.
      <?php else: ?>
        Laporan ini <strong>Ditolak</strong> dan tidak dapat diubah lagi. Alasan penolakan tercatat pada riwayat status.
      <?php endif; ?>
    </span></div>
  </div>
  <?php else: ?>
  <div class="card"><h2 class="t-headline-sm">Aksi Laporan</h2>
    <div class="note" role="status"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Laporan ini berstatus <?= Helper::e($statusSaatIni) ?> dan tidak memerlukan aksi dari Anda saat ini.</span></div>
  </div>
  <?php endif; ?>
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
</div>
</div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
<script src="../../assets/js/pages/petugas/detail-laporan.js"></script>
</body>
</html>
