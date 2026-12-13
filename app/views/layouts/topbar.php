<?php
/*
 * SIGAP - Topbar Partials
 */
$title = $pageTitle ?? 'SIGAP';
$role = $_SESSION['nama_role'] ?? '';
$topbarNama = $_SESSION['nama'] ?? 'User';
$topbarInisial = substr($topbarNama, 0, 1);
$topbarUserId = (int) ($_SESSION['id_user'] ?? 0);

function topbar_relativeTime(string $datetime): string
{
    $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    $time = new DateTime($datetime, new DateTimeZone('Asia/Jakarta'));
    $diff = $now->getTimestamp() - $time->getTimestamp();

    if ($diff < 60) {
        return 'baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    $yesterday = (clone $now)->modify('-1 day');
    if ($time->format('Y-m-d') === $yesterday->format('Y-m-d')) {
        return 'kemarin';
    }
    return $time->format('d M');
}

// Tentukan halaman profil tujuan berdasarkan role
$profilUrl = '#';
if ($role === 'Mahasiswa') {
    $profilUrl = BASE_URL . '/pages/mahasiswa/profil.php';
} elseif ($role === 'Petugas') {
    $profilUrl = BASE_URL . '/pages/petugas/profil.php';
} elseif ($role === 'Admin') {
    $profilUrl = BASE_URL . '/pages/admin/profil.php';
}

// Notifikasi
$notifications = [];
$hasNewNotifications = false;
if (Auth::check()) {
    try {
        require_once APP_ROOT . '/app/models/ReportModel.php';
        $reportModel = new ReportModel();
        $notifications = $reportModel->notifications($topbarUserId, $role, 10);
        $hasNewNotifications = $reportModel->hasNewNotifications($topbarUserId, $role);
    } catch (Throwable $e) {
        error_log('Notification error: ' . $e->getMessage());
        $notifications = [];
        $hasNewNotifications = false;
    }
}

$notificationCount = count($notifications);
?>
<header class="topbar">
    <div class="topbar-left">
      <button class="icon-btn menu-btn" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar"><span class="material-symbols-rounded" aria-hidden="true">menu</span></button>
      <span class="crumb"><?= htmlspecialchars($role) ?> / <?= htmlspecialchars($title) ?></span>
    </div>
    <div class="userbar">
      <div class="notification-container">
        <button id="notification-btn" class="circle-btn" type="button"
                aria-label="Notifikasi"
                aria-expanded="false"
                aria-controls="notification-dropdown">
          <span class="material-symbols-rounded" aria-hidden="true">notifications</span>
          <span id="notification-marker" class="notification-marker" aria-hidden="true"></span>
          <?php if ($notificationCount > 0): ?>
            <span id="notification-count" class="notification-badge"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span>
          <?php endif; ?>
        </button>
        <div id="notification-dropdown" class="notification-dropdown" role="menu" aria-labelledby="notification-btn" hidden>
          <div class="notification-header">
            <h3>Notifikasi</h3>
            <button id="notification-close" class="close-btn" type="button" aria-label="Tutup notifikasi">×</button>
          </div>
<ul class="notification-list">
            <?php foreach (array_reverse($notifications) as $notif):
              $detailPage = match($role) {
                  'Mahasiswa' => 'mahasiswa/detail-laporan.php',
                  'Petugas' => 'petugas/detail-laporan.php',
                  default => 'admin/detail-laporan.php',
              };
              $isActive = ($notif['status_laporan'] === 'Menunggu' || $notif['status_laporan'] === 'Diverifikasi' || $notif['status_laporan'] === 'Diproses');
            ?>
              <li class="notification-item<?= $isActive ? ' is-unread' : '' ?>">
                <a href="<?= BASE_URL ?>/pages/<?= htmlspecialchars($detailPage) ?>?id=<?= $notif['id_laporan'] ?>"
                   class="notification-link"
                   role="menuitem">
                   <span class="notification-header-row">
                     <span class="notification-kode"><?= htmlspecialchars($notif['kode_laporan']) ?></span>
                     <span class="notification-time"><?= htmlspecialchars(topbar_relativeTime($notif['created_at'])) ?></span>
                   </span>
                   <span class="notification-desc"><?= htmlspecialchars($notif['deskripsi']) ?></span>
                </a>
              </li>
            <?php endforeach; ?>
            <?php if ($notificationCount === 0): ?>
              <li class="notification-empty">
                <span class="material-symbols-rounded" aria-hidden="true">notifications_off</span>
                Belum ada notifikasi
              </li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
      <a href="<?= $profilUrl ?>" class="avatar-link" title="Profil Saya" style="text-decoration:none; display:flex; align-items:center; gap:12px; color:inherit;">
        <span class="avatar" aria-hidden="true"><?= htmlspecialchars($topbarInisial) ?></span>
        <div class="user-meta" style="cursor:pointer;"><span class="t-label-md"><?= htmlspecialchars($topbarNama) ?></span><span class="t-caption muted"><?= htmlspecialchars($role) ?></span></div>
      </a>
    </div>
</header>