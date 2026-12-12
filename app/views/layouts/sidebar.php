<?php
/*
 * SIGAP - Sidebar Partials
 */
$active = $activeMenu ?? '';
$role = $_SESSION['nama_role'] ?? 'Mahasiswa';

// Pastikan BASE_URL tersedia (jika belum di-include oleh halaman induk, fallback ke penentuan via Constants.php)
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../../app/config/Constants.php';
}
?>
<aside class="sidebar" id="sidebar" aria-label="Menu utama">
  <a class="brand" href="<?= BASE_URL ?>/index.php" aria-label="Beranda <?= APP_NAME ?>">
    <span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">apartment</span></span>
    <div>
      <div class="brand-name"><?= APP_NAME ?></div>
      <div class="t-caption muted"><?= htmlspecialchars($role) ?></div>
    </div>
  </a>

  <nav class="nav-col">
    <?php if ($role === 'Mahasiswa'): ?>
        <a class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mahasiswa/dashboard.php"><span class="material-symbols-rounded" aria-hidden="true">dashboard</span>Dashboard</a>
        <a class="nav-item <?= $active === 'fasilitas' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mahasiswa/daftar-fasilitas.php"><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span>Daftar Fasilitas</a>
        <a class="nav-item <?= $active === 'buat-laporan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mahasiswa/buat-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">add_circle</span>Buat Laporan</a>
        <a class="nav-item <?= $active === 'riwayat' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mahasiswa/riwayat-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">history</span>Riwayat Laporan</a>
        <a class="nav-item <?= $active === 'profil' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mahasiswa/profil.php"><span class="material-symbols-rounded" aria-hidden="true">person</span>Profil</a>
    <?php elseif ($role === 'Petugas'): ?>
        <a class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/petugas/dashboard.php"><span class="material-symbols-rounded" aria-hidden="true">dashboard</span>Dashboard</a>
        <a class="nav-item <?= $active === 'data-barang' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/petugas/data-barang.php"><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span>Data Barang</a>
        <a class="nav-item <?= $active === 'daftar-laporan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/petugas/daftar-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">assignment</span>Daftar Laporan</a>
        <a class="nav-item <?= $active === 'profil' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/petugas/profil.php"><span class="material-symbols-rounded" aria-hidden="true">person</span>Profil</a>
    <?php elseif ($role === 'Admin'): ?>
        <a class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/dashboard.php"><span class="material-symbols-rounded" aria-hidden="true">dashboard</span>Dashboard</a>
        <a class="nav-item <?= $active === 'manajemen-laporan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/manajemen-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">assignment</span>Manajemen Laporan</a>
        <a class="nav-item <?= $active === 'data-mahasiswa' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/data-mahasiswa.php"><span class="material-symbols-rounded" aria-hidden="true">school</span>Data Mahasiswa</a>
        <a class="nav-item <?= $active === 'data-petugas' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/data-petugas.php"><span class="material-symbols-rounded" aria-hidden="true">engineering</span>Data Petugas</a>
        <a class="nav-item <?= $active === 'kategori' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/kategori.php"><span class="material-symbols-rounded" aria-hidden="true">category</span>Kategori Fasilitas</a>
        <a class="nav-item <?= $active === 'data-barang' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/data-barang.php"><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span>Data Barang</a>
        <a class="nav-item <?= $active === 'lokasi' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/lokasi.php"><span class="material-symbols-rounded" aria-hidden="true">location_on</span>Lokasi Kampus</a>
        <a class="nav-item <?= $active === 'profil' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/admin/profil.php"><span class="material-symbols-rounded" aria-hidden="true">person</span>Profil</a>
    <?php endif; ?>
  </nav>

  <div class="nav-spacer"></div>
  <a class="nav-item" href="<?= BASE_URL ?>/pages/auth/logout.php"><span class="material-symbols-rounded" aria-hidden="true">logout</span>Keluar</a>
</aside>
