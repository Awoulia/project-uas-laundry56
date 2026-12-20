<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();
$isAdmin = is_admin($user);
$userId = (int) $user['id'];
$pendingConfirm = $isAdmin ? [] : pending_user_confirmation($conn, $userId);
$pendingConfirmIds = array_map('intval', array_column($pendingConfirm, 'id'));

$orderStats = ['total' => 0, 'diterima' => 0, 'diproses' => 0, 'selesai' => 0];
$recentOrders = [];

if ($isAdmin) {
    $stmt = $conn->query(
        "SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status = 'diterima') AS diterima,
            COUNT(*) FILTER (WHERE status = 'diproses') AS diproses,
            COUNT(*) FILTER (WHERE status = 'selesai') AS selesai
         FROM tb_pesanan"
    );
} else {
    $stmt = $conn->prepare(
        "SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status = 'diterima') AS diterima,
            COUNT(*) FILTER (WHERE status = 'diproses') AS diproses,
            COUNT(*) FILTER (WHERE status = 'selesai') AS selesai
         FROM tb_pesanan WHERE id_user = :id_user"
    );
    $stmt->execute(['id_user' => $userId]);
}
if ($row = $stmt->fetch()) {
    $orderStats['total'] = (int) ($row['total'] ?? 0);
    $orderStats['diterima'] = (int) ($row['diterima'] ?? 0);
    $orderStats['diproses'] = (int) ($row['diproses'] ?? 0);
    $orderStats['selesai'] = (int) ($row['selesai'] ?? 0);
}

$recentSql = "SELECT p.kode_pesanan, p.item_pesanan, p.jumlah_harga, p.status, p.created_at, u.nama_lengkap
     FROM tb_pesanan p
     LEFT JOIN tb_user u ON u.id = p.id_user";
if (!$isAdmin) {
    $recentSql .= " WHERE p.id_user = :id_user";
}
$recentSql .= " ORDER BY p.created_at DESC, p.id DESC LIMIT 5";
$stmt = $conn->prepare($recentSql);
$stmt->execute($isAdmin ? [] : ['id_user' => $userId]);
$recentOrders = $stmt->fetchAll();

// Pesanan aktif terakhir (diterima/diproses) untuk kartu progres.
$activeOrder = null;
$activeSql = "SELECT p.id, p.kode_pesanan, p.item_pesanan, p.jumlah_harga, p.status, p.created_at, u.nama_lengkap
     FROM tb_pesanan p
     LEFT JOIN tb_user u ON u.id = p.id_user
     WHERE ";
if (!$isAdmin) {
    $activeSql .= "p.id_user = :id_user AND ";
}
$activeSql .= "p.status IN ('diterima', 'diproses')
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 1";
$stmt = $conn->prepare($activeSql);
$stmt->execute($isAdmin ? [] : ['id_user' => $userId]);
if ($row = $stmt->fetch()) {
    $activeOrder = $row;
    $activeOrder['progress'] = status_progress((string) $row['status']);
}

$activeNeedsUserConfirm = $activeOrder !== null
    && in_array((int) $activeOrder['id'], $pendingConfirmIds, true);

