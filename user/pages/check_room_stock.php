<?php
function syncRoomStock(mysqli $koneksi, int $listing_id, int $room_id): void
{
    // Ambil stok total kamar
    $stmt = $koneksi->prepare("
        SELECT stok FROM listing_rooms
        WHERE id = ? AND listing_id = ?
        LIMIT 1
    ");
    $stmt->bind_param('ii', $room_id, $listing_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row)
        return;
    $stok_total = (int) $row['stok'];

    // Hitung booking aktif per tanggal untuk kamar ini
    $stmt = $koneksi->prepare("
        SELECT checkin, checkout FROM bookings
        WHERE listing_id = ?
          AND (room_id = ? OR room_id IS NULL)
          AND status IN ('menunggu','dikonfirmasi','confirmed')
    ");
    $stmt->bind_param('ii', $listing_id, $room_id);
    $stmt->execute();
    $r = $stmt->get_result();

    $counter = [];
    while ($b = mysqli_fetch_assoc($r)) {
        $period = new DatePeriod(
            new DateTime($b['checkin']),
            new DateInterval('P1D'),
            new DateTime($b['checkout'])
        );
        foreach ($period as $d) {
            $key = $d->format('Y-m-d');
            $counter[$key] = ($counter[$key] ?? 0) + 1;
        }
    }
    $stmt->close();

    $now = date('Y-m-d');

    // Block tanggal yang stoknya penuh, buka yang sudah ada ruang lagi
    foreach ($counter as $date => $booked) {
        if ($date < $now)
            continue;

        $stmt = $koneksi->prepare("
            SELECT id FROM blocked_dates
            WHERE listing_id = ? AND room_id = ?
              AND blocked_date = ? AND blocked_by = 'system' AND unlocked_at IS NULL
        ");
        $stmt->bind_param('iis', $listing_id, $room_id, $date);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($booked >= $stok_total && !$exists) {
            $stmt = $koneksi->prepare("
                INSERT IGNORE INTO blocked_dates
                    (listing_id, room_id, blocked_date, blocked_by, reason)
                VALUES (?, ?, ?, 'system', 'Stok kamar penuh')
            ");
            $stmt->bind_param('iis', $listing_id, $room_id, $date);
            $stmt->execute();
            $stmt->close();
        } elseif ($booked < $stok_total && $exists) {
            $stmt = $koneksi->prepare("
                UPDATE blocked_dates SET unlocked_at = NOW()
                WHERE listing_id = ? AND room_id = ?
                  AND blocked_date = ? AND blocked_by = 'system' AND unlocked_at IS NULL
            ");
            $stmt->bind_param('iis', $listing_id, $room_id, $date);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Buka tanggal yang tidak ada booking sama sekali
    if (empty($counter)) {
        $stmt = $koneksi->prepare("
            UPDATE blocked_dates SET unlocked_at = NOW()
            WHERE listing_id = ? AND room_id = ?
              AND blocked_by = 'system' AND unlocked_at IS NULL
        ");
        $stmt->bind_param('ii', $listing_id, $room_id);
        $stmt->execute();
        $stmt->close();
    } else {
        $tanggal_ada = array_keys($counter);
        $placeholders = implode(',', array_fill(0, count($tanggal_ada), '?'));
        $types = 'ii' . str_repeat('s', count($tanggal_ada));
        $params = array_merge([$listing_id, $room_id], $tanggal_ada);
        $stmt = $koneksi->prepare("
            UPDATE blocked_dates SET unlocked_at = NOW()
            WHERE listing_id = ? AND room_id = ?
              AND blocked_by = 'system' AND unlocked_at IS NULL
              AND blocked_date NOT IN ($placeholders)
        ");
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();
    }
}
