<?php
require_once __DIR__ . '/../../includes/session.php';
include "../../koneksi.php";

if (!isset($_SESSION['user_id'])) {
  header("Location: /teman_singgah/index.php?auth=login");
  exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "s", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$user = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$user) {
  session_destroy();
  header("Location: /teman_singgah/index.php?auth=login");
  exit;
}

$isLoggedIn = true;
$userInitial = strtoupper(mb_substr($user['nama'], 0, 1));
$userPhoto = '';
if (!empty($user['photo'])) {
  if (str_starts_with($user['photo'], 'http')) {
    $userPhoto = $user['photo'];
  } elseif (file_exists("../../assets/uploads/photos/" . $user['photo'])) {
    $userPhoto = "/teman_singgah/assets/uploads/photos/" . htmlspecialchars($user['photo']);
  }
}

try {
  $stmt = mysqli_prepare($koneksi, "
      UPDATE bookings
      SET status = 'selesai'
      WHERE status = 'dikonfirmasi'
        AND checkout < CURDATE()
        AND user_id = ?
  ");
  mysqli_stmt_bind_param($stmt, 'i', $user['id']);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
}

$stmt = mysqli_prepare($koneksi, "
    SELECT
      b.id,
      b.status,
      b.checkin,
      b.checkout,
      b.dibuat_pada,
      b.total_harga,
      b.listing_id,
      l.judul AS nama_listing,
      l.lokasi,
      r.id AS review_id
    FROM bookings b
    JOIN listings l ON l.id = b.listing_id
    LEFT JOIN reviews r ON r.booking_id = b.id AND r.user_id = b.user_id
    WHERE b.user_id = ?
    ORDER BY b.dibuat_pada DESC
    LIMIT 40
");
mysqli_stmt_bind_param($stmt, 'i', $user['id']);
mysqli_stmt_execute($stmt);
$bookings = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

function e($value): string
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function fmt_tanggal(string $date): string
{
  return date('d M Y', strtotime($date));
}

function fmt_harga(float $harga): string
{
  return 'Rp ' . number_format($harga, 0, ',', '.');
}

function notif_from_booking(array $booking): array
{
  $today = date('Y-m-d');
  $checkin = substr($booking['checkin'], 0, 10);
  $checkout = substr($booking['checkout'], 0, 10);
  $detailUrl = "/teman_singgah/user/pages/booking_detail.php?id=" . (int) $booking['id'];
  $reviewUrl = "/teman_singgah/user/pages/detail_card.php?id=" . (int) $booking['listing_id'] . "#reviews";

  if ($booking['status'] === 'menunggu') {
    return [
      'type' => 'warning',
      'icon' => 'ph-clock-countdown',
      'title' => 'Booking menunggu verifikasi',
      'body' => 'Reservasi ' . $booking['nama_listing'] . ' sudah tercatat. Pembayaran masih menunggu verifikasi admin.',
      'meta' => fmt_tanggal($booking['checkin']) . ' - ' . fmt_tanggal($booking['checkout']) . ' · ' . fmt_harga((float) $booking['total_harga']),
      'url' => $detailUrl,
      'action' => 'Lihat booking',
    ];
  }

  if ($booking['status'] === 'dikonfirmasi') {
    if ($checkin <= $today && $checkout >= $today) {
      return [
        'type' => 'success',
        'icon' => 'ph-door-open',
        'title' => 'Masa inap sedang berlangsung',
        'body' => 'Selamat menikmati penginapan di ' . $booking['nama_listing'] . '. Simpan detail booking jika dibutuhkan.',
        'meta' => fmt_tanggal($booking['checkin']) . ' - ' . fmt_tanggal($booking['checkout']),
        'url' => $detailUrl,
        'action' => 'Buka detail',
      ];
    }

    return [
      'type' => 'success',
      'icon' => 'ph-check-circle',
      'title' => 'Booking dikonfirmasi',
      'body' => 'Reservasi ' . $booking['nama_listing'] . ' sudah dikonfirmasi untuk tanggal mendatang.',
      'meta' => fmt_tanggal($booking['checkin']) . ' - ' . fmt_tanggal($booking['checkout']),
      'url' => $detailUrl,
      'action' => 'Buka detail',
    ];
  }

  if ($booking['status'] === 'selesai') {
    if (empty($booking['review_id'])) {
      return [
        'type' => 'primary',
        'icon' => 'ph-star',
        'title' => 'Kamu bisa menulis review',
        'body' => 'Masa inap di ' . $booking['nama_listing'] . ' sudah selesai. Bagikan pengalamanmu untuk membantu tamu lain.',
        'meta' => 'Checkout ' . fmt_tanggal($booking['checkout']),
        'url' => $reviewUrl,
        'action' => 'Tulis review',
      ];
    }

    return [
      'type' => 'neutral',
      'icon' => 'ph-chat-circle-text',
      'title' => 'Review sudah diterima',
      'body' => 'Terima kasih sudah memberi ulasan untuk ' . $booking['nama_listing'] . '.',
      'meta' => 'Booking selesai',
      'url' => $detailUrl,
      'action' => 'Lihat booking',
    ];
  }

  if ($booking['status'] === 'dibatalkan') {
    return [
      'type' => 'danger',
      'icon' => 'ph-x-circle',
      'title' => 'Booking dibatalkan',
      'body' => 'Reservasi ' . $booking['nama_listing'] . ' sudah dibatalkan.',
      'meta' => fmt_tanggal($booking['checkin']) . ' - ' . fmt_tanggal($booking['checkout']),
      'url' => $detailUrl,
      'action' => 'Lihat detail',
    ];
  }

  return [
    'type' => 'neutral',
    'icon' => 'ph-bell',
    'title' => 'Update booking',
    'body' => 'Ada pembaruan untuk booking ' . $booking['nama_listing'] . '.',
    'meta' => ucfirst($booking['status']),
    'url' => $detailUrl,
    'action' => 'Buka detail',
  ];
}

$notifications = array_map('notif_from_booking', $bookings);
$reviewCount = count(array_filter($notifications, fn($n) => $n['action'] === 'Tulis review'));
$pendingCount = count(array_filter($notifications, fn($n) => $n['type'] === 'warning'));
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Notifikasi | Teman Singgah</title>
  <link rel="icon" href="../../assets/logo/logo_temansinggah.svg" />
  <link rel="stylesheet" href="../../components/root.css" />
  <link rel="stylesheet" href="../../components/navbar.css" />
  <link rel="stylesheet" href="../../components/footer.css" />
  <link rel="stylesheet" href="../styles/account.css" />
  <link rel="stylesheet" href="../styles/notifications.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script type="module" src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js"></script>
</head>

<body>
  <header class="navbar">
    <nav class="navbar-container">
      <a href="../../index.php" class="logo-link"></a>
      <div class="logo-section">
        <img src="../../assets/logo/logo_temansinggah.svg" alt="Logo Teman Singgah" class="logo-icon" />
        <img src="../../assets/logo/label_temansinggah.svg" alt="Brand Name Teman Singgah" class="logo-name" />
      </div>
      <ul class="nav-menu">
        <li class="nav-item"><a href="../../index.php" class="nav-link">Cari Penginapan</a></li>
        <li class="nav-item"><a href="promo_deals.php" class="nav-link">Promo &amp; Deals</a></li>
        <li class="nav-item"><a href="become_host.php" class="nav-link">Jadi Host</a></li>
        <li class="nav-item"><a href="about_us.php" class="nav-link">Tentang Kami</a></li>
        <div class="nav-indicator"></div>
      </ul>
      <div class="nav-right">
        <?php include '../../components/navbar_profile.php'; ?>
      </div>
    </nav>
  </header>

  <main class="main-content">
    <section class="account-hero">
      <div class="account-hero-container">
        <div class="account-hero-badge">
          <i class="ph-fill ph-bell"></i>
          <span>Aktivitas Saya</span>
        </div>
        <h1 class="account-hero-title">Notifikasi</h1>
        <p class="account-hero-subtitle">Pantau status booking, pembayaran, dan pengingat review dari satu tempat.</p>
      </div>
    </section>

    <section class="account-section">
      <div class="account-container">
        <aside class="account-sidebar">
          <h2 class="sidebar-title">Profil</h2>
          <nav class="sidebar-nav">
            <a href="./account.php" class="sidebar-link">
              <div class="link-icon primary-avatar" style="<?= $userPhoto ? 'padding:0;overflow:hidden;' : '' ?>">
                <?php if ($userPhoto): ?>
                  <img src="<?= $userPhoto ?>" alt="Foto Profil"
                    style="width:100%;height:100%;object-fit:cover;border-radius:50%;" />
                <?php else: ?>
                  <?= e($userInitial) ?>
                <?php endif; ?>
              </div>
              <span>Tentang Saya</span>
            </a>
            <a href="./notifications.php" class="sidebar-link active">
              <div class="link-icon"><i class="ph-bold ph-bell"></i></div>
              <span>Notifikasi</span>
            </a>
            <a href="./history.php" class="sidebar-link">
              <div class="link-icon"><i class="ph-bold ph-suitcase"></i></div>
              <span>Riwayat Perjalanan</span>
            </a>
            <a href="./settings.php" class="sidebar-link">
              <div class="link-icon"><i class="ph-bold ph-gear"></i></div>
              <span>Pengaturan</span>
            </a>
          </nav>
        </aside>

        <div class="account-content notifications-content">
          <div class="content-header notifications-content-header">
            <div>
              <h2 class="content-title">Pusat Notifikasi</h2>
              <p class="notifications-subtitle">Update terbaru dari aktivitas booking kamu.</p>
            </div>
            <div class="notifications-stats">
              <div>
                <strong><?= (int) $pendingCount ?></strong>
                <span>Menunggu</span>
              </div>
              <div>
                <strong><?= (int) $reviewCount ?></strong>
                <span>Bisa direview</span>
              </div>
            </div>
          </div>

          <?php if (empty($notifications)): ?>
            <section class="notifications-empty">
              <i class="ph-bold ph-bell-simple"></i>
              <h3>Belum ada notifikasi</h3>
              <p>Setelah kamu membuat booking, update status dan pengingat review akan muncul di sini.</p>
              <a href="../../index.php">Cari penginapan</a>
            </section>
          <?php else: ?>
            <section class="notifications-list">
              <?php foreach ($notifications as $notification): ?>
                <a class="notification-item <?= e($notification['type']) ?>" href="<?= e($notification['url']) ?>">
                  <span class="notification-icon"><i class="ph-bold <?= e($notification['icon']) ?>"></i></span>
                  <span class="notification-content">
                    <strong><?= e($notification['title']) ?></strong>
                    <span><?= e($notification['body']) ?></span>
                    <small><?= e($notification['meta']) ?></small>
                  </span>
                  <span class="notification-action"><?= e($notification['action']) ?></span>
                </a>
              <?php endforeach; ?>
            </section>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="footer-grid">
      <div class="footer-column">
        <span class="footer-brand">Teman Singgah</span>
        <p class="footer-description">Platform booking penginapan terpercaya di seluruh Indonesia, dari hotel berbintang hingga homestay lokal.</p>
        <div class="footer-social">
          <a href="#" class="social-icon"><i class="ph-bold ph-instagram-logo"></i></a>
          <a href="#" class="social-icon"><i class="ph-bold ph-twitter-logo"></i></a>
          <a href="#" class="social-icon"><i class="ph-bold ph-facebook-logo"></i></a>
        </div>
      </div>
      <div class="footer-column">
        <h3 class="footer-title">Navigasi</h3>
        <ul class="footer-links">
          <li><a href="../../index.php" class="footer-link">Beranda</a></li>
          <li><a href="promo_deals.php" class="footer-link">Promo &amp; Deals</a></li>
          <li><a href="become_host.php" class="footer-link">Jadi Host</a></li>
          <li><a href="./account.php" class="footer-link">Akun</a></li>
        </ul>
      </div>
      <div class="footer-column">
        <h3 class="footer-title">Dukungan</h3>
        <ul class="footer-links">
          <li><a href="#" class="footer-link">Pusat Bantuan</a></li>
          <li><a href="#" class="footer-link">FAQ</a></li>
          <li><a href="#" class="footer-link">Cara Menjadi Host</a></li>
          <li><a href="#" class="footer-link">Cara Booking</a></li>
          <li><a href="about_us.php" class="footer-link">Tentang Kami</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p class="footer-copyright">© 2026 Teman Singgah — All rights reserved.</p>
      <div class="footer-legal">
        <a href="#" class="footer-link bottom">Kebijakan Privasi</a>
        <span class="footer-dot">•</span>
        <a href="#" class="footer-link bottom">Syarat &amp; Ketentuan</a>
      </div>
    </div>
  </footer>

  <script src="../../components/navbar.js?v=dropdown-20260622"></script>
</body>

</html>
