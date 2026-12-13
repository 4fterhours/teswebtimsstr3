<?php
/*
 * SIGAP - Topbar Partials
 */
$title = $pageTitle ?? 'SIGAP';
$role = $_SESSION['nama_role'] ?? '';
$topbarNama = $_SESSION['nama'] ?? 'User';
$topbarInisial = substr($topbarNama, 0, 1);

// Tentukan halaman profil tujuan berdasarkan role
$profilUrl = '#';
if ($role === 'Mahasiswa') {
    $profilUrl = BASE_URL . '/pages/mahasiswa/profil.php';
} elseif ($role === 'Petugas') {
    $profilUrl = BASE_URL . '/pages/petugas/profil.php';
} elseif ($role === 'Admin') {
    $profilUrl = BASE_URL . '/pages/admin/profil.php';
}
?>
<header class="topbar">
    <div class="topbar-left">
      <button class="icon-btn menu-btn" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar"><span class="material-symbols-rounded" aria-hidden="true">menu</span></button>
      <span class="crumb"><?= htmlspecialchars($role) ?> / <?= htmlspecialchars($title) ?></span>
    </div>
    <div class="userbar">
      <button class="circle-btn" type="button" aria-label="Notifikasi"><span class="material-symbols-rounded" aria-hidden="true">notifications</span></button>
      <a href="<?= $profilUrl ?>" class="avatar-link" title="Profil Saya" style="text-decoration:none; display:flex; align-items:center; gap:12px; color:inherit;">
        <span class="avatar" aria-hidden="true"><?= htmlspecialchars($topbarInisial) ?></span>
        <div class="user-meta" style="cursor:pointer;"><span class="t-label-md"><?= htmlspecialchars($topbarNama) ?></span><span class="t-caption muted"><?= htmlspecialchars($role) ?></span></div>
      </a>
    </div>
</header>