function dash_status_badge(string $status): string
{
    $map = [
        'diterima' => ['label' => 'Diterima', 'class' => 'text-bg-warning'],
        'diproses' => ['label' => 'Diproses', 'class' => 'text-bg-primary'],
        'selesai' => ['label' => 'Selesai', 'class' => 'text-bg-success'],
    ];
    $s = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'text-bg-secondary'];
    return '<span class="badge ' . $s['class'] . '">' . e($s['label']) . '</span>';
}
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Dashboard</title>


    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Dashboard" />
    <meta name="author" content="ColorlibHQ" />
    <meta
      name="description"
      content="AdminLTE is a free Bootstrap 5 admin dashboard template with almost 50 example pages, built with vanilla JS and designed with accessibility in mind."
    />
    <meta
      name="keywords"
      content="bootstrap 5, bootstrap, bootstrap 5 admin dashboard, bootstrap 5 dashboard, bootstrap 5 charts, bootstrap 5 calendar, bootstrap 5 datepicker, bootstrap 5 tables, bootstrap 5 datatable, vanilla js datatable, colorlibhq, colorlibhq dashboard, colorlibhq admin dashboard, accessible admin panel"
    />
    <!--end::Primary Meta Tags-->

    <!--begin::Accessibility Features-->
    <!-- Skip links will be dynamically added by accessibility.js -->
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="preload" href="adminlte.css" as="style" />
    <!--end::Accessibility Features-->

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
    <!--end::Required Plugin(AdminLTE)-->

    <!--begin::App Theme (Laundry 56)-->
    <link rel="stylesheet" href="assets/css/app.css" />
    <!--end::App Theme-->

    <!-- jsvectormap -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/jsvectormap@1.7.0/dist/jsvectormap.min.css"
      integrity="sha256-Zshqz6X+Rs2Rf5sPtiSba+rwLBL1ZTyLBppbYOstR9M="
      crossorigin="anonymous"
    />
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary app-page">
    <!--begin::App Wrapper-->
    <div class="app-wrapper">
      <!--begin::Header-->
      <?php
        include('header.php');
      ?>
      <!--end::Header-->
      <!--begin::Sidebar-->
        <?php
          include('sidebar.php');
        ?>
      <!--end::Sidebar-->
      <!--begin::App Main-->
      <main class="app-main">
        <!--begin::App Content Header-->
        <div class="app-content-header mb-4 pb-2">
          <!--begin::Container-->
          <div class="container-fluid">
            <!--begin::Row-->
            <div class="row align-items-start g-3">
              <div class="col-md-7">
                <p class="text-primary fw-semibold mb-1">Home</p>
                <h1 class="mb-1 fs-3">Selamat datang di Laundry 56!</h1>
                <p class="text-muted mb-0 fs-6">Ingin memesan apa?</p>
              </div>
              <div class="col-md-5">
                <div class="d-flex justify-content-md-end">
                  <a href="antar-jemput.php" class="card text-decoration-none mb-0 border-0 shadow-sm w-100" style="max-width: 320px;">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                      <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:46px;height:46px;background:#e8f5ee;color:#2f7a57;">
                        <i class="bi bi-truck fs-4" aria-hidden="true"></i>
                      </span>
                      <div class="flex-grow-1">
                        <div class="fw-bold text-dark">Antar-Jemput</div>
                        <div class="small text-muted">Jemput &amp; antar laundry ke rumah</div>
                      </div>
                      <i class="bi bi-arrow-right-circle text-primary fs-5" aria-hidden="true"></i>
                    </div>
                  </a>
                </div>
              </div>
            </div>
            <!--end::Row-->
          </div>
          <!--end::Container-->
        </div>
        <!--end::App Content Header-->

        <!--begin::App Content-->
        <div class="app-content pt-2">
          <!--begin::Container-->
          <div class="container-fluid">
            <?= $flash ?>
            <!--begin::Row-->
            <div class="row g-4 mt-2">
              <!--begin::Col-->
              <div class="col-12">
                <!--begin::Small Box Widget 1 (Orders)-->
                <div class="small-box text-bg-primary mb-0 h-100">
                  <div class="inner p-4">
                    <h3 class="fs-1 fw-bold"><?= $orderStats['total'] ?></h3>
                    <p class="mb-3 fs-5">Pesanan</p>
                    <div class="d-flex flex-wrap gap-2">
                      <span class="badge rounded-pill text-bg-light">Diterima <?= $orderStats['diterima'] ?></span>
                      <span class="badge rounded-pill text-bg-light">Diproses <?= $orderStats['diproses'] ?></span>
                      <span class="badge rounded-pill text-bg-light">Selesai <?= $orderStats['selesai'] ?></span>
                    </div>
                  </div>
                  <svg
                    class="small-box-icon"
                    fill="currentColor"
                    viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true"
                  >
                    <path
                      d="M2.25 2.25a.75.75 0 000 1.5h1.386c.17 0 .318.114.362.278l2.558 9.592a3.752 3.752 0 00-2.806 3.63c0 .414.336.75.75.75h15.75a.75.75 0 000-1.5H5.378A2.25 2.25 0 017.5 15h11.218a.75.75 0 00.674-.421 60.358 60.358 0 002.96-7.228.75.75 0 00-.525-.965A60.864 60.864 0 005.68 4.509l-.232-.867A1.875 1.875 0 003.636 2.25H2.25zM3.75 20.25a1.5 1.5 0 113 0 1.5 1.5 0 01-3 0zM16.5 20.25a1.5 1.5 0 113 0 1.5 1.5 0 01-3 0z"
                    ></path>
                  </svg>
                  <a
                    href="pesanan.php"
                    class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover"
                  >
                    More info <i class="bi bi-arrow-right-circle"></i>
                  </a>
                </div>
                <!--end::Small Box Widget 1-->
              </div>
              <!--end::Col-->

              <?php if ($activeOrder): ?>
              <!--begin::Pesanan aktif-->
              <div class="col-12" id="pesanan-aktif">
                <div class="card active-order-card mb-0">
                  <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                      <div>
                        <div class="text-muted small mb-1">
                          <i class="bi bi-lightning-charge me-1"></i>Pesanan aktif
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                          <span class="fw-bold fs-5"><?= e($activeOrder['kode_pesanan']) ?></span>
                          <?= dash_status_badge((string) $activeOrder['status']) ?>
                        </div>
                        <div class="text-muted small mt-1">
                          <?php if ($isAdmin): ?>
                            <i class="bi bi-person me-1"></i><?= e($activeOrder['nama_lengkap'] ?? 'Pelanggan') ?>
                            <span class="mx-1">&middot;</span>
                          <?php endif; ?>
                          <i class="bi bi-clock me-1"></i><?= e(date('d M Y, H:i', strtotime((string) $activeOrder['created_at']))) ?>
                        </div>
                      </div>
                      <div class="text-end">
                        <div class="fw-bold text-primary fs-5"><?= e(rupiah($activeOrder['jumlah_harga'])) ?></div>
                        <a
                          class="btn btn-sm btn-primary mt-1"
                          href="pesanan.php?q=<?= e(rawurlencode((string) $activeOrder['kode_pesanan'])) ?>#order-<?= (int) $activeOrder['id'] ?>"
                        >
                          Lihat detail <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                      </div>
                    </div>

                    <?php if ($activeNeedsUserConfirm): ?>
                      <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mt-3 mb-0" role="alert">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        <span>Pesanan Anda telah selesai. Silakan konfirmasi.</span>
                      </div>
                    <?php endif; ?>

                    <div class="mt-3">
                      <?= status_timeline((string) $activeOrder['status']) ?>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                      <div class="small text-muted"><?= e(status_message((string) $activeOrder['status'])) ?></div>
                      <div class="small fw-semibold text-primary"><?= (int) $activeOrder['progress'] ?>%</div>
                    </div>
                    <div
                      class="progress active-order-progress mt-1"
                      role="progressbar"
                      aria-label="Progres pesanan"
                      aria-valuenow="<?= (int) $activeOrder['progress'] ?>"
                      aria-valuemin="0"
                      aria-valuemax="100"
                    >
                      <div class="progress-bar" style="width: <?= (int) $activeOrder['progress'] ?>%"></div>
                    </div>
                  </div>
                </div>
              </div>
              <!--end::Pesanan aktif-->
              <?php endif; ?>
            
            <!--begin::Order info (tabel order terbaru, selalu tampil)-->
            <div class="mt-4" id="order-info">
              <div class="card card-primary card-outline">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <h3 class="card-title mb-0"><i class="bi bi-receipt me-1"></i>Informasi Pemesanan</h3>
                  <a href="pesanan.php" class="btn btn-sm btn-primary">Lihat semua pesanan</a>
                </div>
                <div class="card-body">
                  <div class="row g-3 mb-3">
                    <div class="col-md-4">
                      <div class="border rounded-3 p-3 h-100">
                        <div class="text-muted small">Diterima</div>
                        <div class="fs-4 fw-bold text-warning"><?= $orderStats['diterima'] ?></div>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="border rounded-3 p-3 h-100">
                        <div class="text-muted small">Diproses</div>
                        <div class="fs-4 fw-bold text-primary"><?= $orderStats['diproses'] ?></div>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="border rounded-3 p-3 h-100">
                        <div class="text-muted small">Selesai</div>
                        <div class="fs-4 fw-bold text-success"><?= $orderStats['selesai'] ?></div>
                      </div>
                    </div>
                  </div>

                  <?php if (!$recentOrders): ?>
                    <div class="alert alert-info mb-0" role="status">
                      <i class="bi bi-info-circle me-1"></i>Belum ada pesanan.
                    </div>
                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle mb-0">
                        <thead>
                          <tr>
                            <th>Kode</th>
                            <?php if ($isAdmin): ?><th>Pelanggan</th><?php endif; ?>
                            <th>Item</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($recentOrders as $ro): ?>
                            <tr class="order-row-link" data-href="pesanan.php">
                              <td class="fw-semibold">
                                <a
                                  href="pesanan.php"
                                  class="order-row-anchor text-decoration-none"
                                  aria-label="Buka halaman Pesanan untuk kode <?= e($ro['kode_pesanan']) ?>"
                                ><?= e($ro['kode_pesanan']) ?></a>
                              </td>
                              <?php if ($isAdmin): ?><td><?= e($ro['nama_lengkap'] ?? '-') ?></td><?php endif; ?>
                              <td class="text-muted"><?= e(mb_strimwidth((string) ($ro['item_pesanan'] ?? ''), 0, 40, '...')) ?></td>
                              <td><?= dash_status_badge((string) ($ro['status'] ?? '')) ?></td>
                              <td class="text-end"><?= e(rupiah($ro['jumlah_harga'])) ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <!--end::Order info-->
          </div>
          <!--end::Container-->
        </div>
        <!--end::App Content-->
      </main>
      <!--end::App Main-->
      <!--begin::Footer-->
      <?php
        include('footer.php');
      ?>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->
    <!--begin::Script-->
    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Third Party Plugin(OverlayScrollbars)--><!--begin::Required Plugin(popperjs for Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(popperjs for Bootstrap 5)--><!--begin::Required Plugin(Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(Bootstrap 5)--><!--begin::Required Plugin(AdminLTE)-->
    <script src="js/adminlte.js"></script>
    <!--end::Required Plugin(AdminLTE)-->
    <!--begin::OverlayScrollbars Configure-->
    <script>
      const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
      const Default = {
        scrollbarTheme: 'os-theme-light',
        scrollbarAutoHide: 'leave',
        scrollbarClickScroll: true,
      };
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

        // Disable OverlayScrollbars on mobile devices to prevent touch interference
        const isMobile = window.innerWidth <= 992;

        if (
          sidebarWrapper &&
          globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
          !isMobile
        ) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
              theme: Default.scrollbarTheme,
              autoHide: Default.scrollbarAutoHide,
              clickScroll: Default.scrollbarClickScroll,
            },
          });
        }
      });
    </script>
    <!--end::OverlayScrollbars Configure-->

    <!--begin::Color Mode Toggle-->
    <!-- The light/dark/auto switcher ships in adminlte.js as the ColorMode
     module (since 4.1) — no page script needed. Only the no-flash snippet
     in <head> stays inline, because it must run before first paint. -->
    <!--end::Color Mode Toggle-->

    <!-- OPTIONAL SCRIPTS -->

    <!-- sortablejs -->
    <script
      src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.7/Sortable.min.js"
      crossorigin="anonymous"
    ></script>

    <!-- sortablejs -->
    <script>
      new Sortable(document.querySelector('.connectedSortable'), {
        group: 'shared',
        handle: '.card-header',
      });

      const cardHeaders = document.querySelectorAll('.connectedSortable .card-header');
      cardHeaders.forEach((cardHeader) => {
        cardHeader.style.cursor = 'move';
      });
    </script>

    <!-- Chart.js + AdminLTE chart theme -->
    <!--begin::Third Party Plugin(Chart.js)-->
    <script
      src="https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js"
      integrity="sha256-PyiPTyaILCa1iTH7WGqbTzA3C13jjWncAFsL0FsI4RM="
      crossorigin="anonymous"
    ></script>
    <!--end::Third Party Plugin(Chart.js)-->
    <!--begin::Chart.js theme preset-->
    <script>
      // Styles every Chart.js chart on the page from AdminLTE's CSS variables —
      // font, text, gridlines, tooltip and legend — and keeps them in step with the
      // colour mode (ColorMode, the OS in auto mode, or your own code) and with
      // `dir="rtl"`. Canvas can't read CSS, so the values are resolved here and
      // re-applied to every chart whenever <html data-bs-theme> or dir changes.
      (() => {
        'use strict';
        const { Chart } = globalThis;
        if (!Chart) {
          return;
        }

        const root = document.documentElement;
        const cssVar = (name, fallback = '') =>
          getComputedStyle(root).getPropertyValue(name).trim() || fallback;

        // "#0d6efd" (or "#06f") + 0.3 -> "rgba(13, 110, 253, 0.3)"; anything else is returned as is.
        const alpha = (color, opacity) => {
          let hex = String(color).trim().replace(/^#/, '');
          if (!/^[\da-f]{3}([\da-f]{3})?$/i.test(hex)) {
            return color;
          }

          if (hex.length === 3) {
            hex = [...hex].map((c) => c + c).join('');
          }

          const [r, g, b] = [0, 2, 4].map((i) => Number.parseInt(hex.slice(i, i + 2), 16));
          return `rgba(${r}, ${g}, ${b}, ${opacity})`;
        };

        // Scriptable backgroundColor for area charts: the line colour fading to transparent.
        const areaFill =
          (color, from = 0.35, to = 0) =>
          (context) => {
            const { ctx, chartArea } = context.chart;
            if (!chartArea) {
              return alpha(color, from);
            }

            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            gradient.addColorStop(0, alpha(color, from));
            gradient.addColorStop(1, alpha(color, to));
            return gradient;
          };

        // The theme colours currently in Chart.defaults.
        let applied = [];

        const apply = () => {
          const text = cssVar('--bs-secondary-color', '#6c757d');
          const body = cssVar('--bs-body-color', '#212529');
          const surface = cssVar('--bs-body-bg', '#fff');
          const grid = `rgba(${cssVar('--bs-emphasis-color-rgb', '0, 0, 0')}, 0.08)`;
          const rtl = root.getAttribute('dir') === 'rtl';
          const d = Chart.defaults;
          applied = [text, grid];

          d.font.family = cssVar('--bs-body-font-family', d.font.family);
          d.font.size = 12;
          d.color = text;
          d.borderColor = grid;
          d.maintainAspectRatio = false;

          d.scale.grid.color = grid;
          d.scale.border.color = grid;
          d.scale.ticks.padding = 8;
          // Value axes float, category axes keep only their baseline.
          d.set('scales.linear', { border: { display: false } });
          d.set('scales.category', { grid: { display: false } });

          d.elements.line.borderWidth = 2;
          d.elements.point.radius = 0;
          d.elements.point.hoverRadius = 5;
          d.elements.point.hitRadius = 8;
          d.elements.point.hoverBorderWidth = 2;
          d.elements.point.borderColor = surface;
          d.elements.bar.borderRadius = 4;
          d.elements.arc.borderColor = surface;
          d.elements.arc.borderWidth = 2;

          const { legend, tooltip } = d.plugins;
          legend.position = 'bottom';
          legend.rtl = rtl;
          Object.assign(legend.labels, {
            color: body,
            usePointStyle: true,
            pointStyle: 'circle',
            boxWidth: 8,
            boxHeight: 8,
            padding: 16,
          });

          Object.assign(tooltip, {
            rtl,
            backgroundColor: surface,
            borderColor: cssVar('--bs-border-color', '#dee2e6'),
            borderWidth: 1,
            titleColor: cssVar('--bs-emphasis-color', '#000'),
            bodyColor: body,
            titleFont: { weight: '600' },
            padding: 10,
            cornerRadius: 6,
            caretSize: 5,
            boxPadding: 4,
            usePointStyle: true,
          });

          // Line and bar charts share one tooltip per x value, like a dashboard should.
          for (const type of ['line', 'bar']) {
            Chart.overrides[type].interaction = { mode: 'index', intersect: false };
          }
        };

        // Chart.js copies the scale defaults (tick, grid, border and title colours)
        // into each chart's config when the chart is created, so new defaults alone
        // never reach an existing chart's axes. Drop the copies that still hold the
        // previous theme's colours; update() then copies the new ones in. Colours a
        // chart set for itself are left alone.
        const forgetThemeColors = (options, stale) => {
          for (const [key, value] of Object.entries(options)) {
            if (value && typeof value === 'object' && !Array.isArray(value)) {
              forgetThemeColors(value, stale);
            } else if (/color$/i.test(key) && stale.includes(value)) {
              delete options[key];
            }
          }
        };

        const refresh = () => {
          const stale = applied;
          apply();
          for (const chart of Object.values(Chart.instances)) {
            forgetThemeColors(chart.config.options.scales || {}, stale);
            chart.update('none');
          }
        };

        apply();
        new MutationObserver(refresh).observe(root, {
          attributes: true,
          attributeFilter: ['data-bs-theme', 'dir'],
        });
        // The web font may arrive after the first draw; redraw so labels use it.
        document.fonts?.addEventListener('loadingdone', refresh);

        // Helpers for the page's own chart code.
        // eslint-disable-next-line unicorn/no-global-object-property-assignment
        globalThis.lteChartTheme = { cssVar, alpha, areaFill, refresh };
      })();
    </script>
    <!--end::Chart.js theme preset-->

    <!-- Chart.js -->
    <script>
      // NOTICE!! DO NOT USE ANY OF THIS JAVASCRIPT
      // IT'S ALL JUST JUNK FOR DEMO
      // ++++++++++++++++++++++++++++++++++++++++++

      const { areaFill } = globalThis.lteChartTheme;

      new Chart(document.querySelector('#revenue-chart'), {
        type: 'line',
        data: {
          labels: ["Jan '23", "Feb '23", "Mar '23", "Apr '23", "May '23", "Jun '23", "Jul '23"],
          datasets: [
            {
              label: 'Digital Goods',
              data: [28, 48, 40, 19, 86, 27, 90],
              borderColor: '#0d6efd',
              backgroundColor: areaFill('#0d6efd'),
              pointBackgroundColor: '#0d6efd',
              fill: true,
              tension: 0.4,
            },
            {
              label: 'Electronics',
              data: [65, 59, 80, 81, 56, 55, 40],
              borderColor: '#20c997',
              backgroundColor: areaFill('#20c997'),
              pointBackgroundColor: '#20c997',
              fill: true,
              tension: 0.4,
            },
          ],
        },
        options: {
          plugins: {
            legend: {
              display: false,
            },
            tooltip: {
              callbacks: {
                title: ([item]) =>
                  `${new Date(2023, item.dataIndex).toLocaleString('en', { month: 'long' })} 2023`,
              },
            },
          },
          scales: {
            y: {
              beginAtZero: true,
            },
          },
        },
      });
    </script>

    <!-- jsvectormap -->
    <script
      src="https://cdn.jsdelivr.net/npm/jsvectormap@1.7.0/dist/jsvectormap.min.js"
      integrity="sha256-yjoBT8ZtgknE2gcA8yvWExzw8LsIAfj6/r/XAw889Qw="
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.jsdelivr.net/npm/jsvectormap@1.7.0/dist/maps/world.js"
      integrity="sha256-3jwsIc9jvdlaTPxHelZqSxiVedrrJhV+jssQEAAiTt0="
      crossorigin="anonymous"
    ></script>

    <!-- jsvectormap -->
    <script>
      // World map by jsVectorMap
      new jsVectorMap({
        selector: '#world-map',
        map: 'world',
      });

      // Sparkline charts
      const sparkline = (selector, data) =>
        new Chart(document.querySelector(selector), {
          type: 'line',
          data: {
            labels: data.map((value, index) => index + 1),
            datasets: [
              {
                data,
                borderColor: '#DCE6EC',
                backgroundColor: 'rgba(220, 230, 236, 0.3)',
                pointBackgroundColor: '#DCE6EC',
                fill: true,
              },
            ],
          },
          options: {
            layout: { padding: { top: 2 } },
            plugins: {
              legend: { display: false },
              tooltip: {
                displayColors: false,
                callbacks: { title: () => '' },
              },
            },
            scales: {
              x: { display: false },
              y: { display: false, min: 0 },
            },
          },
        });

      sparkline('#sparkline-1', [1000, 1200, 920, 927, 931, 1027, 819, 930, 1021]);
      sparkline('#sparkline-2', [515, 519, 520, 522, 652, 810, 370, 627, 319, 630, 921]);
      sparkline('#sparkline-3', [15, 19, 20, 22, 33, 27, 31, 27, 19, 30, 21]);

      
      
    </script>
    <script>
      // Baris tabel order di dashboard bisa diklik untuk pindah ke halaman Pesanan.
      document.querySelectorAll('tr.order-row-link').forEach((row) => {
        row.addEventListener('click', (event) => {
          if (event.target.closest('a, button')) {
            return;
          }
          const tujuan = row.getAttribute('data-href');
          if (tujuan) {
            window.location.href = tujuan;
          }
        });
      });
    </script>
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
