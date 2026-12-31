<?php
require_once __DIR__ . '/../../../includes/session.php';

$o = $_SESSION['onboarding'] ?? [];

$required = [
  'tipe_properti' => 'Tipe properti',
  'tipe_privasi' => 'Tipe privasi',
  'tipe_booking' => 'Pengaturan booking',
  'lokasi' => 'Lokasi',
  'latitude' => 'Pin lokasi',
  'longitude' => 'Pin lokasi',
  'max_tamu' => 'Kapasitas',
  'kamar_tidur' => 'Kamar tidur',
  'tempat_tidur' => 'Tempat tidur',
  'kamar_mandi' => 'Kamar mandi',
  'foto' => 'Foto',
  'judul' => 'Judul',
  'deskripsi' => 'Deskripsi',
  'harga_malam' => 'Harga',
];

$missing = [];
foreach ($required as $field => $label) {
  if (!isset($o[$field]) || $o[$field] === '' || (is_array($o[$field]) && count($o[$field]) === 0)) {
    $missing[$label] = true;
  }
}

$amenityLabels = [
  'wifi' => 'Wi-Fi',
  'tv' => 'TV',
  'ac' => 'AC',
  'dapur' => 'Dapur',
  'mesin_cuci' => 'Mesin cuci',
  'parkir' => 'Parkir gratis',
  'kolam_renang' => 'Kolam renang',
  'p3k' => 'Kotak P3K',
  'pemadam' => 'Alat pemadam',
  'air_panas' => 'Air panas',
  'ruang_kerja' => 'Ruang kerja',
  'hewan' => 'Ramah hewan',
];

$discountLabels = [
  'tamu_baru' => 'Diskon tamu baru 20%',
  'mingguan' => 'Diskon mingguan 10%',
  'bulanan' => 'Diskon bulanan 15%',
];

