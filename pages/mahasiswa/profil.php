<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/controllers/ProfileController.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new ProfileController())->handle();
}

$userModel = new UserModel();
$user = $userModel->findById((int) ($currentUser['id_user'] ?? 0));

if ($user === null) {
    Auth::logout();
    Helper::flash('error', 'Data akun tidak ditemukan. Silakan masuk kembali.');
    Helper::redirect('/pages/auth/login.php');
}

$flashes = Helper::allFlash();

$nama = (string) ($user['nama'] ?? '');
$nimNip = (string) ($user['nim_nip'] ?? '');
$email = (string) ($user['email'] ?? '');
$noHp = (string) ($user['no_hp'] ?? '');
$namaRole = (string) ($user['nama_role'] ?? ROLE_MAHASISWA);
$statusAkun = (string) ($user['status_akun'] ?? STATUS_AKUN_AKTIF);
$isAktif = $statusAkun === STATUS_AKUN_AKTIF;

$nameParts = preg_split('/\s+/u', trim($nama)) ?: [];
$initials = '';
foreach ($nameParts as $part) {
    if ($part === '') {
        continue;
    }
    $initials .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
}
$initials = function_exists('mb_strtoupper') ? mb_strtoupper($initials, 'UTF-8') : strtoupper($initials);
$initials = function_exists('mb_substr') ? mb_substr($initials, 0, 2, 'UTF-8') : substr($initials, 0, 2);
$initials = $initials === '' ? '?' : $initials;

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

    <?php if ($flashes !== []): ?>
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
          <div class="note" role="alert" style="<?= $flashStyle ?>">
            <span class="material-symbols-rounded" aria-hidden="true"><?= $flashIcon ?></span>
            <span><?= Helper::e($flash['message'] ?? '') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="split profile">
        <form class="card" id="profile-form" method="post" action="profil.php">
          <?= Helper::csrfField() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="flex-center-gap"><span class="avatar lg" aria-hidden="true"><?= Helper::e($initials) ?></span><div><div class="t-headline-sm"><?= Helper::e($nama) ?></div><div class="t-caption muted"><?= $isAktif ? Helper::e($namaRole) . ' aktif' : 'Akun nonaktif' ?></div></div></div>
          <div class="field"><label for="f-nama">Nama Lengkap</label><input class="input" id="f-nama" name="nama" type="text" placeholder="Masukkan nama lengkap" value="<?= Helper::e($nama) ?>" required maxlength="100" autocomplete="name"></div>
          <div class="field"><label for="f-nim">NIM</label><input class="input" id="f-nim" name="nim_nip" type="text" value="<?= Helper::e($nimNip) ?>" readonly aria-readonly="true"></div>
          <div class="field"><label for="f-email">Email Mahasiswa</label><input class="input" id="f-email" name="email" type="email" value="<?= Helper::e($email) ?>" required maxlength="120" autocomplete="email"></div>
          <div class="field"><label for="f-telepon">Nomor Telepon / WA</label><input class="input" id="f-telepon" name="no_hp" type="tel" value="<?= Helper::e($noHp) ?>" maxlength="20" inputmode="tel" autocomplete="tel"></div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Perubahan</button></div>
        </form>

        <form class="card" id="password-form" method="post" action="profil.php">
          <?= Helper::csrfField() ?>
          <input type="hidden" name="action" value="change_password">
          <h2 class="t-headline-sm">Ubah Kata Sandi</h2>
          <div class="field"><label for="f-lama">Kata Sandi Lama</label><div class="input-wrap"><input class="input" id="f-lama" name="old_password" type="password" placeholder="Masukkan kata sandi lama" autocomplete="current-password" required><button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></button></div></div>
          <div class="field"><label for="f-baru">Kata Sandi Baru</label><div class="input-wrap"><input class="input" id="f-baru" name="new_password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required><button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></button></div></div>
          <div class="field"><label for="f-konfirmasi">Konfirmasi Kata Sandi Baru</label><div class="input-wrap"><input class="input" id="f-konfirmasi" name="confirm_password" type="password" placeholder="Ulangi kata sandi baru" autocomplete="new-password" minlength="8" required><button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></button></div></div>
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
