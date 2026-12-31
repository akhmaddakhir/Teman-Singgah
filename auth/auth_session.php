<?php
require_once __DIR__ . '/../includes/session.php';

$isLoggedIn  = isset($_SESSION['nama']);
$userInitial = $isLoggedIn ? strtoupper(mb_substr($_SESSION['nama'], 0, 1)) : '';
$userName    = $isLoggedIn ? $_SESSION['nama'] : '';
$userRole    = $_SESSION['role'] ?? 'User';
$userPhoto   = '';
$userHasHostListing = false;

if ($isLoggedIn && !empty($_SESSION['photo'])) {
    $photoPath = $_SERVER['DOCUMENT_ROOT'] . '/teman_singgah/assets/uploads/photos/' . $_SESSION['photo'];
    if (file_exists($photoPath)) {
        $userPhoto = '/teman_singgah/assets/uploads/photos/' . htmlspecialchars($_SESSION['photo']);
    }
}

if ($isLoggedIn && !empty($_SESSION['id'])) {
    require_once __DIR__ . '/../koneksi.php';

    if (isset($koneksi) && $stmt = mysqli_prepare($koneksi, 'SELECT 1 FROM listings WHERE host_id = ? LIMIT 1')) {
        $userId = (int) $_SESSION['id'];
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $userHasHostListing = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($userHasHostListing) {
            $userRole = 'Host';
            $_SESSION['role'] = 'Host';
            $_SESSION['host_id'] = $userId;
        }
    }
}
