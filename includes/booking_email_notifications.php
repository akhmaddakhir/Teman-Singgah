<?php

function ts_email_config(string $key, string $default = ''): string
{
    static $localConfig = null;

    if ($localConfig === null) {
        $localConfig = [];
        $configPath = dirname(__DIR__) . '/config/email.local.php';
        if (is_file($configPath)) {
            $loaded = require $configPath;
            if (is_array($loaded)) {
                $localConfig = $loaded;
            }
        }
    }

    if (array_key_exists($key, $localConfig) && (string) $localConfig[$key] !== '') {
        return (string) $localConfig[$key];
    }

    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

function ts_smtp_configured(): bool
{
    return ts_email_config('TS_SMTP_HOST') !== ''
        && ts_email_config('TS_SMTP_USER') !== ''
        && ts_email_config('TS_SMTP_PASS') !== '';
}

function ensureEmailNotificationSchema(mysqli $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $columns = [
        ['users', 'email_booking_enabled', "ALTER TABLE users ADD COLUMN email_booking_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['users', 'email_checkin_reminder_enabled', "ALTER TABLE users ADD COLUMN email_checkin_reminder_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['users', 'promo_notification_enabled', "ALTER TABLE users ADD COLUMN promo_notification_enabled TINYINT(1) NOT NULL DEFAULT 0"],
        ['users', 'message_notification_enabled', "ALTER TABLE users ADD COLUMN message_notification_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['users', 'host_email_reservation_enabled', "ALTER TABLE users ADD COLUMN host_email_reservation_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['users', 'host_checkin_reminder_enabled', "ALTER TABLE users ADD COLUMN host_checkin_reminder_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['users', 'host_guest_message_enabled', "ALTER TABLE users ADD COLUMN host_guest_message_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['users', 'host_review_notification_enabled', "ALTER TABLE users ADD COLUMN host_review_notification_enabled TINYINT(1) NOT NULL DEFAULT 1"],
        ['bookings', 'booking_email_sent_at', "ALTER TABLE bookings ADD COLUMN booking_email_sent_at DATETIME NULL"],
        ['bookings', 'checkin_reminder_email_sent_at', "ALTER TABLE bookings ADD COLUMN checkin_reminder_email_sent_at DATETIME NULL"],
    ];

    foreach ($columns as [$table, $column, $sql]) {
        $stmt = $db->prepare("
            SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
        ");
        if (!$stmt) {
            continue;
        }
        $stmt->bind_param('ss', $table, $column);
        $stmt->execute();
        $exists = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
        $stmt->close();

        if (!$exists) {
            @$db->query($sql);
        }
    }

    $done = true;
}

function ts_mail_headers(string $fromEmail, string $fromName): string
{
    $encodedName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    return implode("\r\n", [
        "From: {$encodedName} <{$fromEmail}>",
        "Reply-To: {$fromEmail}",
        "MIME-Version: 1.0",
        "Content-Type: text/plain; charset=UTF-8",
        "X-Mailer: Teman Singgah",
    ]);
}

function smtpRead($socket): string
{
    $data = '';
    while (($line = fgets($socket, 515)) !== false) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtpCommand($socket, string $command, array $expectedCodes): void
{
    fwrite($socket, $command . "\r\n");
    $response = smtpRead($socket);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException(trim($response));
    }
}

function sendSmtpEmail(string $to, string $subject, string $body): bool
{
    $host = ts_email_config('TS_SMTP_HOST');
    $username = ts_email_config('TS_SMTP_USER');
    $password = ts_email_config('TS_SMTP_PASS');
    if ($host === '' || $username === '' || $password === '') {
        return false;
    }

    $port = (int) ts_email_config('TS_SMTP_PORT', '465');
    $secure = strtolower(ts_email_config('TS_SMTP_SECURE', 'ssl'));
    $fromEmail = ts_email_config('TS_MAIL_FROM', $username);
    $fromName = ts_email_config('TS_MAIL_FROM_NAME', 'Teman Singgah');
    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        error_log("SMTP connection failed: {$errstr}");
        return false;
    }

    try {
        smtpRead($socket);
        smtpCommand($socket, 'EHLO teman-singgah.local', [250]);
        if ($secure === 'tls') {
            smtpCommand($socket, 'STARTTLS', [220]);
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            smtpCommand($socket, 'EHLO teman-singgah.local', [250]);
        }
        smtpCommand($socket, 'AUTH LOGIN', [334]);
        smtpCommand($socket, base64_encode($username), [334]);
        smtpCommand($socket, base64_encode($password), [235]);
        smtpCommand($socket, "MAIL FROM:<{$fromEmail}>", [250]);
        smtpCommand($socket, "RCPT TO:<{$to}>", [250, 251]);
        smtpCommand($socket, 'DATA', [354]);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $message = implode("\r\n", [
            "To: <{$to}>",
            "Subject: {$encodedSubject}",
            ts_mail_headers($fromEmail, $fromName),
            '',
            str_replace(["\r\n", "\r"], "\n", $body),
        ]);
        fwrite($socket, str_replace("\n.", "\n..", $message) . "\r\n.\r\n");
        $response = smtpRead($socket);
        smtpCommand($socket, 'QUIT', [221]);
        fclose($socket);

        return (int) substr($response, 0, 3) === 250;
    } catch (Throwable $e) {
        error_log('SMTP send failed: ' . $e->getMessage());
        fclose($socket);
        return false;
    }
}

function sendTemanSinggahEmail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if (sendSmtpEmail($to, $subject, $body)) {
        return true;
    }

    if (strtolower(ts_email_config('TS_MAIL_FALLBACK', 'false')) !== 'true') {
        return false;
    }

    $fromEmail = ts_email_config('TS_MAIL_FROM', 'noreply@temansinggah.local');
    $fromName = ts_email_config('TS_MAIL_FROM_NAME', 'Teman Singgah');
    return @mail($to, $subject, $body, ts_mail_headers($fromEmail, $fromName));
}

function formatTanggalEmail(?string $date): string
{
    if (!$date) {
        return '-';
    }

    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $time = strtotime($date);
    if (!$time) {
        return $date;
    }
    return date('d', $time) . ' ' . $bulan[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
}

function formatRupiahEmail($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function getBookingEmailDetails(mysqli $db, int $bookingId): ?array
{
    $stmt = $db->prepare("
        SELECT
            b.id, b.checkin, b.checkout, b.jumlah_tamu, b.total_harga, b.status,
            b.booking_email_sent_at, b.checkin_reminder_email_sent_at,
            u.nama AS nama_tamu, u.email,
            COALESCE(u.email_booking_enabled, 1) AS email_booking_enabled,
            COALESCE(u.email_checkin_reminder_enabled, 1) AS email_checkin_reminder_enabled,
            l.judul AS nama_listing,
            r.nama AS nama_kamar
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN listings l ON l.id = b.listing_id
        LEFT JOIN listing_rooms r ON r.id = b.room_id
        WHERE b.id = ?
        LIMIT 1
    ");
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $bookingId);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $booking ?: null;
}

function bookingEmailBody(array $booking): string
{
    $bookingCode = '#RSV-' . date('Y') . '-' . str_pad((string) $booking['id'], 4, '0', STR_PAD_LEFT);
    $roomLine = !empty($booking['nama_kamar']) ? "\nKamar: {$booking['nama_kamar']}" : '';

    return "Halo {$booking['nama_tamu']},\n\n"
        . "Booking kamu berhasil dibuat dan sedang menunggu verifikasi pembayaran.\n\n"
        . "Kode booking: {$bookingCode}\n"
        . "Penginapan: {$booking['nama_listing']}{$roomLine}\n"
        . "Check-in: " . formatTanggalEmail($booking['checkin']) . "\n"
        . "Check-out: " . formatTanggalEmail($booking['checkout']) . "\n"
        . "Jumlah tamu: {$booking['jumlah_tamu']}\n"
        . "Total: " . formatRupiahEmail($booking['total_harga']) . "\n\n"
        . "Kamu bisa melihat detail booking di halaman Riwayat atau Notifikasi akun Teman Singgah.\n\n"
        . "Salam,\nTeman Singgah";
}

function checkinReminderEmailBody(array $booking): string
{
    $roomLine = !empty($booking['nama_kamar']) ? "\nKamar: {$booking['nama_kamar']}" : '';

    return "Halo {$booking['nama_tamu']},\n\n"
        . "Pengingat ramah: besok adalah jadwal check-in kamu.\n\n"
        . "Penginapan: {$booking['nama_listing']}{$roomLine}\n"
        . "Check-in: " . formatTanggalEmail($booking['checkin']) . "\n"
        . "Check-out: " . formatTanggalEmail($booking['checkout']) . "\n"
        . "Jumlah tamu: {$booking['jumlah_tamu']}\n\n"
        . "Pastikan dokumen dan kebutuhan perjalananmu sudah siap. Selamat menikmati singgahmu.\n\n"
        . "Salam,\nTeman Singgah";
}

function sendBookingConfirmationEmail(mysqli $db, int $bookingId): bool
{
    ensureEmailNotificationSchema($db);
    $booking = getBookingEmailDetails($db, $bookingId);
    if (!$booking || (int) $booking['email_booking_enabled'] !== 1 || !empty($booking['booking_email_sent_at'])) {
        return false;
    }

    $sent = sendTemanSinggahEmail($booking['email'], 'Booking Teman Singgah berhasil dibuat', bookingEmailBody($booking));
    if ($sent) {
        $stmt = $db->prepare("UPDATE bookings SET booking_email_sent_at = NOW() WHERE id = ?");
        $stmt->bind_param('i', $bookingId);
        $stmt->execute();
        $stmt->close();
    }
    return $sent;
}

function sendCheckinReminderEmail(mysqli $db, int $bookingId): bool
{
    ensureEmailNotificationSchema($db);
    $booking = getBookingEmailDetails($db, $bookingId);
    if (!$booking || (int) $booking['email_checkin_reminder_enabled'] !== 1 || !empty($booking['checkin_reminder_email_sent_at'])) {
        return false;
    }

    $sent = sendTemanSinggahEmail($booking['email'], 'Pengingat check-in besok', checkinReminderEmailBody($booking));
    if ($sent) {
        $stmt = $db->prepare("UPDATE bookings SET checkin_reminder_email_sent_at = NOW() WHERE id = ?");
        $stmt->bind_param('i', $bookingId);
        $stmt->execute();
        $stmt->close();
    }
    return $sent;
}
