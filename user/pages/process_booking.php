<?php
require_once __DIR__ . '/../../includes/session.php';
require_once '../../koneksi.php';
require_once '../../includes/booking_email_notifications.php';

if (!isset($_SESSION['id'])) {
    header('Location: /teman_singgah/index.php?auth=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: payment_confirm.php');
    exit;
}

function validatePromo(mysqli $db, string $kode, int $user_id, int $jumlah_malam): array
{
    if (empty($kode))
        return ['valid' => false, 'message' => 'Kode kosong.'];

    $stmt = $db->prepare("
        SELECT * FROM promo_codes
        WHERE kode = ?
          AND status = 'aktif'
          AND berlaku_dari  <= CURDATE()
          AND berlaku_hingga >= CURDATE()
        LIMIT 1
    ");
    $stmt->bind_param('s', $kode);
    $stmt->execute();
    $promo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$promo)
        return ['valid' => false, 'message' => 'Kode promo tidak valid atau sudah kedaluwarsa.'];
    if ($jumlah_malam < $promo['min_malam'])
        return ['valid' => false, 'message' => "Promo ini minimal {$promo['min_malam']} malam."];
    if ($promo['maks_pakai'] !== null && $promo['sudah_dipakai'] >= $promo['maks_pakai'])
        return ['valid' => false, 'message' => 'Kuota promo sudah habis.'];

    if ($promo['maks_pakai_per_user'] !== null) {
        $stmt2 = $db->prepare("SELECT COUNT(*) AS total FROM promo_usage WHERE promo_id = ? AND user_id = ?");
        $stmt2->bind_param('ii', $promo['id'], $user_id);
        $stmt2->execute();
        $used = $stmt2->get_result()->fetch_assoc()['total'];
        $stmt2->close();

        if ($used >= $promo['maks_pakai_per_user']) {
            $ket = $promo['maks_pakai_per_user'] == 1
                ? 'Kamu sudah pernah memakai promo ini.'
                : "Kamu sudah memakai promo ini {$promo['maks_pakai_per_user']}x (batas tercapai).";
            return ['valid' => false, 'message' => $ket];
        }
    }

    return [
        'valid' => true,
        'promo_id' => $promo['id'],
        'diskon' => $promo['diskon_persen'],
        'judul' => $promo['judul'],
    ];
}

function redirectBookingError(mysqli $db, string $message, string $redirect_params, bool $rollback = false): void
{
    if ($rollback) {
        $db->rollback();
    }
    $_SESSION['booking_error'] = $message;
    header("Location: payment_confirm.php?$redirect_params");
    exit;
}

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

$user_id = $_SESSION['id'];
ensureEmailNotificationSchema($koneksi);
$listing_id = intval($_POST['listing_id'] ?? 0);
$room_id = intval($_POST['room_id'] ?? 0) ?: null;
$checkin = trim($_POST['checkin'] ?? '');
$checkout = trim($_POST['checkout'] ?? '');
$jumlah_tamu = intval($_POST['jumlah_tamu'] ?? 1);
$metode = trim($_POST['metode_bayar'] ?? 'gopay');
$kode_promo = strtoupper(trim($_POST['kode_promo'] ?? ''));
$waktu_bayar = trim($_POST['waktu_bayar'] ?? 'now');
$tipe_bayar = $waktu_bayar === 'later' ? 'dp' : 'lunas';
$metode_ewallet = ['gopay', 'ovo', 'dana'];
$metode_kartu = ['visa', 'mastercard'];
$metode_diizinkan = array_merge($metode_ewallet, $metode_kartu);

$no_hp = preg_replace('/\D+/', '', trim($_POST['no_hp'] ?? ''));
$nama_kartu = trim($_POST['nama_kartu'] ?? '');
$nomor_kartu_input = preg_replace('/\D+/', '', trim($_POST['nomor_kartu'] ?? ''));

if (!in_array($metode, $metode_diizinkan, true)) {
    $metode = 'gopay';
}

$redirect_params = http_build_query([
    'listing_id' => $listing_id,
    'room_id' => $room_id,
    'checkin' => $checkin,
    'checkout' => $checkout,
    'jumlah_tamu' => $jumlah_tamu,
    'promo' => $kode_promo,
]);

if (!$listing_id || !$checkin || !$checkout) {
    redirectBookingError($koneksi, 'Data tidak lengkap.', $redirect_params);
}

