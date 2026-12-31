<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once '../../../koneksi.php';

if (!isset($_SESSION['id'])) {
  header('Location: /teman_singgah/index.php?auth=login&redirect=' . urlencode('/teman_singgah/host/onboarding/pages/save_exit.php'));
  exit;
}

$name = $_SESSION['nama'] ?? 'Host';
$draft = $_SESSION['onboarding'] ?? [];
$archivedDrafts = array_values(array_filter($_SESSION['onboarding_drafts'] ?? [], 'is_array'));
$userId = (int) ($_SESSION['id'] ?? 0);
$existingListings = [];

$stmt = mysqli_prepare($koneksi, "
  SELECT l.id, l.judul, l.tipe_properti, l.dibuat_pada, lp.nama_file AS foto_cover
  FROM listings l
  LEFT JOIN listing_photos lp ON lp.listing_id = l.id AND lp.adalah_cover = 1
  WHERE l.host_id = ?
  ORDER BY l.dibuat_pada DESC
  LIMIT 3
");
if ($stmt) {
  mysqli_stmt_bind_param($stmt, 'i', $userId);
  mysqli_stmt_execute($stmt);
  $existingListings = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
}

function draftHasContent(array $draft): bool
{
  foreach ($draft as $key => $value) {
    if (in_array($key, ['draft_id', 'started_at'], true)) {
      continue;
    }

    if (is_array($value) && count($value) > 0) {
      return true;
    }

    if (!is_array($value) && trim((string) $value) !== '') {
      return true;
    }
  }

  return false;
}

function withDraftMeta(array $draft): array
{
  if (empty($draft['draft_id'])) {
    $draft['draft_id'] = uniqid('draft_', true);
  }

  if (empty($draft['started_at'])) {
    $draft['started_at'] = date('Y-m-d');
  }

  return $draft;
}

function archiveDraft(array $draft, array $archivedDrafts): array
{
  if (!draftHasContent($draft)) {
    return $archivedDrafts;
  }

  $draft = withDraftMeta($draft);
  $updated = false;

  foreach ($archivedDrafts as $index => $archivedDraft) {
    if (($archivedDraft['draft_id'] ?? '') === $draft['draft_id']) {
      $archivedDrafts[$index] = $draft;
      $updated = true;
      break;
    }
  }

  if (!$updated) {
    array_unshift($archivedDrafts, $draft);
  }

  return array_values($archivedDrafts);
}

function pullArchivedDraft(string $draftId, array $archivedDrafts, ?array &$selectedDraft): array
{
  $selectedDraft = null;

  foreach ($archivedDrafts as $index => $archivedDraft) {
    if (($archivedDraft['draft_id'] ?? '') === $draftId) {
      $selectedDraft = $archivedDraft;
      unset($archivedDrafts[$index]);
      break;
    }
  }

  return array_values($archivedDrafts);
}

if (isset($_GET['new']) && $_GET['new'] === '1') {
  $archivedDrafts = archiveDraft($draft, $archivedDrafts);
  $_SESSION['onboarding_drafts'] = $archivedDrafts;
  unset($_SESSION['onboarding']);
  header('Location: about_place.html');
  exit;
}

if (isset($_GET['resume'])) {
  $archivedDrafts = pullArchivedDraft((string) $_GET['resume'], $archivedDrafts, $selectedDraft);

  if ($selectedDraft !== null) {
    $archivedDrafts = archiveDraft($draft, $archivedDrafts);
    $_SESSION['onboarding_drafts'] = $archivedDrafts;
    $_SESSION['onboarding'] = withDraftMeta($selectedDraft);
    header('Location: ' . nextOnboardingPage($_SESSION['onboarding']));
    exit;
  }
}

if (empty($draft) && empty($archivedDrafts)) {
  header('Location: about_place.html');
  exit;
}

if (!empty($draft)) {
  $draft = withDraftMeta($draft);
  $_SESSION['onboarding'] = $draft;
}

function e($value): string
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDateId(?string $date): string
{
  if (!$date) return date('d M Y');
  return date('d M Y', strtotime($date));
}

function nextOnboardingPage(array $draft): string
{
  $steps = [
    'tipe_properti' => 'category.php',
    'tipe_privasi' => 'privacy_type.php',
    'lokasi' => 'location.php',
    'max_tamu' => 'floor_plan.php',
    'rooms' => 'rooms.php',
    'fasilitas' => 'amenities.php',
    'foto' => 'photos.php',
    'judul' => 'title.php',
    'deskripsi' => 'description.php',
    'tipe_booking' => 'booking_settings.php',
    'harga_malam' => 'price.php',
    'policies' => 'policies.php',
    'diskon' => 'discount.php',
  ];

  foreach ($steps as $field => $page) {
    if (!isset($draft[$field]) || $draft[$field] === '' || (is_array($draft[$field]) && count($draft[$field]) === 0)) {
      return $page;
    }
  }

  return 'safety.php';
}

function draftCard(array $draft, ?string $href = null): array
{
  $propertyType = $draft['tipe_properti'] ?? 'properti';
  $title = $draft['judul'] ?? ucfirst($propertyType) . ' baru';
  $cover = '';

  if (!empty($draft['foto']) && is_array($draft['foto'])) {
    $cover = '/teman_singgah/assets/uploads/listings/' . e($draft['foto'][0]);
  }

  return [
    'href' => $href ?? nextOnboardingPage($draft),
    'cover' => $cover,
    'title' => $title,
    'property_type' => $propertyType,
    'started' => formatDateId($draft['started_at'] ?? null),
  ];
}

$draftCards = [];
if (!empty($draft)) {
  $draftCards[] = draftCard($draft);
}

foreach ($archivedDrafts as $archivedDraft) {
  if (!draftHasContent($archivedDraft) || empty($archivedDraft['draft_id'])) {
    continue;
  }

  $draftCards[] = draftCard($archivedDraft, 'save_exit.php?resume=' . urlencode((string) $archivedDraft['draft_id']));
}

$_SESSION['onboarding_drafts'] = $archivedDrafts;
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Simpan & Keluar | Teman Singgah</title>
  <link rel="icon" href="../../../assets/logo/logo_temansinggah.svg" />
  <link rel="stylesheet" href="../../../components/root.css" />
  <link rel="stylesheet" href="../../../components/navbar.css" />
  <link rel="stylesheet" href="../onboarding.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script type="module" src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js"></script>
</head>

<body class="onboarding-page">
  <header class="navbar">
    <nav class="navbar-container">
      <a href="../../../index.php" class="logo-link"></a>
      <div class="logo-section">
        <img src="../../../assets/logo/logo_temansinggah.svg" alt="Logo Teman Singgah" class="logo-icon" />
        <img src="../../../assets/logo/label_temansinggah.svg" alt="Brand Name Teman Singgah" class="logo-name" />
      </div>
      <div class="header-actions">
        <a href="../../../user/pages/messages.html"><button class="ghost-button">Pertanyaan?</button></a>
        <a href="../../../index.php"><button class="ghost-button">Keluar</button></a>
      </div>
    </nav>
  </header>

  <main class="main-content wide save-exit-content">
    <div class="page-header">
      <span class="step-label">Listing host</span>
      <h2>Selamat datang kembali, <?= e($name) ?></h2>
      <p>Lanjutkan draft yang tersimpan atau mulai listing baru saat Anda siap.</p>
    </div>

    <section class="save-exit-section">
      <div class="section-heading-row">
        <h2>Lanjutkan listing Anda</h2>
      </div>

      <?php if (!empty($draftCards)): ?>
        <?php foreach ($draftCards as $draftCard): ?>
          <a href="<?= e($draftCard['href']) ?>" class="draft-card">
            <?php if ($draftCard['cover']): ?>
              <img src="<?= $draftCard['cover'] ?>" alt="<?= e($draftCard['title']) ?>" />
            <?php else: ?>
              <span class="draft-placeholder"><i class="ph-bold ph-house-line"></i></span>
            <?php endif; ?>
            <span class="draft-card-text">
              <strong><?= e($draftCard['title']) ?></strong>
              <small>Draft <?= e($draftCard['property_type']) ?> dimulai <?= e($draftCard['started']) ?></small>
            </span>
            <i class="ph-bold ph-caret-right draft-card-arrow"></i>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="draft-card empty">
          <span class="draft-placeholder"><i class="ph-bold ph-house-line"></i></span>
          <span class="draft-card-text">
            <strong>Belum ada draft listing</strong>
            <small>Mulai listing baru untuk menyimpan progres onboarding.</small>
          </span>
        </div>
      <?php endif; ?>
    </section>

    <section class="save-exit-section">
      <div class="section-heading-row">
        <h2>Mulai listing baru</h2>
      </div>

      <div class="option-list save-exit-options">
        <a href="save_exit.php?new=1" class="option-card save-exit-option">
          <div class="option-icon"><i class="ph-bold ph-house-line"></i></div>
          <div class="option-text">
            <h3>Buat listing baru</h3>
            <p>Mulai dari awal untuk properti lain.</p>
          </div>
          <i class="ph-bold ph-caret-right save-exit-arrow"></i>
        </a>
        <?php if (!empty($existingListings)): ?>
          <a href="../../../host/dashboard/pages/listing.php" class="option-card save-exit-option">
            <div class="option-icon"><i class="ph-bold ph-copy"></i></div>
            <div class="option-text">
              <h3>Buat dari listing yang ada</h3>
              <p>Gunakan listing aktif sebagai referensi.</p>
            </div>
            <i class="ph-bold ph-caret-right save-exit-arrow"></i>
          </a>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>

</html>
