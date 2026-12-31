<?php
require_once __DIR__ . '/../includes/session.php';

require_once __DIR__ . '/google_config.php';

function google_safe_redirect_path(string $redirect): string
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

$redirect = google_safe_redirect_path(trim($_GET['redirect'] ?? ''));
if ($redirect !== '') {
    $_SESSION['google_auth_redirect'] = $redirect;
} else {
    unset($_SESSION['google_auth_redirect']);
}

$_SESSION['google_oauth_state'] = bin2hex(random_bytes(16));

$client = create_google_client();
$client->setState($_SESSION['google_oauth_state']);

header('Location: ' . $client->createAuthUrl());
exit;
