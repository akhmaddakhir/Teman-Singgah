<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/session.php';
require_once '../../koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Anda harus login terlebih dahulu.']);
    exit;
}

$user_id    = (int) $_SESSION['id'];
$rating     = (int) ($_POST['rating']     ?? 0);
$komentar   = trim($_POST['komentar']     ?? '');
$booking_id = isset($_POST['booking_id']) && (int)$_POST['booking_id'] > 0
                ? (int)$_POST['booking_id']
                : null;
$listing_id = (int) ($_POST['listing_id'] ?? 0);

function findEligibleReviewBooking(mysqli $koneksi, int $user_id, int $listing_id): ?array
{
    $stmt = mysqli_prepare($koneksi, "
        SELECT b.id, b.listing_id
        FROM bookings b
        JOIN listings l ON l.id = b.listing_id
        WHERE b.user_id = ?
          AND b.listing_id = ?
          AND l.host_id <> ?
          AND (
            b.status = 'selesai'
            OR (b.status IN ('dikonfirmasi', 'confirmed') AND b.checkout <= CURDATE())
          )
          AND NOT EXISTS (
            SELECT 1 FROM reviews r
            WHERE r.user_id = b.user_id
              AND (r.booking_id = b.id OR (r.booking_id IS NULL AND r.listing_id = b.listing_id))
          )
        ORDER BY b.checkout DESC, b.id DESC
        LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt, 'iii', $user_id, $listing_id, $user_id);
    mysqli_stmt_execute($stmt);
    $booking = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    return $booking ?: null;
}

// Validasi rating & komentar
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating harus antara 1 sampai 5.']);
    exit;
}
if (mb_strlen($komentar) < 10) {
    echo json_encode(['success' => false, 'message' => 'Komentar terlalu pendek, minimal 10 karakter.']);
    exit;
}
if (mb_strlen($komentar) > 1000) {
    echo json_encode(['success' => false, 'message' => 'Komentar terlalu panjang, maksimal 1000 karakter.']);
    exit;
}

// ── Kondisi 1: dari history (ada booking_id) ──
if ($booking_id !== null) {
    // Pastikan booking milik user & statusnya selesai, ambil listing_id dari sana
    $stmt = mysqli_prepare($koneksi, "
        SELECT b.id, b.listing_id
        FROM bookings b
        JOIN listings l ON l.id = b.listing_id
        WHERE b.id = ?
          AND b.user_id = ?
          AND l.host_id <> ?
          AND (
            b.status = 'selesai'
            OR (b.status IN ('dikonfirmasi', 'confirmed') AND b.checkout <= CURDATE())
          )
        LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt, 'iii', $booking_id, $user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $booking = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Anda hanya bisa mengulas setelah pernah menginap.']);
        exit;
    }

    $listing_id = $booking['listing_id'];

    // Cek duplikat per booking
    $stmt = mysqli_prepare($koneksi, "
        SELECT id FROM reviews
        WHERE user_id = ?
          AND (booking_id = ? OR (booking_id IS NULL AND listing_id = ?))
        LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt, 'iii', $user_id, $booking_id, $listing_id);
    mysqli_stmt_execute($stmt);
    $dup = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if ($dup) {
        echo json_encode(['success' => false, 'message' => 'Anda sudah mengulas perjalanan ini.']);
        exit;
    }

// ── Kondisi 2: dari detail_card (hanya listing_id) ──
} else {
    if ($listing_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
        exit;
    }

    $booking = findEligibleReviewBooking($koneksi, $user_id, $listing_id);
    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Anda hanya bisa menulis ulasan setelah booking selesai dan belum pernah diulas.']);
        exit;
    }

    $booking_id = (int) $booking['id'];
    $listing_id = (int) $booking['listing_id'];
}

// ── Insert review ──
$stmt = mysqli_prepare($koneksi, "
    INSERT INTO reviews (booking_id, user_id, listing_id, rating, komentar, dibuat_pada)
    VALUES (?, ?, ?, ?, ?, NOW())
");
mysqli_stmt_bind_param($stmt, 'iiiis', $booking_id, $user_id, $listing_id, $rating, $komentar);

if (mysqli_stmt_execute($stmt)) {
    $review_id = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);
    echo json_encode([
        'success'   => true,
        'message'   => 'Ulasan berhasil disimpan.',
        'review_id' => $review_id,
    ]);
} else {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ulasan. Silakan coba lagi.']);
}
