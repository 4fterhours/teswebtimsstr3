<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AuthController())->register();
}

$flashes = Helper::allFlash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar Mahasiswa | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="register" data-base="../../">
<header class="pub-header">
<a class="brand" href="../../index.php" style="padding:0"><span class="icon-box sm"><span class="material-symbols-rounded " aria-hidden="true">apartment</span></span><div><div class="brand-name"><?= APP_NAME ?></div><div class="t-caption muted">Portal Fasilitas Kampus</div></div></a>
<div class="pub-actions"><a class="btn btn-secondary" href="../../index.php"><span class="material-symbols-rounded " aria-hidden="true">arrow_back</span>Kembali ke Beranda</a></div></header>
<main class="auth-body">
<div class="auth-card">
  <section class="auth-side" aria-label="Tahapan registrasi" style="justify-content:flex-start">
    <h1 class="t-headline-lg">Tahapan Registrasi</h1>
    <ul><li><span class="num">1</span><div><div class="t-body-strong" style="opacity:1">Buat Akun Mahasiswa</div><span class="t-caption">Isi data diri dan kredensial kampus Anda.</span></div></li><li><span class="num">2</span><div><div class="t-body-strong" style="opacity:1">Masuk ke Portal</div><span class="t-caption">Login menggunakan email dan kata sandi.</span></div></li><li><span class="num">3</span><div><div class="t-body-strong" style="opacity:1">Laporkan Kerusakan</div><span class="t-caption">Pilih barang terdaftar, tulis keluhan, unggah foto.</span></div></li></ul>
  </section>
  <section class="auth-form" aria-labelledby="reg-title">
    <div><h2 class="t-headline-lg" id="reg-title">Buat Akun Mahasiswa</h2><p class="secondary" style="margin-top:4px">Lengkapi data berikut untuk mendaftar.</p></div>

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

    <form id="register-form" method="post" action="register.php">
      <?= Helper::csrfField() ?>
      <div class="field"><label for="f-nama">Nama Lengkap</label>
<input class="input" id="f-nama" name="nama" type="text" placeholder="Masukkan nama lengkap" value="" autocomplete="name" maxlength="100" required></div>
      <div class="field"><label for="f-nim">NIM</label>
<input class="input" id="f-nim" name="nim_nip" type="text" placeholder="Nomor Induk Mahasiswa" value="" inputmode="numeric" pattern="[0-9]{8,14}" title="NIM harus berupa 8–14 digit angka" required></div>
      <div class="field"><label for="f-email">Email Mahasiswa</label>
<input class="input" id="f-email" name="email" type="email" placeholder="nama@student.kampus.ac.id" value="" autocomplete="email" required></div>
      <div class="field"><label for="f-telepon">Nomor Telepon / WA</label>
<input class="input" id="f-telepon" name="no_hp" type="tel" placeholder="08xxxxxxxxxx" value="" autocomplete="tel" maxlength="20" required></div>
      <div class="field"><label for="f-password">Kata Sandi</label>
<div class="input-wrap"><input class="input" id="f-password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
<button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded " aria-hidden="true">visibility</span></button></div></div>
      <div class="field"><label for="f-konfirmasi">Konfirmasi Kata Sandi</label>
<div class="input-wrap"><input class="input" id="f-konfirmasi" name="confirmPassword" type="password" placeholder="Ulangi kata sandi" autocomplete="new-password" minlength="8" required>
<button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded " aria-hidden="true">visibility</span></button></div></div>
      <label class="check"><input type="checkbox" name="agreement" value="1" required><span>Saya menyatakan bahwa saya adalah mahasiswa aktif di kampus ini dan data yang diisi benar.</span></label>
      <button class="btn btn-primary btn-block" type="submit">Daftar Akun</button>
    </form>
    <p class="center-links">Sudah punya akun? <a href="login.php">Masuk</a></p>
  </section>
</div>
</main>
<script src="../../assets/js/app.js"></script>
</body>
</html>
