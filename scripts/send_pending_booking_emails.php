<?php
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/booking_email_notifications.php';

ensureEmailNotificationSchema($koneksi);

if (!ts_smtp_configured()) {
    echo json_encode([
        'ok' => false,
        'message' => 'SMTP belum dikonfigurasi. Buat config/email.local.php dari config/email.local.example.php lalu isi akun SMTP.',
        'smtp_configured' => false,
        'total' => 0,
        'sent' => 0,
        'failed' => 0,
    ], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}

$stmt = $koneksi->prepare("
    SELECT b.id
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    WHERE b.booking_email_sent_at IS NULL
      AND COALESCE(u.email_booking_enabled, 1) = 1
      AND u.email IS NOT NULL
      AND u.email <> ''
    ORDER BY b.id DESC
    LIMIT 50
");
$stmt->execute();
$bookingIds = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
$stmt->close();

$sent = 0;
$failed = 0;

foreach ($bookingIds as $bookingId) {
    if (sendBookingConfirmationEmail($koneksi, $bookingId)) {
        $sent++;
    } else {
        $failed++;
    }
}

echo json_encode([
    'ok' => true,
    'total' => count($bookingIds),
    'sent' => $sent,
    'failed' => $failed,
], JSON_PRETTY_PRINT) . PHP_EOL;
