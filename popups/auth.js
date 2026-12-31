// ── Buka / tutup modal ──────────────────────────────────────
function normalizeInternalRedirect(rawUrl) {
  if (!rawUrl) return '';
  try {
    const url = new URL(rawUrl, window.location.origin);
    if (url.origin !== window.location.origin) return '';
    if (!url.pathname.startsWith('/teman_singgah/')) return '';
    return `${url.pathname}${url.search}${url.hash}`;
  } catch (_) {
    return '';
  }
}

function setAuthRedirect(rawUrl) {
  const redirect = normalizeInternalRedirect(rawUrl);
  document.querySelectorAll('form[action="/teman_singgah/auth/proses_login.php"], form[action="/teman_singgah/auth/proses_register.php"]').forEach(form => {
    let input = form.querySelector('input[name="redirect"]');
    if (!input) {
      input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'redirect';
      form.appendChild(input);
    }
    input.value = redirect;
  });
  return redirect;
}

function clearAuthRedirect() {
  document.querySelectorAll('input[name="redirect"]').forEach(input => {
    input.value = '';
  });
}

function currentAuthRedirect() {
  const input = Array.from(document.querySelectorAll('input[name="redirect"]')).find(el => el.value);
  return normalizeInternalRedirect(input?.value || '');
}

function startGoogleLogin() {
  const redirect = currentAuthRedirect();
  const url = new URL('http://localhost/teman_singgah/auth/google_login.php');
  if (redirect) url.searchParams.set('redirect', redirect);
  window.location.href = url.toString();
}

function bukaModal(step, redirect) {
  const overlay = document.getElementById('authOverlay');
  if (!overlay) return;
  if (redirect) setAuthRedirect(redirect);
  overlay.classList.add('open');
  overlay.classList.add('active');
  tampilStep(step || 'authStepPilih');
}

function tutupModal() {
  const overlay = document.getElementById('authOverlay');
  if (!overlay) return;
  overlay.classList.remove('open');
  overlay.classList.remove('active');
  clearAuthRedirect();
}

function tampilStep(stepId) {
  document.querySelectorAll('.auth-step').forEach(s => s.classList.remove('active'));
  const target = document.getElementById(stepId);
  if (target) target.classList.add('active');
}

// ── Tampilkan pesan error / sukses di dalam step ────────────
function tampilPesan(stepId, pesan, tipe) {
  const step = document.getElementById(stepId);
  if (!step) return;

  let box = step.querySelector('.auth-pesan');
  if (!box) {
    box = document.createElement('p');
    box.className = 'auth-pesan';
    step.querySelector('.auth-footer-section')?.prepend(box);
  }

  box.textContent = pesan;
  box.style.cssText = tipe === 'error'
    ? 'color:#cc2b2b;font-size:13px;margin-bottom:8px;'
    : 'color:#27500a;background:#eaf3de;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:8px;';
}

