<?php
require_once __DIR__ . '/../../../includes/session.php';
$savedLat = isset($_SESSION['onboarding']['latitude']) ? (float) $_SESSION['onboarding']['latitude'] : -7.9797;
$savedLng = isset($_SESSION['onboarding']['longitude']) ? (float) $_SESSION['onboarding']['longitude'] : 112.6304;
$savedAlamat = $_SESSION['onboarding']['lokasi'] ?? '';
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Lokasi Properti | Teman Singgah</title>
  <link rel="icon" href="../../../assets/logo/logo_temansinggah.svg" />

  <link rel="stylesheet" href="../../../components/root.css" />
  <link rel="stylesheet" href="../../../components/navbar.css" />
  <link rel="stylesheet" href="../onboarding.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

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
        <a href="../../../index.php"><button class="ghost-button">Simpan & keluar</button></a>
      </div>
    </nav>
  </header>

  <main class="main-content wide">
    <div class="page-header">
      <h2>Di mana lokasi properti Anda?</h2>
      <p>Alamat lengkap Anda hanya akan dibagikan setelah tamu melakukan pemesanan.</p>
    </div>

    <div class="location-panel">
      <div class="location-search">
        <i class="ph-fill ph-map-pin"></i>
        <input type="text" id="alamatInput" placeholder="Masukkan alamat lengkap"
          value="<?= htmlspecialchars($savedAlamat) ?>" />
        <button type="button" class="location-search-button" id="btnCariAlamat">
          <i class="ph-bold ph-magnifying-glass"></i>
          Cari
        </button>
      </div>

      <div class="location-preview" id="locationPreview">
        <div class="location-preview-icon"><i class="ph-bold ph-crosshair"></i></div>
        <div class="location-preview-text">
          <strong id="previewTitle"><?= $savedAlamat ? 'Lokasi tersimpan' : 'Belum ada lokasi yang dikonfirmasi' ?></strong>
          <span id="previewAddress"><?= $savedAlamat ? htmlspecialchars($savedAlamat) : 'Cari alamat, klik peta, atau geser pin untuk menentukan lokasi properti.' ?></span>
          <small id="previewCoords">
            <?= $savedAlamat ? number_format($savedLat, 6, '.', '') . ', ' . number_format($savedLng, 6, '.', '') : 'Koordinat akan tampil setelah pin dipilih.' ?>
          </small>
        </div>
        <button type="button" class="location-detect-button" id="btnLokasiSaya">
          <i class="ph-bold ph-navigation-arrow"></i>
          Lokasi saya
        </button>
      </div>

      <p class="location-status" id="locationStatus" aria-live="polite"></p>
    </div>

    <div class="map-container">
      <div id="propertyMap" class="map-body">
        <div class="custom-zoom-control">
          <button class="custom-zoom-button" id="zoomIn"><i class="ph-bold ph-plus"></i></button>
          <button class="custom-zoom-button" id="zoomOut"><i class="ph-bold ph-minus"></i></button>
        </div>
      </div>
    </div>
  </main>

  <footer class="onboarding-footer">
    <div class="progress-bar">
      <div class="progress-segment completed"></div>
      <div class="progress-segment"></div>
      <div class="progress-segment"></div>
    </div>
    <div class="footer-actions">
      <a href="privacy_type.php" class="back-button">Kembali</a>
      <button class="next-button" id="btnSelanjutnya">Selanjutnya</button>
    </div>
  </footer>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>
    const savedLat = <?= json_encode($savedLat) ?>;
    const savedLng = <?= json_encode($savedLng) ?>;
    const savedAlamat = <?= json_encode($savedAlamat) ?>;

    const map = L.map('propertyMap', {
      center: [savedLat, savedLng],
      zoom: 15,
      scrollWheelZoom: false,
      zoomControl: false,
    });

    L.tileLayer('https://api.maptiler.com/maps/streets-v4/{z}/{x}/{y}@2x.png?key=MvkNahrPjhNe3wmm5F3P', {
      attribution: '© MapTiler © OpenStreetMap contributors',
      tileSize: 512,
      zoomOffset: -1,
      maxZoom: 20,
    }).addTo(map);

    const icon = L.divIcon({
      html: `<i class="ph-fill ph-map-pin" style="font-size:40px;color:#8b2500;display:block;cursor:pointer;"></i>`,
      iconSize: [40, 40],
      iconAnchor: [20, 40],
      className: '',
    });

    const marker = L.marker([savedLat, savedLng], { icon, draggable: true }).addTo(map);

    const alamatInput = document.getElementById('alamatInput');
    const statusEl = document.getElementById('locationStatus');
    const previewTitle = document.getElementById('previewTitle');
    const previewAddress = document.getElementById('previewAddress');
    const previewCoords = document.getElementById('previewCoords');
    const nextButton = document.getElementById('btnSelanjutnya');
    if (savedAlamat) alamatInput.value = savedAlamat;

    let currentLat = savedLat;
    let currentLng = savedLng;
    let hasConfirmedPin = Boolean(savedAlamat);
    let isResolving = false;

    function setStatus(message, type = '') {
      statusEl.textContent = message || '';
      statusEl.className = `location-status ${type}`.trim();
    }

    function setLoading(on) {
      isResolving = on;
      nextButton.disabled = on;
      nextButton.classList.toggle('disabled', on);
    }

    function isCoordinateInIndonesia(lat, lng) {
      return lat >= -11.5 && lat <= 6.5 && lng >= 94 && lng <= 142.5;
    }

    function updatePreview(address, lat, lng, title = 'Lokasi siap disimpan') {
      previewTitle.textContent = title;
      previewAddress.textContent = address || 'Geser pin atau isi alamat agar lokasi lebih jelas.';
      previewCoords.textContent = `${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}`;
    }

    function applyLocation(lat, lng, address, zoom = 16) {
      currentLat = Number(lat);
      currentLng = Number(lng);
      marker.setLatLng([currentLat, currentLng]);
      map.setView([currentLat, currentLng], zoom);
      if (address) alamatInput.value = address;
      hasConfirmedPin = true;
      updatePreview(alamatInput.value.trim(), currentLat, currentLng);
    }

    // Reverse geocode helper
    async function reverseGeocode(lat, lng) {
      if (!isCoordinateInIndonesia(lat, lng)) {
        hasConfirmedPin = false;
        setStatus('Pin berada di luar wilayah Indonesia. Pilih lokasi properti di Indonesia.', 'error');
        updatePreview('', lat, lng, 'Lokasi belum valid');
        return;
      }

      setLoading(true);
      setStatus('Mencari alamat dari titik pin...', 'muted');
      try {
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&lat=${lat}&lon=${lng}`);
        const data = await res.json();
        if (data && data.display_name) {
          alamatInput.value = data.display_name;
          hasConfirmedPin = true;
          updatePreview(data.display_name, lat, lng);
          setStatus('Alamat ditemukan. Pastikan pin sudah tepat di properti Anda.', 'success');
        } else {
          hasConfirmedPin = true;
          updatePreview(alamatInput.value.trim(), lat, lng);
          setStatus('Pin sudah dipilih, tapi alamat otomatis tidak ditemukan. Lengkapi alamat secara manual.', 'warning');
        }
      } catch (err) {
        hasConfirmedPin = true;
        updatePreview(alamatInput.value.trim(), lat, lng);
        setStatus('Tidak bisa mengambil alamat otomatis. Lengkapi alamat secara manual.', 'warning');
      } finally {
        setLoading(false);
      }
    }

    async function searchAddress() {
      const alamat = alamatInput.value.trim();
      if (alamat.length < 8) {
        setStatus('Masukkan alamat yang lebih lengkap, minimal nama jalan/area dan kota.', 'error');
        return;
      }

      setLoading(true);
      setStatus('Mencari titik lokasi dari alamat...', 'muted');
      try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(alamat)}`);
        const results = await res.json();
        if (!results.length) {
          hasConfirmedPin = false;
          setStatus('Alamat tidak ditemukan. Coba tulis lebih spesifik atau klik langsung di peta.', 'error');
          return;
        }

        const lat = parseFloat(results[0].lat);
        const lng = parseFloat(results[0].lon);
        if (!isCoordinateInIndonesia(lat, lng)) {
          hasConfirmedPin = false;
          setStatus('Hasil pencarian berada di luar Indonesia. Periksa lagi alamatnya.', 'error');
          return;
        }

        applyLocation(lat, lng, results[0].display_name || alamat);
        setStatus('Lokasi ditemukan. Geser pin jika titiknya belum tepat.', 'success');
      } catch (err) {
        setStatus('Gagal mencari alamat. Periksa koneksi internet atau klik langsung di peta.', 'error');
      } finally {
        setLoading(false);
      }
    }

    // Klik peta → pindah marker + isi alamat (sama persis dengan versi HTML)
    let clickTimer = null;
    map.on('click', (e) => {
      if (clickTimer) return;
      clickTimer = setTimeout(() => {
        clickTimer = null;
        currentLat = e.latlng.lat;
        currentLng = e.latlng.lng;
        marker.setLatLng(e.latlng);
        updatePreview(alamatInput.value.trim(), currentLat, currentLng, 'Pin dipilih dari peta');
        reverseGeocode(currentLat, currentLng);
      }, 250);
    });

    map.on('dblclick', () => {
      if (clickTimer) { clearTimeout(clickTimer); clickTimer = null; }
      map.zoomIn();
    });

    // Zoom buttons
    L.DomEvent.on(document.getElementById('zoomIn'), 'click', (e) => {
      L.DomEvent.stopPropagation(e); map.zoomIn();
    });
    L.DomEvent.on(document.getElementById('zoomOut'), 'click', (e) => {
      L.DomEvent.stopPropagation(e); map.zoomOut();
    });

    // Interaksi alamat dan pin
    marker.on('dragend', function () {
      const pos = marker.getLatLng();
      currentLat = pos.lat;
      currentLng = pos.lng;
      updatePreview(alamatInput.value.trim(), currentLat, currentLng, 'Pin digeser');
      reverseGeocode(currentLat, currentLng);
    });

    document.getElementById('btnCariAlamat').addEventListener('click', searchAddress);

    alamatInput.addEventListener('input', function () {
      hasConfirmedPin = false;
      updatePreview(this.value.trim(), currentLat, currentLng, 'Alamat belum dikonfirmasi');
      setStatus('Klik Cari atau pilih ulang pin agar alamat dan koordinat cocok.', 'muted');
    });

    alamatInput.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      searchAddress();
    });

    document.getElementById('btnLokasiSaya').addEventListener('click', function () {
      if (!navigator.geolocation) {
        setStatus('Browser tidak mendukung deteksi lokasi. Cari alamat atau klik peta secara manual.', 'warning');
        return;
      }

      setLoading(true);
      setStatus('Meminta izin lokasi dari browser...', 'muted');
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          applyLocation(pos.coords.latitude, pos.coords.longitude, alamatInput.value.trim(), 16);
          reverseGeocode(pos.coords.latitude, pos.coords.longitude);
        },
        () => {
          setLoading(false);
          setStatus('Izin lokasi ditolak atau tidak tersedia. Cari alamat atau klik peta secara manual.', 'warning');
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });

    // Simpan & lanjut
    document.getElementById('btnSelanjutnya').addEventListener('click', function () {
      const lokasi = alamatInput.value.trim();
      if (isResolving) return;

      if (lokasi.length < 8) {
        setStatus('Alamat masih terlalu singkat. Isi minimal nama jalan/area dan kota.', 'error');
        alamatInput.focus();
        return;
      }

      if (!hasConfirmedPin || !Number.isFinite(currentLat) || !Number.isFinite(currentLng)) {
        setStatus('Tentukan pin lokasi dulu lewat pencarian alamat, tombol lokasi saya, atau klik peta.', 'error');
        return;
      }

      if (!isCoordinateInIndonesia(currentLat, currentLng)) {
        setStatus('Koordinat berada di luar Indonesia. Periksa lagi titik pin properti.', 'error');
        return;
      }

      setLoading(true);
      setStatus('Menyimpan lokasi...', 'muted');
      fetch('save_location.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lokasi, latitude: currentLat, longitude: currentLng })
      })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'ok') {
            window.location.href = 'floor_plan.php';
            return;
          }

          setLoading(false);
          setStatus(data.message || 'Lokasi belum bisa disimpan. Periksa lagi alamat dan pin.', 'error');
        })
        .catch(() => {
          setLoading(false);
          setStatus('Gagal menyimpan lokasi. Coba lagi beberapa saat.', 'error');
        });
    });
  </script>
</body>

</html>
