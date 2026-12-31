<?php
// Variabel $userName, $userInitial, $userPhoto sudah diset oleh guard_host.php
?>
<div class="nav-right">
    <a href="/teman_singgah/index.php">
        <button class="ghost-button">Ganti ke Pengunjung</button>
    </a>
    <div class="icon-buttons" style="position:relative;">
        <button class="icon-button profile host-profile-trigger"
                aria-label="Profil Host"
                <?= $userPhoto ? 'style="padding:0;overflow:hidden;"' : '' ?>>
            <?php if ($userPhoto): ?>
                <img src="<?= htmlspecialchars($userPhoto) ?>" alt="Foto Profil"
                     style="width:100%;height:100%;object-fit:cover;border-radius:50%;" />
            <?php else: ?>
                <?= htmlspecialchars($userInitial) ?>
            <?php endif; ?>
        </button>

        <div class="host-profile-dropdown" id="hostProfileDropdown">
            <a href="/teman_singgah/host/account_host.php" class="dropdown-option">
                <i class="ph-bold ph-user"></i>Profil
            </a>
            <a href="/teman_singgah/user/pages/messages.html" class="dropdown-option">
                <i class="ph-bold ph-chat-circle-text"></i>Pesan
            </a>
            <a href="/teman_singgah/host/onboarding/pages/save_exit.php?new=1" class="dropdown-option">
                <i class="ph-bold ph-plus-circle"></i>Tambahkan Listing Baru
            </a>
            <div class="dropdown-divider"></div>
            <a href="/teman_singgah/user/pages/notifications.php" class="dropdown-option">
                <i class="ph-bold ph-bell"></i>Notifikasi
            </a>
            <a href="/teman_singgah/host/setting_host.php" class="dropdown-option">
                <i class="ph-bold ph-gear"></i>Pengaturan Akun
            </a>
            <a href="#" class="dropdown-option" data-action="language">
                <i class="ph-bold ph-globe"></i>Bahasa dan Mata Uang
            </a>
            <a href="" class="dropdown-option">
                <i class="ph-bold ph-question"></i>Pusat Bantuan
            </a>
            <div class="dropdown-divider"></div>
            <a href="/teman_singgah/auth/proses_logout.php" class="dropdown-option dropdown-option-danger">
                <i class="ph-bold ph-sign-out"></i>Keluar
            </a>
        </div>
    </div>
    <div id="languagePopup"></div>
</div>