// ── Navigasi tombol ─────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
  function isLoggedIn() {
    return localStorage.getItem('isLoggedIn') === 'true';
  }

  function isProtectedUrl(url) {
    const path = url.pathname;
    if (path.startsWith('/teman_singgah/host/dashboard/')) return true;
    if (path.startsWith('/teman_singgah/host/onboarding/')) return true;

    const protectedUserPages = [
      '/teman_singgah/user/pages/account.php',
      '/teman_singgah/user/pages/edit_account.php',
      '/teman_singgah/user/pages/settings.php',
      '/teman_singgah/user/pages/history.php',
      '/teman_singgah/user/pages/wishlist.php',
      '/teman_singgah/user/pages/booking_detail.php',
      '/teman_singgah/user/pages/payment_confirm.php',
      '/teman_singgah/user/pages/payment_success.php',
    ];
    return protectedUserPages.includes(path);
  }

  function openAuthForRedirect(redirect) {
    if (document.getElementById('authOverlay')) {
      bukaModal('authStepPilih', redirect);
      return;
    }
    const safeRedirect = encodeURIComponent(normalizeInternalRedirect(redirect));
    window.location.href = `/teman_singgah/index.php?auth=login&redirect=${safeRedirect}`;
  }

  document.addEventListener('click', function (e) {
    const link = e.target.closest('a[href], [data-requires-auth]');
    if (!link || isLoggedIn()) return;

    const rawHref = link.getAttribute('href') || link.dataset.href || '';
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:')) return;

    const url = new URL(rawHref, window.location.href);
    if (url.origin !== window.location.origin) return;
    if (!isProtectedUrl(url) && !link.matches('[data-requires-auth]')) return;

    e.preventDefault();
    e.stopPropagation();
    openAuthForRedirect(url.href);
  }, true);

  // Tutup modal
  document.querySelectorAll('[data-action="close-auth"]').forEach(btn => {
    btn.addEventListener('click', tutupModal);
  });

  // Klik backdrop
  document.getElementById('authOverlay')?.addEventListener('click', function (e) {
    if (e.target === this) tutupModal();
  });

  // Navigasi antar step
  document.getElementById('btnKeLogin')?.addEventListener('click', () => tampilStep('authStepLogin'));
  document.getElementById('btnKeDaftar')?.addEventListener('click', () => tampilStep('authStepDaftar1'));
  document.getElementById('btnSwitchKeDaftar')?.addEventListener('click', () => tampilStep('authStepDaftar1'));
  document.getElementById('btnSwitchKeLogin')?.addEventListener('click', () => tampilStep('authStepLogin'));
  document.getElementById('btnLupaPassword')?.addEventListener('click', () => tampilStep('authStepLupaPassword'));
  document.getElementById('btnSwitchKeLoginDariLupa')?.addEventListener('click', () => tampilStep('authStepLogin'));
  document.getElementById('btnKeLoginDariSukses')?.addEventListener('click', () => tampilStep('authStepLogin'));

  document.querySelectorAll('[data-google-login]').forEach(btn => {
    btn.addEventListener('click', startGoogleLogin);
  });

  document.querySelectorAll('[data-action="ke-pilih"]').forEach(btn => {
    btn.addEventListener('click', () => tampilStep('authStepPilih'));
  });
  document.querySelectorAll('[data-action="ke-login"]').forEach(btn => {
    btn.addEventListener('click', () => tampilStep('authStepLogin'));
  });
  document.querySelectorAll('[data-action="ke-lupa"]').forEach(btn => {
    btn.addEventListener('click', () => tampilStep('authStepLupaPassword'));
  });

  // Toggle show/hide password
  document.querySelectorAll('.auth-toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.auth-password-group').querySelector('input');
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.querySelector('i').className = isHidden ? 'ph-bold ph-eye-slash' : 'ph-bold ph-eye';
    });
  });

  // ── Reset password flow (pure frontend) ──────────────────

  // Step 1: email → langsung ke password baru
  document.getElementById('btnLanjutKeToken')?.addEventListener('click', () => {
    const email = document.getElementById('lupaEmail')?.value.trim();
    if (!email) {
      tampilPesan('authStepLupaPassword', 'Masukkan email kamu terlebih dahulu.', 'error');
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      tampilPesan('authStepLupaPassword', 'Format email tidak valid.', 'error');
      return;
    }
    tampilStep('authStepPasswordBaru');
  });

  // Step 2: simpan password baru
  document.getElementById('btnSimpanPasswordBaru')?.addEventListener('click', () => {
    const pass = document.getElementById('passwordBaru')?.value;
    const konfirmasi = document.getElementById('passwordKonfirmasi')?.value;
    if (!pass || pass.length < 8) {
      tampilPesan('authStepPasswordBaru', 'Password minimal 8 karakter.', 'error');
      return;
    }
    if (pass !== konfirmasi) {
      tampilPesan('authStepPasswordBaru', 'Password dan konfirmasi tidak cocok.', 'error');
      return;
    }
    tampilStep('authStepResetSukses');
  });

  // ── Baca query param → buka modal + tampilkan pesan ───────
  const params = new URLSearchParams(window.location.search);
  const authStep = params.get('auth');
  const error = params.get('error');
  const success = params.get('success');
  const redirect = params.get('redirect');
  const googleError = params.get('google_error');
  const googleDetail = params.get('google_detail');
  if (redirect) setAuthRedirect(redirect);

  const pesanError = {
    field_kosong:    'Semua field harus diisi.',
    email_invalid:   'Format email tidak valid.',
    hp_invalid:      'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
    password_pendek: 'Password minimal 8 karakter.',
    email_exists:    'Email sudah digunakan, coba email lain.',
    email_notfound:  'Email tidak ditemukan.',
    password_salah:  'Password salah.',
    nonaktif:        'Akun kamu telah dinonaktifkan.',
    google_failed:   'Login Google gagal. Coba lagi atau gunakan login manual.',
    google_code_missing: 'Google code tidak ada. Mulai ulang login Google.',
    google_state_invalid: 'Sesi Google tidak valid atau sudah habis. Mulai ulang login Google.',
    google_token_error: 'Gagal mengambil token Google. Mulai ulang login Google.',
    google_token_exception: 'Koneksi/token Google bermasalah.',
    google_userinfo_exception: 'Gagal mengambil profil Google.',
    google_id_empty: 'Google ID kosong. Coba akun Google lain.',
    google_email_empty: 'Email Google kosong. Pastikan akun Google memiliki email.',
    google_db_prepare_failed: 'Query database gagal disiapkan.',
    google_db_query_failed: 'Query database gagal dijalankan.',
    google_db_insert_failed: 'Akun Google gagal dibuat di database.',
    redirect_target_not_found: 'Redirect setelah login Google tidak ditemukan. Kamu diarahkan ke halaman utama.',
    gagal:           'Terjadi kesalahan, coba lagi.',
  };

  if (googleError) {
    alert(pesanError[googleError] || googleError);
  }

  if (authStep === 'daftar') {
    bukaModal('authStepDaftar1', redirect);
    if (error) tampilPesan('authStepDaftar1', pesanError[error] || error, 'error');

  } else if (authStep === 'login') {
    bukaModal('authStepLogin', redirect);
    if (error) {
      const detail = googleDetail ? ` Detail: ${googleDetail}` : '';
      tampilPesan('authStepLogin', `${pesanError[error] || error}${detail}`, 'error');
    }
    if (success === 'registered') tampilPesan('authStepLogin', 'Akun berhasil dibuat! Silakan masuk.', 'success');
  }

  // Hapus query param dari URL tanpa reload
  if (authStep || googleError) {
    const url = new URL(window.location);
    url.searchParams.delete('auth');
    url.searchParams.delete('error');
    url.searchParams.delete('success');
    url.searchParams.delete('redirect');
    url.searchParams.delete('google_error');
    url.searchParams.delete('google_detail');
    window.history.replaceState({}, '', url);
  }
});
