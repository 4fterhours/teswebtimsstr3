<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';

$currentUser = Auth::guard(['Petugas']);
$pageTitle = 'Profil Saya';
$activeMenu = 'profil';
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
<body data-page="profil" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Profil Saya</h1><p class="secondary">Kelola informasi akun Anda.</p></div>
    </div>
<div class="split profile">
<form class="card" data-profile novalidate>
  <div style="display:flex;align-items:center;gap:16px"><span class="avatar lg" aria-hidden="true">B</span><div><div class="t-headline-sm">Budi Santoso</div><div class="t-caption muted">Petugas Sarana & Prasarana</div></div></div>
  <div class="field"><label for="f-nama">Nama Lengkap</label>
<input class="input" id="f-nama" name="nama" type="text" placeholder="" value="Budi Santoso" required></div><div class="field"><label for="f-email">Email</label>
<input class="input" id="f-email" name="email" type="email" placeholder="" value="budi.santoso@kampus.ac.id" required></div><div class="field"><label for="f-telepon">Nomor Telepon / WA</label>
<input class="input" id="f-telepon" name="telepon" type="tel" placeholder="" value="0813-2000-1101" required></div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Perubahan</button></div>
</form>
<form class="card" data-password novalidate>
  <h2 class="t-headline-sm">Ubah Kata Sandi</h2>
  <div class="field"><label for="f-lama">Kata Sandi Lama</label>
<div class="input-wrap"><input class="input" id="f-lama" name="lama" type="password" placeholder="Masukkan kata sandi lama" autocomplete="current-password">
<button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></button></div></div>
  <div class="field"><label for="f-baru">Kata Sandi Baru</label>
<div class="input-wrap"><input class="input" id="f-baru" name="baru" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password">
<button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></button></div></div>
  <div class="field"><label for="f-konfirmasi">Konfirmasi Kata Sandi Baru</label>
<div class="input-wrap"><input class="input" id="f-konfirmasi" name="konfirmasi" type="password" placeholder="Ulangi kata sandi baru" autocomplete="new-password">
<button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></button></div></div>
  <button class="btn btn-secondary btn-block" type="submit">Perbarui Kata Sandi</button>
</form>
</div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
