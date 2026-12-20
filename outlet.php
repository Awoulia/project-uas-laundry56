<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();

$kotaList = ['Bandung', 'Bekasi', 'Jakarta', 'Tangerang'];
$kota = $_GET['kota'] ?? 'Semua';
if ($kota !== 'Semua' && !in_array($kota, $kotaList, true)) {
    $kota = 'Semua';
}

$stmt = $conn->query(
    "SELECT id, nama_outlet, kota, alamat, no_telp, jam_operasional, latitude, longitude
     FROM tb_outlet
     WHERE is_active = TRUE
     ORDER BY kota ASC, nama_outlet ASC"
);

$outlets = [];
while ($row = $stmt->fetch()) {
    $row['id'] = (int) $row['id'];
    $row['latitude'] = (float) $row['latitude'];
    $row['longitude'] = (float) $row['longitude'];
    $outlets[] = $row;
}

$outletsJson = json_encode(
    $outlets,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Outlet</title>

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Outlet" />
    <meta
      name="description"
      content="Temukan outlet Laundry 56 di Bandung, Bekasi, Jakarta, dan Tangerang. Gunakan lokasi Anda untuk melihat outlet terdekat."
    />
    <!--end::Primary Meta Tags-->

    <link rel="preload" href="adminlte.css" as="style" />

    <!--begin::Fonts-->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    />
    <!--end::Fonts-->

    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(OverlayScrollbars)-->

    <!--begin::Third Party Plugin(Bootstrap Icons)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(Bootstrap Icons)-->

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="adminlte.css" />

    <!--begin::App Theme (Laundry 56)-->
    <link rel="stylesheet" href="assets/css/app.css" />
    <!--end::App Theme-->
    <!--end::Required Plugin(AdminLTE)-->
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary app-page">
    <!--begin::App Wrapper-->
    <div class="app-wrapper">
      <!--begin::Header-->
      <?php include('header.php'); ?>
      <!--end::Header-->
      <!--begin::Sidebar-->
      <?php include('sidebar.php'); ?>
      <!--end::Sidebar-->
      <!--begin::App Main-->
      <main class="app-main">
        <!--begin::App Content Header-->
        <div class="app-content-header">
          <div class="container-fluid">
            <div class="row">
              <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Outlet</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Outlet</li>
                  </ol>
                </nav>
              </div>
            </div>
          </div>
        </div>
        <!--end::App Content Header-->
        <!--begin::App Content-->
        <div class="app-content">
          <div class="container-fluid">
            <?= $flash ?>

            <!--begin::Outlet Terdekat-->
            <div class="card mb-4">
              <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="fs-5 mb-0"><i class="bi bi-crosshair me-1"></i>Outlet Terdekat</h2>
                <button type="button" class="btn btn-primary btn-sm" id="btn-lokasi">
                  <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Gunakan lokasi saya
                </button>
              </div>
              <div class="card-body">
                <p class="text-muted small mb-3" id="lokasi-status" aria-live="polite">
                  Aktifkan lokasi untuk melihat outlet Laundry 56 yang paling dekat dari posisi Anda.
                </p>
                <div id="nearest-list" class="outlet-nearest-list">
                  <div class="outlet-empty-state">
                    <i class="bi bi-geo me-1" aria-hidden="true"></i>
                    Lokasi belum diaktifkan. Klik "Gunakan lokasi saya" untuk mulai.
                  </div>
                </div>
              </div>
            </div>
            <!--end::Outlet Terdekat-->

            <!--begin::Daftar Outlet-->
            <div class="card mb-4">
              <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div>
                    <h2 class="fs-5 mb-0">Daftar outlet Laundry 56</h2>
                    <p class="text-muted small mb-0 mt-1" id="outlet-count">
                      Menampilkan <?= count($outlets) ?> outlet
                    </p>
                  </div>
                  <div class="d-flex flex-wrap gap-2" role="group" aria-label="Pilih kota">
                    <?php
                      $filterKota = array_merge(['Semua'], $kotaList);
                      foreach ($filterKota as $k):
                        $active = ($k === $kota);
                    ?>
                      <a
                        href="outlet.php?kota=<?= urlencode($k) ?>"
                        class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-outline-primary' ?>"
                        data-filter-kota="<?= e($k) ?>"
                        <?= $active ? 'aria-current="true"' : '' ?>
                      >
                        <?= e($k) ?>
                      </a>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <div class="row g-3" id="outlet-grid">
                  <?php foreach ($outlets as $o): ?>
                    <div
                      class="col-md-6 col-xl-4 outlet-col"
                      data-kota="<?= e($o['kota']) ?>"
                      data-id="<?= (int) $o['id'] ?>"
                    >
                      <div class="card outlet-card mb-0">
                        <div class="card-body">
                          <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h3 class="fs-6 fw-bold mb-0"><?= e($o['nama_outlet']) ?></h3>
                            <span class="badge text-bg-light border"><?= e($o['kota']) ?></span>
                          </div>
                          <span class="outlet-distance d-none" data-distance-for="<?= (int) $o['id'] ?>">
                            <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                            <span class="outlet-distance-text"></span>
                          </span>
                          <ul class="outlet-meta">
                            <li>
                              <i class="bi bi-pin-map" aria-hidden="true"></i>
                              <span><?= e($o['alamat']) ?></span>
                            </li>
                            <?php if (!empty($o['jam_operasional'])): ?>
                              <li>
                                <i class="bi bi-clock" aria-hidden="true"></i>
                                <span><?= e($o['jam_operasional']) ?></span>
                              </li>
                            <?php endif; ?>
                            <?php if (!empty($o['no_telp'])): ?>
                              <li>
                                <i class="bi bi-telephone" aria-hidden="true"></i>
                                <span><?= e($o['no_telp']) ?></span>
                              </li>
                            <?php endif; ?>
                          </ul>
                          <div class="mt-3">
                            <a
                              class="btn btn-sm btn-outline-primary"
                              href="https://www.google.com/maps/dir/?api=1&destination=<?= rawurlencode($o['latitude'] . ',' . $o['longitude']) ?>"
                              target="_blank"
                              rel="noopener noreferrer"
                            >
                              <i class="bi bi-map me-1" aria-hidden="true"></i>Buka di Google Maps
                            </a>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>

                <div id="outlet-empty" class="outlet-empty-state mt-3 d-none" role="status">
                  <i class="bi bi-search me-1" aria-hidden="true"></i>
                  Tidak ada outlet untuk kota yang dipilih.
                </div>

                <p class="text-muted small mt-4 mb-0">
                  <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                  Jarak dihitung garis lurus dari lokasi Anda dan dapat berbeda dengan jarak tempuh sebenarnya.
                </p>
              </div>
            </div>
            <!--end::Daftar Outlet-->
          </div>
        </div>
        <!--end::App Content-->
      </main>
      <!--end::App Main-->
      <!--begin::Footer-->
      <?php include('footer.php'); ?>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->
    <!--begin::Script-->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <script src="js/adminlte.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        if (
          sidebarWrapper &&
          globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
          window.innerWidth > 992
        ) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
          });
        }
      });
    </script>

    <!--begin::Outlet: filter kota + outlet terdekat-->
    <script>
      (() => {
        const outlets = <?= $outletsJson ?>;
        const filterLinks = Array.from(document.querySelectorAll('[data-filter-kota]'));
        const cols = Array.from(document.querySelectorAll('.outlet-col'));
        const countEl = document.getElementById('outlet-count');
        const emptyEl = document.getElementById('outlet-empty');
        const btnLokasi = document.getElementById('btn-lokasi');
        const statusEl = document.getElementById('lokasi-status');
        const nearestList = document.getElementById('nearest-list');
        let activeKota = <?= json_encode($kota, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let userPos = null;

        function toRad(value) {
          return (value * Math.PI) / 180;
        }

        // Haversine: jarak garis lurus dalam kilometer.
        function distanceKm(lat1, lon1, lat2, lon2) {
          const R = 6371;
          const dLat = toRad(lat2 - lat1);
          const dLon = toRad(lon2 - lon1);
          const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
          return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function formatKm(km) {
          if (km < 1) return Math.round(km * 1000) + ' m';
          return km.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' km';
        }

        function escapeHtml(value) {
          return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function getWithDistance() {
          return outlets.map((o) => {
            const copy = Object.assign({}, o);
            if (userPos) {
              copy.distance = distanceKm(userPos.lat, userPos.lng, o.latitude, o.longitude);
            } else {
              copy.distance = null;
            }
            return copy;
          });
        }

        function applyFilter() {
          let visible = 0;
          cols.forEach((col) => {
            const show = activeKota === 'Semua' || col.dataset.kota === activeKota;
            col.classList.toggle('d-none', !show);
            if (show) visible++;
          });

          filterLinks.forEach((link) => {
            const isActive = link.dataset.filterKota === activeKota;
            link.classList.toggle('btn-primary', isActive);
            link.classList.toggle('btn-outline-primary', !isActive);
            if (isActive) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
          });

          if (countEl) {
            const suffix = activeKota === 'Semua' ? '' : ' di ' + activeKota;
            countEl.textContent = 'Menampilkan ' + visible + ' outlet' + suffix;
          }
          if (emptyEl) emptyEl.classList.toggle('d-none', visible !== 0);
        }

        function renderDistances() {
          const withDistance = getWithDistance();
          const byId = new Map(withDistance.map((o) => [String(o.id), o]));

          document.querySelectorAll('[data-distance-for]').forEach((badge) => {
            const item = byId.get(badge.dataset.distanceFor);
            const textEl = badge.querySelector('.outlet-distance-text');
            if (item && item.distance !== null) {
              textEl.textContent = formatKm(item.distance) + ' dari Anda';
              badge.classList.remove('d-none');
              badge.classList.add('d-inline-flex');
            } else {
              badge.classList.add('d-none');
              badge.classList.remove('d-inline-flex');
            }
          });

          if (!userPos) return;

          const nearest = withDistance
            .slice()
            .sort((a, b) => a.distance - b.distance)
            .slice(0, 3);

          nearestList.innerHTML = nearest
            .map((o, index) => {
              const mapsUrl =
                'https://www.google.com/maps/dir/?api=1&destination=' +
                encodeURIComponent(o.latitude + ',' + o.longitude);
              return (
                '<div class="outlet-nearest-item">' +
                  '<div class="d-flex align-items-start gap-3">' +
                    '<span class="outlet-rank" aria-hidden="true">' + (index + 1) + '</span>' +
                    '<div>' +
                      '<div class="fw-semibold">' + escapeHtml(o.nama_outlet) + '</div>' +
                      '<div class="text-muted small">' + escapeHtml(o.kota) + ' &middot; ' + escapeHtml(o.alamat) + '</div>' +
                      '<div class="mt-1"><span class="outlet-distance d-inline-flex"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>' + escapeHtml(formatKm(o.distance)) + '</span></span></div>' +
                    '</div>' +
                  '</div>' +
                  '<a class="btn btn-sm btn-outline-primary flex-shrink-0" href="' + mapsUrl + '" target="_blank" rel="noopener noreferrer" aria-label="Buka rute ke ' + escapeHtml(o.nama_outlet) + ' di Google Maps">' +
                    '<i class="bi bi-map" aria-hidden="true"></i>' +
                  '</a>' +
                '</div>'
              );
            })
            .join('');
        }

        filterLinks.forEach((link) => {
          link.addEventListener('click', (event) => {
            event.preventDefault();
            activeKota = link.dataset.filterKota || 'Semua';
            const url = new URL(window.location.href);
            if (activeKota === 'Semua') url.searchParams.delete('kota');
            else url.searchParams.set('kota', activeKota);
            window.history.replaceState({}, '', url);
            applyFilter();
          });
        });

        function setStatus(message, type) {
          statusEl.className = 'small mb-3 ' + (type === 'error' ? 'text-danger' : type === 'success' ? 'text-success' : 'text-muted');
          statusEl.textContent = message;
        }

        btnLokasi.addEventListener('click', () => {
          if (!('geolocation' in navigator)) {
            setStatus('Browser Anda tidak mendukung deteksi lokasi. Gunakan daftar outlet dan filter kota di bawah.', 'error');
            return;
          }

          btnLokasi.disabled = true;
          btnLokasi.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Mendeteksi lokasi…';
          setStatus('Sedang meminta izin lokasi…', 'muted');

          navigator.geolocation.getCurrentPosition(
            (position) => {
              userPos = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
              };
              btnLokasi.disabled = false;
              btnLokasi.innerHTML = '<i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Perbarui lokasi';
              setStatus('Lokasi ditemukan. Menampilkan outlet terdekat dari posisi Anda.', 'success');
              renderDistances();
            },
            (error) => {
              btnLokasi.disabled = false;
              btnLokasi.innerHTML = '<i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Coba lagi';
              let message = 'Gagal mendapatkan lokasi. Pastikan izin lokasi diizinkan lalu coba lagi.';
              if (error && error.code === 1) {
                message = 'Izin lokasi ditolak. Izinkan akses lokasi di browser, lalu klik "Coba lagi".';
              } else if (error && error.code === 2) {
                message = 'Lokasi tidak tersedia. Periksa koneksi/GPS perangkat Anda.';
              } else if (error && error.code === 3) {
                message = 'Permintaan lokasi habis waktu. Silakan coba lagi.';
              }
              setStatus(message, 'error');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
          );
        });

        applyFilter();
        renderDistances();
      })();
    </script>
    <!--end::Outlet: filter kota + outlet terdekat-->
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
