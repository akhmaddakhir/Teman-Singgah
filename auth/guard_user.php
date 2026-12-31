<?php
require_once __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['role'])) {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/teman_singgah/index.php';
    header('Location: /teman_singgah/index.php?auth=login&redirect=' . urlencode($requestUri));
    exit;
}

if ($_SESSION['role'] !== 'User') {
    header('Location: /teman_singgah/index.php');
    exit;
}

$userName    = $_SESSION['nama']  ?? '';
$userRole    = $_SESSION['role']  ?? 'User';
$userInitial = strtoupper(mb_substr($userName, 0, 1));
$userPhoto   = '';

if (!empty($_SESSION['photo'])) {
    $abs = $_SERVER['DOCUMENT_ROOT'] . '/teman_singgah/assets/uploads/photos/' . $_SESSION['photo'];
    if (file_exists($abs)) {
        $userPhoto = '/teman_singgah/assets/uploads/photos/' . htmlspecialchars($_SESSION['photo']);
    }
}
