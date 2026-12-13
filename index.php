<?php
declare(strict_types=1);

require_once __DIR__ . '/app/core/Auth.php';

$currentUser = Auth::user();
$flashes = Helper::allFlash();

$dashboardHref = 'pages/auth/login.php';
if ($currentUser !== null) {
    $roleName = (string) ($currentUser['nama_role'] ?? '');
    if (isset(ROLE_HOME[$roleName])) {
        $dashboardPath = ROLE_HOME[$roleName];
        $filePath = APP_ROOT . DIRECTORY_SEPARATOR . ltrim($dashboardPath, '/\\');
        if (is_file($filePath)) {
            $dashboardHref = $dashboardPath;
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= Helper::url('/assets/css/style.css') ?>">
</head>
<body data-page="beranda" data-base="<?= BASE_URL ?>/">
<header class="pub-header">
<a class="brand pad-0" href="<?= Helper::url('/index.php') ?>"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">apartment</span></span><div><div class="brand-name"><?= APP_NAME ?></div><div class="t-caption muted">Portal Fasilitas Kampus</div></div></a>
<nav class="pub-nav" aria-label="Navigasi utama"><a href="<?= Helper::url('/index.php') ?>" class="active">Beranda</a><a href="<?= Helper::url('/index.php#fasilitas') ?>">Fasilitas</a><a href="<?= Helper::url('/index.php#alur') ?>">Alur Pelaporan</a><a href="<?= Helper::url('/index.php#statistik') ?>">Statistik</a></nav>
<div class="pub-actions">
  <?php if ($currentUser !== null): ?>
    <span class="t-label-md" style="align-self:center"><?= Helper::e($currentUser['nama']) ?></span>
    <a class="btn btn-secondary" href="<?= Helper::url($dashboardHref) ?>"><span class="material-symbols-rounded" aria-hidden="true">dashboard</span>Dashboard</a>
    <a class="btn btn-primary" href="<?= Helper::url('/pages/auth/logout.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">logout</span>Keluar</a>
  <?php else: ?>
    <a class="btn btn-ghost" href="<?= Helper::url('/pages/auth/login.php') ?>">Masuk</a>
    <a class="btn btn-primary" href="<?= Helper::url('/pages/auth/register.php') ?>">Daftar Mahasiswa</a>
  <?php endif; ?>
</div>
</header>
<main>
<?php if ($flashes !== []): ?>
<div class="container" style="padding-top:16px">
  <div class="stack-sm">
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
      <div class="note" role="status" style="<?= $flashStyle ?>">
        <span class="material-symbols-rounded" aria-hidden="true"><?= $flashIcon ?></span>
        <span><?= Helper::e($flash['message'] ?? '') ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<div class="container">
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-left">
    <span class="eyebrow"><i></i>Portal Pelaporan Fasilitas Kampus</span>
    <h1 id="hero-title">Pelaporan Kerusakan Fasilitas Kampus Lebih Mudah</h1>
    <p class="lead"><?= APP_NAME ?> membantu mahasiswa melaporkan kerusakan fasilitas kampus dan memantau proses penanganannya secara terstruktur, transparan, dan akuntabel oleh Biro Sarana &amp; Prasarana.</p>
    <div class="cta-row">
      <?php if ($currentUser !== null): ?>
        <a class="btn btn-primary" href="<?= Helper::url($dashboardHref) ?>"><span class="material-symbols-rounded" aria-hidden="true">add_circle</span>Mulai Buat Laporan</a>
      <?php else: ?>
        <a class="btn btn-primary" href="<?= Helper::url('/pages/auth/register.php') ?>"><span class="material-symbols-rounded" aria-hidden="true">add_circle</span>Mulai Buat Laporan</a>
      <?php endif; ?>
      <a class="btn btn-secondary" href="#fasilitas"><span class="material-symbols-rounded" aria-hidden="true">search</span>Lihat Fasilitas</a>
    </div>
    <div class="trust"><span><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span>Katalog Terpadu Sarpras</span><span><span class="material-symbols-rounded" aria-hidden="true">schedule</span>Pelacakan Progres Terbuka</span><span><span class="material-symbols-rounded" aria-hidden="true">assignment_turned_in</span>Transparansi Penanganan</span></div>
  </div>
  <aside class="card" aria-label="Portal layanan">
    <div class="flex-between">
      <div class="flex-center-gap"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">domain_verification</span></span><div><div class="t-headline-sm">Portal Layanan Sarpras</div><div class="t-caption muted">Sistem Terpadu Inventaris Kampus</div></div></div>
      <span class="pill">Aktif</span>
    </div>
    <div class="portal-row"><span class="material-symbols-rounded" aria-hidden="true">search</span><div><div class="t-body-strong">Identifikasi Fasilitas</div><p class="t-caption secondary">Pilih gedung, ruang, dan nama sarana yang mengalami kendala teknis.</p></div></div>
    <div class="portal-row"><span class="material-symbols-rounded" aria-hidden="true">fact_check</span><div><div class="t-body-strong">Pelaporan Terstruktur</div><p class="t-caption secondary">Lengkapi dokumentasi foto fisik dan deskripsi keluhan secara objektif.</p></div></div>
    <div class="portal-row"><span class="material-symbols-rounded" aria-hidden="true">timeline</span><div><div class="t-body-strong">Monitoring Penanganan</div><p class="t-caption secondary">Pantau tahapan verifikasi administrasi hingga perbaikan oleh tim sarpras.</p></div></div>
  </aside>
</section>
</div>
<section class="section tight-top" id="statistik" aria-label="Statistik"><div class="container"><div class="stats"><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">assignment</span></span><span class="t-label-md secondary">Total Laporan</span></div><div class="t-display">1.248</div></div><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">hourglass_top</span></span><span class="t-label-md secondary">Menunggu Verifikasi</span></div><div class="t-display">36</div></div><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">build</span></span><span class="t-label-md secondary">Sedang Ditangani</span></div><div class="t-display">58</div></div><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></span><span class="t-label-md secondary">Laporan Selesai</span></div><div class="t-display">1.154</div></div></div></div></section>
<section class="section" id="fasilitas"><div class="container">
  <div class="section-head"><h2 class="t-headline-lg">Fasilitas Kampus</h2><p class="secondary">Direktori sarana dan prasarana yang dapat dilaporkan oleh mahasiswa.</p></div>
  <div class="fac-grid"><article class="card fac-card"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">ac_unit</span></span><div><h3 class="t-headline-sm">AC Split 2 PK</h3><p class="t-caption muted mt-2">AC-001 · Gedung A, Ruang 101</p></div></article><article class="card fac-card"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">videocam</span></span><div><h3 class="t-headline-sm">Proyektor Epson EB-X400</h3><p class="t-caption muted mt-2">PRO-001 · Gedung B, Ruang Seminar</p></div></article><article class="card fac-card"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">computer</span></span><div><h3 class="t-headline-sm">Komputer Laboratorium</h3><p class="t-caption muted mt-2">KOM-001 · Laboratorium Komputer</p></div></article><article class="card fac-card"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">chair</span></span><div><h3 class="t-headline-sm">Meja Kuliah Kursi Gandeng</h3><p class="t-caption muted mt-2">PRB-014 · Gedung A, Ruang 201</p></div></article><article class="card fac-card"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">water_drop</span></span><div><h3 class="t-headline-sm">Kran Air Wastafel Sensor</h3><p class="t-caption muted mt-2">SAN-006 · Gedung C, Lantai 1</p></div></article><article class="card fac-card"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">wifi</span></span><div><h3 class="t-headline-sm">Access Point WiFi Aruba</h3><p class="t-caption muted mt-2">JAR-009 · Gedung B, Lantai 2</p></div></article></div>
</div></section>
<section class="section tight-top" id="alur"><div class="container">
  <div class="section-head"><h2 class="t-headline-lg">3 Langkah Mudah Pengaduan Sarpras</h2></div>
  <div class="steps"><div class="card"><span class="step-num">1</span><h3 class="t-headline-sm">Temukan Fasilitas</h3><p class="secondary">Pilih jenis fasilitas, lokasi, dan kode inventaris barang yang rusak.</p></div><div class="card"><span class="step-num">2</span><h3 class="t-headline-sm">Unggah Foto &amp; Deskripsi</h3><p class="secondary">Sertakan foto bukti dan uraikan kerusakan secara jelas dan objektif.</p></div><div class="card"><span class="step-num">3</span><h3 class="t-headline-sm">Pantau Penanganan Petugas</h3><p class="secondary">Lihat perubahan status dan catatan tindak lanjut hingga laporan selesai.</p></div></div>
</div></section>
<section class="section tight-top"><div class="container">
  <div class="cta-banner"><div><h2 class="t-headline-lg">Temukan Kerusakan Fasilitas?</h2><p>Buat akun mahasiswa dan laporkan sekarang agar segera ditangani Biro Sarana &amp; Prasarana.</p></div>
  <?php if ($currentUser !== null): ?>
    <a class="btn btn-secondary" href="<?= Helper::url($dashboardHref) ?>">Buka Dashboard</a>
  <?php else: ?>
    <a class="btn btn-secondary" href="<?= Helper::url('/pages/auth/register.php') ?>">Daftar Mahasiswa</a>
  <?php endif; ?>
  </div>
</div></section>
</main>
<footer class="footer"><div class="container">© 2026 <?= APP_NAME ?> Biro Sarana &amp; Prasarana Kampus. Hak Cipta Dilindungi.</div></footer>
<?= Auth::userScript() ?>
<script src="<?= Helper::url('/assets/js/app.js') ?>"></script>
</body>
</html>