if (in_array($metode, $metode_ewallet, true) && !preg_match('/^[0-9]{8,14}$/', $no_hp)) {
    redirectBookingError($koneksi, 'Nomor HP pembayaran tidak valid.', $redirect_params);
}

if (in_array($metode, $metode_kartu, true)) {
    if (!preg_match('/^[0-9]{4}$/', $nomor_kartu_input) && !preg_match('/^[0-9]{13,19}$/', $nomor_kartu_input)) {
        redirectBookingError($koneksi, 'Data kartu tidak valid.', $redirect_params);
    }
    if ($nama_kartu === '') {
        redirectBookingError($koneksi, 'Nama pemilik kartu wajib diisi.', $redirect_params);
    }
}

$tgl_in = DateTime::createFromFormat('Y-m-d', $checkin);
$tgl_out = DateTime::createFromFormat('Y-m-d', $checkout);
if (!$tgl_in || !$tgl_out || $tgl_out <= $tgl_in) {
    redirectBookingError($koneksi, 'Tanggal tidak valid.', $redirect_params);
}
if ($tgl_in < new DateTime('today')) {
    redirectBookingError($koneksi, 'Tanggal check-in tidak boleh di masa lalu.', $redirect_params);
}
$jumlah_malam = (int) $tgl_in->diff($tgl_out)->days;
$nights = dateRangeNights($checkin, $checkout);

$koneksi->begin_transaction();

$stmt = $koneksi->prepare("
    SELECT id, harga_malam, max_tamu
    FROM listings
    WHERE id = ? AND status = 'aktif'
    LIMIT 1
    FOR UPDATE
");
$stmt->bind_param('i', $listing_id);
$stmt->execute();
$listing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$listing) {
    redirectBookingError($koneksi, 'Penginapan tidak ditemukan.', $redirect_params, true);
}

$stmt = $koneksi->prepare("SELECT COUNT(*) AS total FROM listing_rooms WHERE listing_id = ?");
$stmt->bind_param('i', $listing_id);
$stmt->execute();
$has_rooms = ((int) $stmt->get_result()->fetch_assoc()['total']) > 0;
$stmt->close();

