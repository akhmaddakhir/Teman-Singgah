<?php
require_once __DIR__ . '/../includes/session.php';
include "../koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /teman_singgah/index.php");
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$redirect = trim($_POST['redirect'] ?? '');

function safe_redirect_path(string $redirect): string
{
    if ($redirect === '') {
        return '';
    }

    $parts = parse_url($redirect);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return '';
    }

    $path = $parts['path'] ?? '';
    if (!str_starts_with($path, '/teman_singgah/')) {
        return '';
    }

    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
    return $path . $query . $fragment;
}

function auth_error_location(string $error, string $redirect): string
{
    $location = '/teman_singgah/index.php?auth=login&error=' . urlencode($error);
    if ($redirect !== '') {
        $location .= '&redirect=' . urlencode($redirect);
    }
    return $location;
}

$safeRedirect = safe_redirect_path($redirect);

// Validasi kosong
if (empty($email) || empty($password)) {
    header("Location: " . auth_error_location('field_kosong', $safeRedirect));
    exit;
}

// Cari user
$stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: " . auth_error_location('email_notfound', $safeRedirect));
    exit;
}

if (!password_verify($password, $data['password'])) {
    header("Location: " . auth_error_location('password_salah', $safeRedirect));
    exit;
}

if ($data['status'] === 'Nonaktif') {
    header("Location: " . auth_error_location('nonaktif', $safeRedirect));
    exit;
}

$_SESSION['id']      = $data['id'];
$_SESSION['user_id'] = $data['user_id'];
$_SESSION['nama']    = $data['nama'];
$_SESSION['email']   = $data['email'];
$_SESSION['role']    = $data['role'];
$_SESSION['photo']   = $data['photo'] ?? '';

// Ganti bagian hosts dengan ini:
if ($data['role'] === 'Host') {
    $_SESSION['host_id'] = $data['id'];
}

if ($safeRedirect !== '') {
    header("Location: " . $safeRedirect);
} elseif ($data['role'] === 'Admin') {
    header("Location: /teman_singgah/admin/pages/dashboard.php");
} elseif ($data['role'] === 'Host') {
    header("Location: /teman_singgah/host/dashboard/pages/reservations.php");
} else {
    header("Location: /teman_singgah/index.php");
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);
exit;
?>
