<?php
require_once __DIR__ . '/../../includes/session.php';
require_once '../../koneksi.php';

header('Content-Type: application/json');

$listing_id = isset($_GET['listing_id']) ? (int) $_GET['listing_id'] : 0;
$checkin = isset($_GET['checkin']) ? $_GET['checkin'] : '';
$checkout = isset($_GET['checkout']) ? $_GET['checkout'] : '';

if (!$listing_id || !$checkin || !$checkout) {
    echo json_encode(['error' => 'Parameter kurang']);
    exit;
}

function parseDate($str)
{
    $parts = explode('-', $str);
    if (count($parts) === 3 && strlen($parts[2]) === 4) {
        return $parts[2] . '-' . $parts[1] . '-' . $parts[0];
    }
    return $str;
}

$checkin_db = parseDate($checkin);
$checkout_db = parseDate($checkout);

function dateRangeNights(string $checkin, string $checkout): array
{
    $nights = [];
    $period = new DatePeriod(
        new DateTime($checkin),
        new DateInterval('P1D'),
        new DateTime($checkout)
    );
    foreach ($period as $date) {
        $nights[] = $date->format('Y-m-d');
    }
    return $nights;
}

function maxBookedPerNight(array $bookings, array $nights): int
{
    $counter = array_fill_keys($nights, 0);
    foreach ($bookings as $booking) {
        foreach (dateRangeNights($booking['checkin'], $booking['checkout']) as $night) {
            if (isset($counter[$night])) {
                $counter[$night]++;
            }
        }
    }
    return empty($counter) ? 0 : max($counter);
}

$tgl_in = DateTime::createFromFormat('Y-m-d', $checkin_db);
$tgl_out = DateTime::createFromFormat('Y-m-d', $checkout_db);
if (!$tgl_in || !$tgl_out || $tgl_out <= $tgl_in) {
    echo json_encode(['error' => 'Tanggal tidak valid']);
    exit;
}

$nights = dateRangeNights($checkin_db, $checkout_db);

$stmt_rooms = $koneksi->prepare("SELECT id, nama, stok FROM listing_rooms WHERE listing_id = ? ORDER BY urutan ASC, id ASC");
$stmt_rooms->bind_param('i', $listing_id);
$stmt_rooms->execute();
$rooms_result = $stmt_rooms->get_result();
$availability = [];

while ($room = mysqli_fetch_assoc($rooms_result)) {
    $room_id = (int) $room['id'];
    $stok = max(1, (int) $room['stok']);

    $stmt_block = $koneksi->prepare("
        SELECT id FROM blocked_dates
        WHERE listing_id = ?
          AND unlocked_at IS NULL
          AND blocked_date >= ?
          AND blocked_date < ?
          AND (room_id IS NULL OR room_id = ?)
        LIMIT 1
    ");
    $stmt_block->bind_param('issi', $listing_id, $checkin_db, $checkout_db, $room_id);
    $stmt_block->execute();
    $blocked = $stmt_block->get_result()->num_rows > 0;
    $stmt_block->close();

    $stmt_booked = $koneksi->prepare("
        SELECT checkin, checkout
        FROM bookings
        WHERE listing_id = ?
          AND (room_id = ? OR room_id IS NULL)
          AND status IN ('menunggu','dikonfirmasi','confirmed')
          AND checkin < ?
          AND checkout > ?
    ");
    $stmt_booked->bind_param('iiss', $listing_id, $room_id, $checkout_db, $checkin_db);
    $stmt_booked->execute();
    $bookings = $stmt_booked->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_booked->close();

    $booked = maxBookedPerNight($bookings, $nights);
    $sisa = $blocked ? 0 : max(0, $stok - $booked);

    $availability[$room_id] = [
        'stok' => $stok,
        'booked' => $booked,
        'sisa' => $sisa,
        'blocked' => $blocked,
        'tersedia' => $sisa > 0,
    ];
}
$stmt_rooms->close();

echo json_encode(['success' => true, 'availability' => $availability]);
