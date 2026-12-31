<?php
require_once __DIR__ . '/../includes/booking_email_notifications.php';

$recipient = $argv[1] ?? ($_GET['to'] ?? '');
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    $message = 'Usage: php scripts/test_email.php nama@email.com';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
    http_response_code(422);
    echo $message;
    exit;
}

$sent = sendTemanSinggahEmail(
    $recipient,
    'Tes email Teman Singgah',
    "Halo,\n\nIni adalah tes email dari Teman Singgah.\n\nKalau email ini masuk, SMTP sudah siap dipakai untuk notifikasi booking.\n"
);

$result = [
    'ok' => $sent,
    'to' => $recipient,
    'smtp_configured' => ts_smtp_configured(),
];

if (PHP_SAPI === 'cli') {
    echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
    exit($sent ? 0 : 1);
}

header('Content-Type: application/json');
echo json_encode($result);
