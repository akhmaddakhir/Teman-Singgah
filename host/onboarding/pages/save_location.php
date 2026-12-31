<?php
require_once __DIR__ . '/../../../includes/session.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['lokasi']) || !isset($data['latitude']) || !isset($data['longitude'])) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
    exit();
}

$lokasi = trim((string) $data['lokasi']);
$latitude = filter_var($data['latitude'], FILTER_VALIDATE_FLOAT);
$longitude = filter_var($data['longitude'], FILTER_VALIDATE_FLOAT);

if (strlen($lokasi) < 8) {
    echo json_encode(['status' => 'error', 'message' => 'Alamat terlalu pendek. Masukkan alamat yang lebih lengkap.']);
    exit();
}

if ($latitude === false || $longitude === false) {
    echo json_encode(['status' => 'error', 'message' => 'Koordinat lokasi tidak valid.']);
    exit();
}

// Batas kasar wilayah Indonesia, cukup longgar untuk mencegah pin tersimpan jauh di luar area layanan.
if ($latitude < -11.5 || $latitude > 6.5 || $longitude < 94.0 || $longitude > 142.5) {
    echo json_encode(['status' => 'error', 'message' => 'Pilih lokasi properti di wilayah Indonesia.']);
    exit();
}

$_SESSION['onboarding']['lokasi'] = $lokasi;
$_SESSION['onboarding']['latitude'] = $latitude;
$_SESSION['onboarding']['longitude'] = $longitude;

echo json_encode(['status' => 'ok']);
