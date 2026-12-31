<?php
require_once __DIR__ . '/../includes/session.php';

require_once __DIR__ . '/google_config.php';
require_once __DIR__ . '/../koneksi.php';

function google_login_error_location(string $error, string $detail = ''): string
{
    $location = '/teman_singgah/index.php?auth=login&error=' . urlencode($error);
    if ($detail !== '') {
        $location .= '&google_detail=' . urlencode($detail);
    }

    return $location;
}

function google_fail(string $error, string $detail = ''): void
{
    unset($_SESSION['google_oauth_state'], $_SESSION['google_auth_redirect']);
    if ($detail !== '') {
        error_log('Google Login gagal: ' . $error . ' - ' . $detail);
    }
    header('Location: ' . google_login_error_location($error, $detail));
    exit;
}

function google_redirect_target_exists(string $redirect): bool
{
    $path = parse_url($redirect, PHP_URL_PATH);
    if (!is_string($path) || $path === '' || !str_starts_with($path, '/teman_singgah/')) {
        return false;
    }

    $relative = substr($path, strlen('/teman_singgah/'));
    if ($relative === '') {
        $relative = 'index.php';
    }

    $root = dirname(__DIR__);
    $target = realpath($root . '/' . $relative);
    return $target !== false && str_starts_with($target, $root);
}

function google_finish_login(array $user): void
{
    $role = (string) ($user['role'] ?? 'User');
    if (strtolower($role) === 'user') {
        $role = 'User';
    }

    $_SESSION['id'] = $user['id'];
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $role;
    $_SESSION['photo'] = $user['photo'] ?? '';

    if ($role === 'Host') {
        $_SESSION['host_id'] = $user['id'];
    } else {
        unset($_SESSION['host_id']);
    }
}

function google_next_user_id(mysqli $koneksi): string
{
    $stmt = mysqli_prepare($koneksi, 'SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM users');
    if (!$stmt) {
        google_fail('google_db_prepare_failed', mysqli_error($koneksi));
    }

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        google_fail('google_db_query_failed', $error);
    }

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return 'USR-' . str_pad((int) ($row['next_id'] ?? 1), 4, '0', STR_PAD_LEFT);
}

$state = $_GET['state'] ?? '';
if (!isset($_GET['code'])) {
    google_fail('google_code_missing', 'Parameter code tidak ada dari Google.');
}

if (empty($_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], $state)) {
    google_fail('google_state_invalid', 'State OAuth tidak cocok atau sesi sudah habis.');
}

unset($_SESSION['google_oauth_state']);

$client = create_google_client();
try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
} catch (Throwable $exception) {
    google_fail('google_token_exception', $exception->getMessage());
}

if (isset($token['error'])) {
    $detail = is_string($token['error_description'] ?? null)
        ? $token['error_description']
        : (is_string($token['error']) ? $token['error'] : 'Token error dari Google.');
    google_fail('google_token_error', $detail);
}

$client->setAccessToken($token);
$oauth = new Google_Service_Oauth2($client);
try {
    $googleUser = $oauth->userinfo->get();
} catch (Throwable $exception) {
    google_fail('google_userinfo_exception', $exception->getMessage());
}

$googleId = (string) $googleUser->getId();
$nama = trim((string) $googleUser->getName());
$email = trim((string) $googleUser->getEmail());
$photo = trim((string) $googleUser->getPicture());

if ($googleId === '') {
    google_fail('google_id_empty', 'Google ID kosong.');
}

if ($email === '') {
    google_fail('google_email_empty', 'Email Google kosong.');
}

$stmt = mysqli_prepare($koneksi, 'SELECT id, user_id, nama, email, role, status, photo FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    google_fail('google_db_prepare_failed', mysqli_error($koneksi));
}

mysqli_stmt_bind_param($stmt, 's', $email);
if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    google_fail('google_db_query_failed', $error);
}

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($user) {
    if (strtolower((string) $user['status']) === 'nonaktif') {
        google_fail('nonaktif', 'Akun user nonaktif.');
    }

    $stmt = mysqli_prepare($koneksi, 'UPDATE users SET google_id = ?, photo = ? WHERE id = ?');
    if (!$stmt) {
        google_fail('google_db_prepare_failed', mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, 'ssi', $googleId, $photo, $user['id']);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        google_fail('google_db_query_failed', $error);
    }
    mysqli_stmt_close($stmt);

    $user['photo'] = $photo;
    google_finish_login($user);
} else {
    $role = 'User';
    $status = 'Aktif';

    if (!mysqli_query($koneksi, 'LOCK TABLES users WRITE')) {
        google_fail('google_db_query_failed', mysqli_error($koneksi));
    }

    $userId = google_next_user_id($koneksi);
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO users (user_id, nama, email, google_id, role, status, photo, tanggal_daftar)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
    );

    if (!$stmt) {
        mysqli_query($koneksi, 'UNLOCK TABLES');
        google_fail('google_db_prepare_failed', mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, 'sssssss', $userId, $nama, $email, $googleId, $role, $status, $photo);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        mysqli_query($koneksi, 'UNLOCK TABLES');
        google_fail('google_db_query_failed', $error);
    }

    $newId = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);
    mysqli_query($koneksi, 'UNLOCK TABLES');

    if ($newId <= 0) {
        google_fail('google_db_insert_failed', 'Insert user Google tidak menghasilkan id.');
    }

    google_finish_login([
        'id' => $newId,
        'user_id' => $userId,
        'nama' => $nama,
        'email' => $email,
        'role' => $role,
        'photo' => $photo,
    ]);
}

$redirect = $_SESSION['google_auth_redirect'] ?? '';
unset($_SESSION['google_auth_redirect']);

if ($redirect !== '') {
    if (!google_redirect_target_exists($redirect)) {
        header('Location: /teman_singgah/index.php?google_error=redirect_target_not_found');
        exit;
    }
    header('Location: ' . $redirect);
} elseif ($_SESSION['role'] === 'Admin') {
    header('Location: /teman_singgah/admin/pages/dashboard.php');
} elseif ($_SESSION['role'] === 'Host') {
    header('Location: /teman_singgah/host/dashboard/pages/reservations.php');
} else {
    header('Location: /teman_singgah/index.php');
}
exit;
