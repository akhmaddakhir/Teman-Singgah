<?php
require_once __DIR__ . '/../../includes/session.php';
include "../../koneksi.php";

if (!isset($_SESSION['user_id'])) {
  header("Location: /teman_singgah/index.php?auth=login");
  exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "s", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
  session_destroy();
  header("Location: /teman_singgah/index.php?auth=login");
  exit;
}

function e($value): string
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function has_profile_value($value): bool
{
  return trim((string) $value) !== '';
}

$inisial = strtoupper(mb_substr($user['nama'], 0, 1));
$abs_path = $_SERVER['DOCUMENT_ROOT'] . '/teman_singgah/assets/uploads/photos/' . ($user['photo'] ?? '');
$photo_url = '';
if (!empty($user['photo']) && file_exists($abs_path)) {
  $photo_url = '/teman_singgah/assets/uploads/photos/' . e($user['photo']);
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

$fields = [
  'nama' => [
    'label' => 'Nama lengkap',
    'title' => 'Siapa nama lengkapmu?',
    'desc' => 'Nama ini akan tampil di profil dan membantu orang lain mengenalmu.',
    'icon' => 'ph-user',
    'placeholder' => 'Nama kamu',
    'type' => 'text',
    'max' => 80,
    'required' => true,
  ],
  'pekerjaan' => [
    'label' => 'Pekerjaan saya',
    'title' => 'Apa pekerjaanmu?',
    'desc' => 'Bagikan pekerjaan, bidang, atau aktivitas utama yang ingin kamu tampilkan.',
    'icon' => 'ph-briefcase',
    'placeholder' => 'Contoh: Software Engineer',
    'type' => 'text',
    'max' => 80,
  ],
  'destinasi_impian' => [
    'label' => 'Destinasi impian saya',
    'title' => 'Ke mana kamu ingin pergi?',
    'desc' => 'Tuliskan destinasi yang ingin kamu kunjungi suatu hari nanti.',
    'icon' => 'ph-globe-hemisphere-east',
    'placeholder' => 'Contoh: Bali, Raja Ampat',
    'type' => 'text',
    'max' => 90,
  ],
  'hobi' => [
    'label' => 'Saya melakukan banyak waktu untuk',
    'title' => 'Kamu banyak menghabiskan waktu untuk apa?',
    'desc' => 'Tulis aktivitas atau kebiasaan yang paling sering kamu lakukan.',
    'icon' => 'ph-clock',
    'placeholder' => 'Contoh: Membaca, memasak, atau jalan sore',
    'type' => 'text',
    'max' => 100,
  ],
  'hewan_peliharaan' => [
    'label' => 'Hewan peliharaan',
    'title' => 'Punya hewan peliharaan?',
    'desc' => 'Bagikan teman berbulu, bersisik, atau peliharaan lain yang kamu punya.',
    'icon' => 'ph-paw-print',
    'placeholder' => 'Contoh: Kucing bernama Milo',
    'type' => 'text',
    'max' => 80,
  ],
  'dekade_lahir' => [
    'label' => 'Dekade kelahiran saya',
    'title' => 'Kamu lahir di dekade apa?',
    'desc' => 'Cukup tuliskan dekadenya, tidak perlu tanggal lahir lengkap.',
    'icon' => 'ph-balloon',
    'placeholder' => 'Contoh: 2000-an',
    'type' => 'text',
    'max' => 30,
  ],
  'sekolah' => [
    'label' => 'Tempat saya bersekolah',
    'title' => 'Di mana kamu bersekolah?',
    'desc' => 'Bagikan sekolah, kampus, atau tempat kamu belajar.',
    'icon' => 'ph-graduation-cap',
    'placeholder' => 'Contoh: Universitas Indonesia',
    'type' => 'text',
    'max' => 90,
  ],
  'bahasa' => [
    'label' => 'Bahasa yang saya gunakan',
    'title' => 'Bahasa apa yang kamu gunakan?',
    'desc' => 'Tambahkan bahasa yang bisa kamu gunakan untuk berkomunikasi.',
    'icon' => 'ph-translate',
    'placeholder' => 'Contoh: Indonesia, English',
    'type' => 'text',
    'max' => 90,
  ],
  'lagu_favorit' => [
    'label' => 'Lagu favorit saya',
    'title' => 'Apa lagu favoritmu?',
    'desc' => 'Bagikan lagu yang paling sering kamu putar.',
    'icon' => 'ph-music-note',
    'placeholder' => 'Contoh: Sepasang Mata Bola',
    'type' => 'text',
    'max' => 100,
  ],
  'lokasi' => [
    'label' => 'Tempat tinggal saya',
    'title' => 'Di mana kamu tinggal?',
    'desc' => 'Tuliskan kota atau daerah tempat tinggalmu.',
    'icon' => 'ph-house',
    'placeholder' => 'Contoh: Jakarta, Indonesia',
    'type' => 'text',
    'max' => 90,
  ],
  'no_hp' => [
    'label' => 'Nomor telepon',
    'title' => 'Berapa nomor teleponmu?',
    'desc' => 'Nomor ini membantu verifikasi dan komunikasi akun.',
    'icon' => 'ph-phone',
    'placeholder' => 'Contoh: 081234567890',
    'type' => 'tel',
    'max' => 24,
  ],
  'tentang' => [
    'label' => 'Tulis sesuatu yang seru dan menarik',
    'title' => 'Apa fakta menarik tentangmu?',
    'desc' => 'Bagikan sesuatu yang unik atau tidak terduga tentangmu.',
    'icon' => 'ph-pencil-line',
    'placeholder' => 'Fakta menarik saya...',
    'type' => 'textarea',
    'max' => 160,
  ],
];

$interestOptions = [
  ['Food scenes', 'ph-bowl-food'],
  ['Outdoors', 'ph-mountains'],
  ['Live music', 'ph-music-notes'],
  ['Shopping', 'ph-shopping-bag'],
  ['Reading', 'ph-book-open'],
  ['Photography', 'ph-camera'],
  ['Swimming', 'ph-swimming-pool'],
  ['Coffee', 'ph-coffee'],
  ['History', 'ph-globe-stand'],
  ['Movies', 'ph-film-slate'],
  ['Museums', 'ph-bank'],
  ['Cooking', 'ph-fork-knife'],
  ['Animals', 'ph-paw-print'],
  ['Walking', 'ph-person-simple-walk'],
  ['Architecture', 'ph-buildings'],
  ['Live sports', 'ph-soccer-ball'],
];

$selectedInterests = array_values(array_filter(array_map('trim', explode(',', (string) ($user['minat'] ?? '')))));
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Akun | Teman Singgah</title>
  <link rel="icon" href="../../assets/logo/logo_temansinggah.svg" />
  <link rel="stylesheet" href="../../components/root.css" />
  <link rel="stylesheet" href="../../components/navbar.css" />
  <link rel="stylesheet" href="../../popups/auth.css" />
  <link rel="stylesheet" href="../styles/edit_account.css?v=profile-values-20260623" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet" />
  <script type="module" src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" />
</head>

<body>
  <?php if ($success === 'saved'): ?>
    <div class="toast show" id="toast">Profil berhasil disimpan!</div>
  <?php elseif ($error): ?>
    <div class="toast show error" id="toast">
      <?php
      $err_msg = [
        'nama_kosong' => 'Nama lengkap wajib diisi.',
        'foto_tipe' => 'Format foto tidak didukung. Gunakan JPG, PNG, atau WebP.',
        'foto_ukuran' => 'Ukuran foto maksimal 2MB.',
        'foto_gagal' => 'Gagal mengupload foto.',
        'gagal' => 'Gagal menyimpan profil, coba lagi.',
      ];
      echo $err_msg[$error] ?? 'Terjadi kesalahan.';
      ?>
    </div>
  <?php endif; ?>

  <header class="navbar">
    <nav class="navbar-container">
      <a href="../../index.php" class="logo-link"></a>
      <div class="logo-section">
        <img src="../../assets/logo/logo_temansinggah.svg" alt="Logo Teman Singgah" class="logo-icon" />
        <img src="../../assets/logo/label_temansinggah.svg" alt="Brand Name Teman Singgah" class="logo-name" />
      </div>
      <ul class="nav-menu">
        <li class="nav-item"><a href="../../index.php" class="nav-link">Cari Penginapan</a></li>
        <li class="nav-item"><a href="promo_deals.php" class="nav-link">Promo & Deals</a></li>
        <li class="nav-item"><a href="become_host.php" class="nav-link">Jadi Host</a></li>
        <li class="nav-item"><a href="about_us.php" class="nav-link">Tentang Kami</a></li>
        <div class="nav-indicator"></div>
      </ul>
      <div class="nav-right">
        <a href="../../host/dashboard/pages/reservations.php">
          <button class="ghost-button">Ganti ke host</button>
        </a>
        <div class="icon-buttons">
          <?php if ($photo_url): ?>
            <button class="icon-button profile" aria-label="Profile" style="padding:0;overflow:hidden;">
              <img src="<?= $photo_url ?>" alt="Foto Profil"
                style="width:100%;height:100%;object-fit:cover;border-radius:50%;" />
            </button>
          <?php else: ?>
            <button class="icon-button profile" aria-label="Profile"><?= e($inisial) ?></button>
          <?php endif; ?>
          <button class="icon-button hamburger" aria-label="Hamburger"><i class="ph-bold ph-list"></i></button>
        </div>
        <div id="hamburgerDropdown"></div>
        <div id="languagePopup"></div>
        <div id="authPopup"></div>
      </div>
    </nav>
  </header>

  <main class="main-content">
    <section class="account-section">
      <form method="POST" action="./update_account.php" enctype="multipart/form-data" id="accountEditForm">
        <?php foreach ($fields as $name => $field): ?>
          <input type="hidden" name="<?= e($name) ?>" id="field_<?= e($name) ?>" value="<?= e($user[$name] ?? '') ?>" />
        <?php endforeach; ?>
        <input type="hidden" name="minat" id="field_minat" value="<?= e($user['minat'] ?? '') ?>" />

        <div class="account-container">
          <div class="edit-avatar-container">
            <div class="edit-avatar">
              <div class="avatar-large edit" id="avatarPreview">
                <?php if ($photo_url): ?>
                  <img src="<?= $photo_url ?>" alt="Foto Profil" id="avatarImg" />
                <?php else: ?>
                  <span id="avatarInitial"><?= e($inisial) ?></span>
                <?php endif; ?>
              </div>
              <button type="button" class="avatar-photo-button" data-photo-trigger>
                <i class="ph-bold ph-camera"></i>
                <?= $photo_url ? 'Ganti' : 'Tambah' ?>
              </button>
              <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp" hidden />
            </div>
          </div>

          <div class="account-content edit">
            <div class="edit-section">
              <div class="edit-section-header">
                <h2 class="edit-section-title">Profil Saya</h2>
                <p class="edit-section-desc">Host dan tamu dapat melihat profilmu dan ini membantu membangun kepercayaan
                  di komunitas Teman Singgah.</p>
              </div>
              <div class="profile-fields-grid">
                <?php foreach (['pekerjaan', 'destinasi_impian', 'hobi', 'hewan_peliharaan', 'dekade_lahir', 'sekolah', 'bahasa', 'lagu_favorit', 'lokasi'] as $name): ?>
                  <?php $field = $fields[$name]; ?>
                  <button
                    type="button"
                    class="profile-field-item <?= has_profile_value($user[$name] ?? '') ? 'has-value' : 'is-empty' ?>"
                    data-open-field="<?= e($name) ?>"
                    data-label="<?= e($field['label']) ?>"
                    data-title="<?= e($field['title']) ?>"
                    data-desc="<?= e($field['desc']) ?>"
                    data-placeholder="<?= e($field['placeholder']) ?>"
                    data-type="<?= e($field['type']) ?>"
                    data-max="<?= e($field['max']) ?>"
                    data-required="<?= !empty($field['required']) ? 'true' : 'false' ?>">
                    <div class="profile-field-icon"><i class="ph-bold <?= e($field['icon']) ?>"></i></div>
                    <div class="profile-field-content">
                      <span class="profile-field-text">
                        <span class="profile-field-label edit"><?= e($field['label']) ?><?= has_profile_value($user[$name] ?? '') ? ':' : '' ?></span>
                        <span class="profile-field-value" id="value_<?= e($name) ?>"><?= e($user[$name] ?? '') ?></span>
                      </span>
                      <i class="ph-bold ph-caret-right"></i>
                    </div>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="section-divider"></div>

            <div class="edit-section">
              <div class="edit-section-header">
                <h2 class="edit-section-title">Minat Saya</h2>
                <p class="edit-section-desc">Temukan kesamaan dengan tamu dan host lain dengan menambahkan minatmu ke profil.</p>
              </div>
              <div class="interests-chips-row" id="interestsPreview">
                <?php if (!empty($selectedInterests)): ?>
                  <?php foreach (array_slice($selectedInterests, 0, 5) as $interest): ?>
                    <span><?= e($interest) ?></span>
                  <?php endforeach; ?>
                <?php else: ?>
                  <button type="button" class="interest-chip-button" data-open-interests><span>+</span></button>
                  <button type="button" class="interest-chip-button" data-open-interests><span>+</span></button>
                  <button type="button" class="interest-chip-button" data-open-interests><span>+</span></button>
                <?php endif; ?>
              </div>
              <button type="button" class="interests-add-button" data-open-interests>Tambah minat</button>
            </div>

            <div class="section-divider"></div>

            <div class="edit-section">
              <div class="edit-section-header">
                <h2 class="edit-section-title">Tentang Saya</h2>
              </div>
              <?php $field = $fields['tentang']; ?>
              <button
                type="button"
                class="info-card edit-info-card"
                data-open-field="tentang"
                data-label="<?= e($field['label']) ?>"
                data-title="<?= e($field['title']) ?>"
                data-desc="<?= e($field['desc']) ?>"
                data-placeholder="<?= e($field['placeholder']) ?>"
                data-type="<?= e($field['type']) ?>"
                data-max="<?= e($field['max']) ?>">
                <div class="info-content">
                  <span class="info-label edit"><?= e($field['label']) ?></span>
                  <span class="info-value edit" id="value_tentang"><?= e($user['tentang'] ?? '') ?: 'Tambahkan fakta menarik tentangmu' ?></span>
                </div>
                <i class="ph-bold ph-caret-right"></i>
              </button>
            </div>
          </div>
        </div>
      </form>
    </section>
  </main>

  <footer class="edit-footer">
    <div class="footer-actions">
      <div class="empty-div"></div>
      <a href="./account.php" class="submit-button">Selesai</a>
    </div>
  </footer>

  <div class="edit-modal-overlay" id="fieldModal" aria-hidden="true">
    <div class="edit-modal" role="dialog" aria-modal="true" aria-labelledby="fieldModalTitle">
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><i class="ph-bold ph-x"></i></button>
      <div class="modal-body">
        <h2 id="fieldModalTitle"></h2>
        <p id="fieldModalDesc"></p>
        <div id="fieldInputSlot"></div>
        <div class="character-count" id="fieldCharacterCount"></div>
      </div>
      <div class="modal-footer">
        <span></span>
        <button type="button" class="modal-save-button" id="fieldModalSave">Save</button>
      </div>
    </div>
  </div>

  <div class="edit-modal-overlay" id="interestsModal" aria-hidden="true">
    <div class="edit-modal interests-modal" role="dialog" aria-modal="true" aria-labelledby="interestsModalTitle">
      <button type="button" class="modal-close" data-close-interests aria-label="Tutup"><i class="ph-bold ph-x"></i></button>
      <div class="modal-body">
        <h2 id="interestsModalTitle">What are you into?</h2>
        <p>Pick some interests you enjoy that you want to show on your profile.</p>
        <div class="interest-picker-grid">
          <?php foreach ($interestOptions as [$label, $icon]): ?>
            <button type="button" class="interest-pill <?= in_array($label, $selectedInterests, true) ? 'selected' : '' ?>" data-interest="<?= e($label) ?>">
              <i class="ph-bold <?= e($icon) ?>"></i>
              <?= e($label) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="modal-footer">
        <strong id="interestCounter"><?= count($selectedInterests) ?>/20 selected</strong>
        <button type="button" class="modal-save-button" id="interestsSave">Save</button>
      </div>
    </div>
  </div>

  <script src="../../user/scripts/account.js"></script>
  <script src="../../components/navbar.js?v=dropdown-20260622"></script>
  <script src="../../popups/auth.js"></script>
  <script src="../scripts/edit_account.js?v=profile-values-20260623"></script>
</body>

</html>
