<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard(['Petugas']);

// Tangani POST (Nonaktifkan barang) sebelum render — pola sama dengan
// pages/petugas/detail-laporan.php; handle() selalu berakhir dengan
// redirect (exit).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    (new PetugasController())->handle();
}

// Parameter pencarian & filter — server-side agar dipertahankan saat
// berpindah halaman (pola pages/petugas/daftar-laporan.php).
$rawSearch = $_GET['q'] ?? '';
$search = is_string($rawSearch) ? trim($rawSearch) : '';

$masterModel = new MasterDataModel();
$categories = $masterModel->allCategories(true);

// kategori = id_kategori aktif; nilai asing diabaikan (kembali ke Semua).
$rawKategori = $_GET['kategori'] ?? '';
$kategoriId = 0;
if (is_string($rawKategori) && preg_match('/^[1-9][0-9]*$/', $rawKategori)) {
    $candidate = (int) $rawKategori;
    foreach ($categories as $category) {
        if ((int) ($category['id_kategori'] ?? 0) === $candidate) {
            $kategoriId = $candidate;
            break;
        }
    }
}

$itemModel = new FacilityItemModel();
$limit = 10;

// Daftar pengelolaan hanya menampilkan barang aktif; penonaktifan
// (PRD §6.4) mengeluarkan barang dari daftar tanpa penghapusan permanen.
$filters = ['status_aktif' => 1];
if ($search !== '') {
    $filters['search'] = $search;
}
if ($kategoriId > 0) {
    $filters['id_kategori'] = $kategoriId;
}

$totalItems = $itemModel->countAll($filters);
$totalPages = max(1, (int) ceil($totalItems / $limit));

$pageRaw = $_GET['page'] ?? '1';
$page = 1;
if (is_string($pageRaw) && preg_match('/^[1-9][0-9]*$/', $pageRaw)) {
    $page = (int) $pageRaw;
}
if ($page > $totalPages) {
    $page = $totalPages;
}

$items = $itemModel->all(array_merge($filters, [
    'limit'  => $limit,
    'offset' => ($page - 1) * $limit,
]));

$flashes = Helper::allFlash();

$kondisiMap = [
    KONDISI_BAIK   => 'Baik',
    KONDISI_RINGAN => 'Rusak Ringan',
    KONDISI_BERAT  => 'Rusak Berat',
];

$emptyMessage = ($search === '' && $kategoriId === 0)
    ? 'Belum ada data barang.'
    : 'Tidak ada data yang cocok dengan pencarian Anda.';

$pageTitle = 'Data Barang';
$activeMenu = 'data-barang';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?> | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css?v=2">
</head>
<body data-page="data-barang" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Data Barang</h1><p class="secondary">Kelola identitas, lokasi penempatan, dan kondisi barang fasilitas.</p></div>
      <div class="actions"><a class="btn btn-primary" href="tambah-barang.php" ><span class="material-symbols-rounded" aria-hidden="true">add</span>Tambah Barang</a></div>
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
<div class="filters"><form method="GET"><div class="searchbox"><span class="material-symbols-rounded" aria-hidden="true">search</span><input class="input" type="search" name="q" placeholder="Cari kode atau nama barang" aria-label="Cari kode atau nama barang" value="<?= Helper::e($search) ?>"></div><div class="chips"><input type="hidden" name="kategori" value="<?= $kategoriId > 0 ? (string) $kategoriId : '' ?>"><button type="button" class="chip<?= $kategoriId === 0 ? ' active' : '' ?>" onclick="this.form.kategori.value='';this.form.submit();" aria-pressed="<?= $kategoriId === 0 ? 'true' : 'false' ?>">Semua</button><?php foreach ($categories as $category): $cid = (int) $category['id_kategori']; $isActiveChip = ($kategoriId === $cid); ?><button type="button" class="chip<?= $isActiveChip ? ' active' : '' ?>" onclick="this.form.kategori.value='<?= $cid ?>';this.form.submit();" aria-pressed="<?= $isActiveChip ? 'true' : 'false' ?>"><?= Helper::e((string) ($category['nama_kategori'] ?? '')) ?></button><?php endforeach; ?></div></form></div>
<div class="card flush"><div class="table-wrap"><table id="tbl-barang" style="min-width:820px"><thead><tr><th scope='col'>Kode</th><th scope='col'>Jenis Fasilitas</th><th scope='col'>Kategori</th><th scope='col'>Lokasi Penempatan</th><th scope='col'>Kondisi</th><th scope='col'>Aksi</th></tr></thead><tbody>
<?php if ($items === []): ?>
<tr class="empty-row"><td colspan="6"><?= Helper::e($emptyMessage) ?></td></tr>
<?php else: ?>
<?php foreach ($items as $item):
    $idBarang = (int) ($item['id_barang'] ?? 0);
    $kodeBarang = (string) ($item['kode_barang'] ?? '');
    $kondisiLabel = $kondisiMap[(string) ($item['kondisi'] ?? '')] ?? '-';
?>
<tr>
<td><?= Helper::e($kodeBarang) ?></td>
<td><?= Helper::e((string) ($item['nama_fasilitas'] ?? '')) ?></td>
<td><?= Helper::e((string) ($item['nama_kategori'] ?? '')) ?></td>
<td><?= Helper::e((string) ($item['gedung'] ?? '')) ?>, <?= Helper::e((string) ($item['nama_ruangan'] ?? '')) ?></td>
<td><?= Helper::e($kondisiLabel) ?></td>
<td class="actions"><div class="row"><a class="icon-btn" href="edit-barang.php" aria-label="Edit barang" title="Edit barang"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a><form method="post" action="data-barang.php"><?= Helper::csrfField() ?><input type="hidden" name="action" value="deactivate_item"><input type="hidden" name="id_barang" value="<?= $idBarang ?>"><button type="submit" class="icon-btn" aria-label="Nonaktifkan barang" title="Nonaktifkan barang" data-confirm="Barang <?= Helper::e($kodeBarang) ?> tidak akan muncul lagi di pilihan laporan mahasiswa." data-confirm-title="Nonaktifkan barang?"><span class="material-symbols-rounded" aria-hidden="true">block</span></button></form></div></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody></table></div><div class="pager"><span class="t-caption muted">Menampilkan <?= count($items) ?> dari <?= number_format($totalItems, 0, ',', '.') ?> barang</span><div class="pages">
<?php
for ($i = 1; $i <= $totalPages; $i++):
    $linkParams = [];
    if ($search !== '') {
        $linkParams['q'] = $search;
    }
    if ($kategoriId > 0) {
        $linkParams['kategori'] = $kategoriId;
    }
    if ($i > 1) {
        $linkParams['page'] = $i;
    }

    $isActivePage = ($page === $i);
?>
<a href="?<?= Helper::e(http_build_query($linkParams)) ?>" class="page-btn<?= $isActivePage ? ' active' : '' ?>"><?= $i ?></a>
<?php endfor; ?>
</div></div></div>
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
