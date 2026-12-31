<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../koneksi.php';
require_once '../includes/booking_email_notifications.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Belum login.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$preference = (string) ($input['preference'] ?? '');
$enabled = !empty($input['enabled']) && $input['enabled'] !== 'false' ? 1 : 0;
$allowed = [
    'host_email_reservation_enabled',
    'host_checkin_reminder_enabled',
    'host_guest_message_enabled',
    'host_review_notification_enabled',
];

if (!in_array($preference, $allowed, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Preferensi tidak valid.']);
    exit;
}

ensureEmailNotificationSchema($koneksi);

$sql = "UPDATE users SET {$preference} = ? WHERE user_id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, 'is', $enabled, $_SESSION['user_id']);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

echo json_encode([
    'ok' => $ok,
    'message' => $ok ? 'Preferensi notifikasi disimpan.' : 'Gagal menyimpan preferensi.',
]);
