<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AuthController())->login();
}

$flashes = Helper::allFlash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="login" data-base="../../">
<header class="pub-header">
<a class="brand" href="../../index.php" style="padding:0"><span class="icon-box sm"><span class="material-symbols-rounded " aria-hidden="true">apartment</span></span><div><div class="brand-name"><?= APP_NAME ?></div><div class="t-caption muted">Portal Fasilitas Kampus</div></div></a>
<div class="pub-actions"><a class="btn btn-secondary" href="../../index.php"><span class="material-symbols-rounded " aria-hidden="true">arrow_back</span>Kembali ke Beranda</a></div></header>
<main class="auth-body">
<div class="auth-card">
  <section class="auth-side" aria-label="Tentang <?= APP_NAME ?>">
    <span class="icon-box lg"><span class="material-symbols-rounded " aria-hidden="true">apartment</span></span>
    <h1 class="t-headline-lg"><?= APP_NAME ?> Kampus</h1>
    <p class="t-body-strong">Portal Layanan Terpadu Sarpras</p>
    <ul><li><span class="material-symbols-rounded " aria-hidden="true">visibility</span><span>Pelaporan Transparan &amp; Terstruktur</span></li><li><span class="material-symbols-rounded " aria-hidden="true">groups</span><span>Dukungan Multi-Role: Mahasiswa, Petugas, Admin</span></li></ul>
  </section>
  <section class="auth-form" aria-labelledby="login-title">
    <div><h2 class="t-headline-lg" id="login-title">Masuk ke Akun Anda</h2><p class="secondary" style="margin-top:4px">Gunakan email kampus dan kata sandi Anda.</p></div>

    <?php if ($flashes !== []): ?>
      <div class="stack-sm">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true)
                ? $flash['type']
                : 'info';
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

    <form id="login-form" method="post" action="login.php">
      <?= Helper::csrfField() ?>
      <div class="field"><label for="f-email">Email Kampus</label>
<input class="input" id="f-email" name="email" type="email" placeholder="nama@kampus.ac.id" value="" autocomplete="username" required></div>
      <div class="field"><label for="f-password">Kata Sandi</label>
<div class="input-wrap"><input class="input" id="f-password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
<button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded " aria-hidden="true">visibility</span></button></div></div>
      <label class="check"><input type="checkbox" name="remember"><span>Ingat saya di perangkat ini</span></label>
      <button class="btn btn-primary btn-block" type="submit">Masuk</button>
    </form>
    <div class="note info"><span class="material-symbols-rounded " aria-hidden="true">info</span><span>Sistem akan mengarahkan Anda ke dashboard sesuai peran akun yang terdaftar.</span></div>
    <p class="center-links">Belum punya akun? <a href="register.php">Daftar Mahasiswa</a></p>
  </section>
</div>
</main>
<script src="../../assets/js/app.js"></script>
</body>
</html>
