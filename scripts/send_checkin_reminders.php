<?php
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/booking_email_notifications.php';

if (PHP_SAPI !== 'cli') {
    $token = getenv('TS_REMINDER_TOKEN') ?: '';
    if ($token !== '' && ($_GET['token'] ?? '') !== $token) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
    header('Content-Type: application/json');
}

ensureEmailNotificationSchema($koneksi);

$stmt = $koneksi->prepare("
    SELECT b.id
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    WHERE b.checkin = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
      AND b.status IN ('menunggu', 'dikonfirmasi', 'confirmed')
      AND b.checkin_reminder_email_sent_at IS NULL
      AND COALESCE(u.email_checkin_reminder_enabled, 1) = 1
      AND u.email IS NOT NULL
      AND u.email <> ''
    ORDER BY b.id ASC
");
$stmt->execute();
$bookingIds = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
$stmt->close();

$sent = 0;
$failed = 0;

foreach ($bookingIds as $bookingId) {
    if (sendCheckinReminderEmail($koneksi, $bookingId)) {
        $sent++;
    } else {
        $failed++;
    }
}

$result = [
    'ok' => true,
    'checked_date' => date('Y-m-d', strtotime('+1 day')),
    'total' => count($bookingIds),
    'sent' => $sent,
    'failed' => $failed,
];

echo PHP_SAPI === 'cli'
    ? json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL
    : json_encode($result);