$room = null;
if ($has_rooms) {
    if (!$room_id) {
        redirectBookingError($koneksi, 'Pilih kamar terlebih dahulu.', $redirect_params, true);
    }

    $stmt = $koneksi->prepare("
        SELECT id, harga_malam, max_tamu, stok
        FROM listing_rooms
        WHERE id = ? AND listing_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->bind_param('ii', $room_id, $listing_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$room) {
        redirectBookingError($koneksi, 'Kamar tidak ditemukan.', $redirect_params, true);
    }
}

$kapasitas = $room ? (int) $room['max_tamu'] : (int) $listing['max_tamu'];
if ($jumlah_tamu < 1 || $jumlah_tamu > $kapasitas) {
    redirectBookingError($koneksi, "Jumlah tamu melebihi kapasitas maksimal ({$kapasitas} tamu).", $redirect_params, true);
}

$stmt = $koneksi->prepare("
    SELECT blocked_date
    FROM blocked_dates
    WHERE listing_id = ?
      AND unlocked_at IS NULL
      AND blocked_date >= ?
      AND blocked_date < ?
      AND (room_id IS NULL OR room_id = ?)
    LIMIT 1
");
$room_id_for_block = $room_id ?: 0;
$stmt->bind_param('issi', $listing_id, $checkin, $checkout, $room_id_for_block);
$stmt->execute();
$blocked = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($blocked) {
    redirectBookingError($koneksi, 'Tanggal yang dipilih sedang tidak tersedia.', $redirect_params, true);
}

$active_status_sql = "('menunggu','dikonfirmasi','confirmed')";
if ($room) {
    $stmt = $koneksi->prepare("
        SELECT checkin, checkout
        FROM bookings
        WHERE listing_id = ?
          AND (room_id = ? OR room_id IS NULL)
          AND status IN $active_status_sql
          AND checkin < ?
          AND checkout > ?
        FOR UPDATE
    ");
    $stmt->bind_param('iiss', $listing_id, $room_id, $checkout, $checkin);
    $stok_total = max(1, (int) ($room['stok'] ?? 1));
} else {
    $stmt = $koneksi->prepare("
        SELECT checkin, checkout
        FROM bookings
        WHERE listing_id = ?
          AND status IN $active_status_sql
          AND checkin < ?
          AND checkout > ?
        FOR UPDATE
    ");
    $stmt->bind_param('iss', $listing_id, $checkout, $checkin);
    $stok_total = 1;
}
$stmt->execute();
$overlap_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (maxBookedPerNight($overlap_bookings, $nights) >= $stok_total) {
    redirectBookingError($koneksi, 'Tanggal sudah penuh. Pilih tanggal lain.', $redirect_params, true);
}

$harga_malam = (float) ($room['harga_malam'] ?? $listing['harga_malam']);
$subtotal = $harga_malam * $jumlah_malam;
$diskon_amt = 0;
$promo_id = null;

if ($kode_promo) {
    $cek = validatePromo($koneksi, $kode_promo, $user_id, $jumlah_malam);
    if (!$cek['valid']) {
        redirectBookingError($koneksi, $cek['message'], $redirect_params, true);
    }
    $promo_id = $cek['promo_id'];
    $diskon_amt = $subtotal * ($cek['diskon'] / 100);
}

$biaya_layanan = (int) round(($subtotal - $diskon_amt) * 0.05);
$total_harga = $subtotal - $diskon_amt + $biaya_layanan;

$dp_amount = $tipe_bayar === 'dp' ? (int) round($total_harga * 0.10) : $total_harga;
$sisa_bayar = $total_harga - $dp_amount;

$stmt = $koneksi->prepare("
    INSERT INTO bookings
        (listing_id, user_id, room_id, checkin, checkout,
         jumlah_tamu, total_harga, dp_amount, sisa_bayar, tipe_bayar,
         status, metode_bayar, kode_promo)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?, ?)
");
$stmt->bind_param(
    'iiissiddiiss',
    $listing_id,
    $user_id,
    $room_id,
    $checkin,
    $checkout,
    $jumlah_tamu,
    $total_harga,
    $dp_amount,
    $sisa_bayar,
    $tipe_bayar,
    $metode,
    $kode_promo
);

if ($stmt->execute()) {
    $booking_id = $koneksi->insert_id;
    $stmt->close();

    if ($room_id) {
        require_once 'check_room_stock.php';
        syncRoomStock($koneksi, $listing_id, $room_id);
    }

    $jumlah_trx = $dp_amount;
    $is_kartu = in_array($metode, $metode_kartu, true);
    $last4 = $is_kartu ? substr($nomor_kartu_input, -4) : '';

    $trx_no_hp = in_array($metode, $metode_ewallet, true) ? $no_hp : null;
    $trx_nama_kartu = $is_kartu ? $nama_kartu : null;
    $trx_nomor_kartu = $is_kartu ? '**** **** **** ' . $last4 : null;
    $trx_expired_kartu = null;
    $trx_cvv = null;

    $trx = $koneksi->prepare("
    INSERT INTO transactions
        (booking_id, jumlah, metode, no_hp, nama_kartu,
         nomor_kartu, expired_kartu, cvv, status, dibayar_pada)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', NOW())
");
    $trx->bind_param(
        'idssssss',
        $booking_id,
        $jumlah_trx,
        $metode,
        $trx_no_hp,
        $trx_nama_kartu,
        $trx_nomor_kartu,
        $trx_expired_kartu,
        $trx_cvv
    );
    if (!$trx->execute()) {
        $trx->close();
        redirectBookingError($koneksi, 'Gagal menyimpan transaksi pembayaran. Coba lagi.', $redirect_params, true);
    }
    $trx->close();

    if ($promo_id) {
        $pu = $koneksi->prepare("INSERT INTO promo_usage (promo_id, user_id, booking_id) VALUES (?, ?, ?)");
        $pu->bind_param('iii', $promo_id, $user_id, $booking_id);
        $pu->execute();
        $pu->close();

        $up = $koneksi->prepare("UPDATE promo_codes SET sudah_dipakai = sudah_dipakai + 1 WHERE id = ?");
        $up->bind_param('i', $promo_id);
        $up->execute();
        $up->close();
    }

    $_SESSION['last_booking_id'] = $booking_id;
    $koneksi->commit();
    sendBookingConfirmationEmail($koneksi, $booking_id);
    $koneksi->close();
    header('Location: payment_success.php');
    exit;

} else {
    $stmt->close();
    redirectBookingError($koneksi, 'Gagal menyimpan reservasi. Coba lagi.', $redirect_params, true);
}