function e($value): string
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($value): string
{
  return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

$photos = is_array($o['foto'] ?? null) ? $o['foto'] : [];
$cover = $photos[0] ?? '';
$coverUrl = $cover ? '/teman_singgah/assets/uploads/listings/' . e($cover) : '';
$policies = is_array($o['policies'] ?? null) ? $o['policies'] : [];
$rooms = is_array($o['rooms'] ?? null) ? $o['rooms'] : [];
$amenities = is_array($o['fasilitas'] ?? null) ? $o['fasilitas'] : [];
$discounts = is_array($o['diskon'] ?? null) ? $o['diskon'] : [];
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Preview Listing | Teman Singgah</title>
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
        <a href="../../../index.php"><button class="ghost-button">Simpan & keluar</button></a>
      </div>
    </nav>
  </header>

  <main class="main-content wide preview-main">
    <div class="page-header">
      <h2>Preview listing sebelum dipublish</h2>
      <p>Periksa detail yang akan dilihat tamu. Kalau ada yang belum pas, kembali ke langkah terkait dulu.</p>
    </div>

    <?php if (!empty($missing)): ?>
      <div class="preview-alert">
        <i class="ph-bold ph-warning-circle"></i>
        <div>
          <strong>Masih ada data yang belum lengkap</strong>
          <p><?= e(implode(', ', array_keys($missing))) ?> perlu dilengkapi sebelum listing bisa dipublish.</p>
        </div>
      </div>
    <?php endif; ?>

    <section class="preview-layout">
      <div class="preview-gallery">
        <?php if ($coverUrl): ?>
          <img src="<?= $coverUrl ?>" alt="<?= e($o['judul'] ?? 'Preview listing') ?>" />
        <?php else: ?>
          <div class="preview-photo-placeholder"><i class="ph-bold ph-image"></i></div>
        <?php endif; ?>
        <div class="preview-photo-strip">
          <?php foreach (array_slice($photos, 1, 4) as $photo): ?>
            <img src="/teman_singgah/assets/uploads/listings/<?= e($photo) ?>" alt="" />
          <?php endforeach; ?>
        </div>
      </div>

      <div class="preview-summary">
        <span class="preview-kicker"><?= e($o['tipe_properti'] ?? 'Properti') ?> · <?= e($o['tipe_privasi'] ?? '-') ?></span>
        <h3><?= e($o['judul'] ?? 'Judul belum diisi') ?></h3>
        <p class="preview-location"><i class="ph-bold ph-map-pin"></i><?= e($o['lokasi'] ?? 'Lokasi belum diisi') ?></p>
        <p class="preview-description"><?= nl2br(e($o['deskripsi'] ?? 'Deskripsi belum diisi')) ?></p>
        <div class="preview-price"><?= money($o['harga_malam'] ?? 0) ?> <span>/ malam</span></div>
      </div>
    </section>

    <section class="preview-grid">
      <div class="preview-section">
        <h4>Kapasitas</h4>
        <div class="preview-specs">
          <span><?= (int) ($o['max_tamu'] ?? 0) ?> tamu</span>
          <span><?= (int) ($o['kamar_tidur'] ?? 0) ?> kamar tidur</span>
          <span><?= (int) ($o['tempat_tidur'] ?? 0) ?> tempat tidur</span>
          <span><?= (int) ($o['kamar_mandi'] ?? 0) ?> kamar mandi</span>
        </div>
      </div>

      <div class="preview-section">
        <h4>Fasilitas</h4>
        <div class="preview-chips">
          <?php if ($amenities): ?>
            <?php foreach ($amenities as $key): ?>
              <span><?= e($amenityLabels[$key] ?? $key) ?></span>
            <?php endforeach; ?>
          <?php else: ?>
            <span>Belum ada fasilitas dipilih</span>
          <?php endif; ?>
        </div>
      </div>

      <div class="preview-section">
        <h4>Kamar</h4>
        <?php if ($rooms): ?>
          <div class="preview-room-list">
            <?php foreach ($rooms as $room): ?>
              <div class="preview-room-row">
                <strong><?= e($room['nama'] ?? 'Kamar') ?></strong>
                <span><?= (int) ($room['max_tamu'] ?? 1) ?> tamu · <?= money($room['harga_malam'] ?? 0) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="preview-muted">Belum ada tipe kamar khusus.</p>
        <?php endif; ?>
      </div>

      <div class="preview-section">
        <h4>Aturan & diskon</h4>
        <div class="preview-policy-list">
          <span>Check-in <?= e($policies['jam_checkin'] ?? '14:00') ?></span>
          <span>Check-out <?= e($policies['jam_checkout'] ?? '12:00') ?></span>
          <span><?= e($policies['kebijakan_pembatalan'] ?? 'Kebijakan pembatalan default') ?></span>
          <?php foreach ($discounts as $discount): ?>
            <span><?= e($discountLabels[$discount] ?? $discount) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <label class="preview-confirm">
      <input type="checkbox" id="publishConfirm" />
      <span>Saya sudah memeriksa detail listing, foto, harga, lokasi, dan memastikan properti memenuhi standar keamanan dasar.</span>
    </label>

    <p class="location-status" id="publishStatus" aria-live="polite"></p>
  </main>

  <footer class="onboarding-footer">
    <div class="progress-bar">
      <div class="progress-segment completed"></div>
      <div class="progress-segment completed"></div>
      <div class="progress-segment completed"></div>
    </div>
    <div class="footer-actions">
      <a href="safety.php" class="back-button">Kembali</a>
      <button class="next-button" id="btnPublish" <?= !empty($missing) ? 'disabled' : '' ?>>Publish listing</button>
    </div>
  </footer>

  <script>
    const btnPublish = document.getElementById('btnPublish');
    const publishStatus = document.getElementById('publishStatus');
    const publishConfirm = document.getElementById('publishConfirm');

    btnPublish?.addEventListener('click', function () {
      if (!publishConfirm.checked) {
        publishStatus.textContent = 'Centang konfirmasi akhir sebelum publish.';
        publishStatus.className = 'location-status error';
        return;
      }

      this.disabled = true;
      this.textContent = 'Mempublish...';
      publishStatus.textContent = 'Menyimpan listing ke dashboard host...';
      publishStatus.className = 'location-status muted';

      fetch('save_listing.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({})
      })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'ok') {
            window.location.href = '/teman_singgah/host/dashboard/pages/listing.php';
            return;
          }

          this.disabled = false;
          this.textContent = 'Publish listing';
          publishStatus.textContent = data.message || 'Listing belum bisa dipublish.';
          publishStatus.className = 'location-status error';
        })
        .catch(() => {
          this.disabled = false;
          this.textContent = 'Publish listing';
          publishStatus.textContent = 'Gagal publish listing. Coba lagi beberapa saat.';
          publishStatus.className = 'location-status error';
        });
    });
  </script>
</body>

</html>
