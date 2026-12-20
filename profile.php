<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();

$tanggalLahir = $user['tgl_lahir'] ? date('d-m-Y', strtotime($user['tgl_lahir'])) : '-';
$daftarAvatar = daftar_avatar();
$fotoAktif = avatar_file($user['foto'] ?? null);
$labelAktif = label_avatar($fotoAktif);
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Profile</title>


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

    <!--begin::App Theme (Laundry 56)-->
    <link rel="stylesheet" href="assets/css/app.css" />
    <!--end::App Theme-->
    <!--end::Required Plugin(AdminLTE)-->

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
        <div class="app-content-header">
          <!--begin::Container-->
          <div class="container-fluid">
            <!--begin::Row-->
            <div class="row">
              <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Profile</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Profile</li>
                  </ol>
                </nav>
              </div>
            </div>
            <!--end::Row-->
          </div>
          <!--end::Container-->
        </div>
        <!--end::App Content Header-->
        <!--begin::App Content-->
        <div class="app-content">
          <!--begin::Container-->
          <div class="container-fluid">
            <?= $flash ?>

            <div class="row">
              <!--begin::Kolom kiri: data user-->
              <div class="col-lg-4">
                <div class="card card-primary card-outline">
                  <div class="card-body box-profile">
                    <div class="profile-avatar-area">
                      <form
                        action="action_profile.php"
                        method="post"
                        class="avatar-form"
                        data-avatar-form
                        data-avatar-saved="<?= e($fotoAktif) ?>"
                      >
                        <input type="hidden" name="action" value="update_avatar" />
                        <details class="avatar-editor" data-avatar-editor>
                          <summary class="profile-avatar-trigger" title="Ganti foto profil">
                            <img
                              src="<?= e(avatar_url($fotoAktif)) ?>"
                              data-avatar-img
                              class="profile-user-img img-fluid img-circle"
                              alt=""
                            />
                            <span class="profile-avatar-badge" aria-hidden="true">
                              <i class="bi bi-camera-fill"></i>
                            </span>
                            <span class="visually-hidden">Ganti foto profil</span>
                          </summary>

                          <div class="avatar-panel">
                            <div class="avatar-panel-title">Pilih foto profil</div>

                            <?php foreach ($daftarAvatar as $kelompok => $opsiAvatar): ?>
                              <div class="avatar-grid" role="radiogroup" aria-label="Avatar <?= e($kelompok) ?>">
                                <?php foreach ($opsiAvatar as $avatar): ?>
                                  <?php $terpilih = $fotoAktif === $avatar['file']; ?>
                                  <label
                                    class="avatar-option<?= $terpilih ? ' is-selected' : '' ?>"
                                    data-avatar-option="<?= e($avatar['file']) ?>"
                                    title="<?= e($avatar['label']) ?>"
                                  >
                                    <input
                                      type="radio"
                                      name="foto"
                                      value="<?= e($avatar['file']) ?>"
                                      class="avatar-option-input visually-hidden"
                                      aria-label="<?= e($avatar['label']) ?>"
                                      data-avatar-label="<?= e($avatar['label']) ?>"
                                      data-avatar-src="assets/img/avatars/<?= e($avatar['file']) ?>"
                                      <?= $terpilih ? 'checked' : '' ?>
                                    />
                                    <span class="avatar-option-figure">
                                      <img
                                        src="assets/img/avatars/<?= e($avatar['file']) ?>"
                                        alt=""
                                        width="44"
                                        height="44"
                                        loading="lazy"
                                      />
                                    </span>
                                    <span class="avatar-option-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                  </label>
                                <?php endforeach; ?>
                              </div>
                            <?php endforeach; ?>

                            <div class="avatar-panel-footer">
                              <div class="avatar-panel-actions">
                                <button type="submit" class="btn btn-sm btn-primary" data-avatar-submit>
                                  Simpan
                                </button>
                                <a href="profile.php" class="btn btn-sm btn-outline-secondary" data-avatar-cancel>
                                  Batal
                                </a>
                              </div>
                              <p class="avatar-status" data-avatar-status aria-live="polite">
                                Tersimpan di akunmu: <?= e($labelAktif) ?>.
                              </p>
                            </div>
                          </div>
                        </details>
                      </form>
                    </div>
                    <h2 class="profile-username text-center fs-4"><?= e($user['nama_lengkap']) ?></h2>
                    <p class="text-muted text-center mb-4"><?= e($user['email']) ?></p>

                    <h3 class="fs-5 mb-3">Data User</h3>
                    <ul class="list-group list-group-flush mb-0">
                      <li class="list-group-item px-0">
                        <div class="text-muted small"><i class="bi bi-person me-1"></i>Nama Lengkap</div>
                        <div class="fw-semibold"><?= e($user['nama_lengkap']) ?></div>
                      </li>
                      <li class="list-group-item px-0">
                        <div class="text-muted small"><i class="bi bi-envelope me-1"></i>Email</div>
                        <div class="fw-semibold"><?= e($user['email']) ?></div>
                      </li>
                      <li class="list-group-item px-0">
                        <div class="text-muted small"><i class="bi bi-calendar me-1"></i>Tanggal Lahir</div>
                        <div class="fw-semibold"><?= e($tanggalLahir) ?></div>
                      </li>
                      <li class="list-group-item px-0">
                        <div class="text-muted small"><i class="bi bi-telephone me-1"></i>No. Telepon</div>
                        <div class="fw-semibold"><?= e($user['no_telp']) ?></div>
                      </li>
                      <li class="list-group-item px-0">
                        <div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>Alamat</div>
                        <div class="fw-semibold"><?= e($user['alamat']) ?></div>
                      </li>
                      <li class="list-group-item px-0">
                        <div class="text-muted small"><i class="bi bi-key me-1"></i>Password</div>
                        <div class="fw-semibold">
                          ••••••••••
                          <span class="badge text-bg-secondary ms-1">Terenkripsi</span>
                        </div>
                        <div class="form-text">
                          Password disimpan dalam bentuk hash sehingga tidak dapat ditampilkan.
                          Gunakan form Ganti Password untuk mengubahnya.
                        </div>
                      </li>
                    </ul>
                  </div>
                  <!-- /.card-body -->
                </div>
                <!-- /.card -->
              </div>
              <!--end::Kolom kiri-->

              <!--begin::Kolom kanan: form edit profil & ganti password-->
              <div class="col-lg-8">
                <!--begin::Card Edit Profil-->
                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-pencil-square me-1"></i>Edit Profil</h3>
                  </div>
                  <form action="action_profile.php" method="post">
                    <input type="hidden" name="action" value="update_profile" />
                    <div class="card-body">
                      <div class="mb-3">
                        <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                        <input
                          type="text"
                          id="nama_lengkap"
                          name="nama_lengkap"
                          class="form-control"
                          value="<?= e($user['nama_lengkap']) ?>"
                          required
                        />
                      </div>
                      <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input
                          type="email"
                          id="email"
                          name="email"
                          class="form-control"
                          value="<?= e($user['email']) ?>"
                          <?= is_super_admin($user) ? 'readonly' : '' ?>
                          required
                        />
                        <?php if (is_super_admin($user)): ?>
                        <div class="form-text">Email akun admin utama tidak dapat diubah.</div>
                        <?php endif; ?>
                      </div>
                      <div class="row">
                        <div class="col-md-6 mb-3">
                          <label for="tgl_lahir" class="form-label">Tanggal Lahir</label>
                          <input
                            type="date"
                            id="tgl_lahir"
                            name="tgl_lahir"
                            class="form-control"
                            value="<?= e($user['tgl_lahir']) ?>"
                            required
                          />
                        </div>
                        <div class="col-md-6 mb-3">
                          <label for="no_telp" class="form-label">No. Telepon</label>
                          <input
                            type="text"
                            id="no_telp"
                            name="no_telp"
                            class="form-control"
                            value="<?= e($user['no_telp']) ?>"
                            inputmode="numeric"
                            pattern="[0-9]{8,16}"
                            title="8-16 digit angka"
                            required
                          />
                        </div>
                      </div>
                      <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea id="alamat" name="alamat" class="form-control" rows="3" required><?= e($user['alamat']) ?></textarea>
                      </div>
                    </div>
                    <div class="card-footer">
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i>Simpan Perubahan
                      </button>
                    </div>
                  </form>
                </div>
                <!--end::Card Edit Profil-->

                <!--begin::Card Ganti Password-->
                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-shield-lock me-1"></i>Ganti Password</h3>
                  </div>
                  <form action="action_profile.php" method="post">
                    <input type="hidden" name="action" value="change_password" />
                    <div class="card-body">
                      <div class="mb-3">
                        <label for="current_password" class="form-label">Password Lama</label>
                        <div class="input-group">
                          <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="form-control"
                            autocomplete="current-password"
                            required
                          />
                          <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-toggle-password
                            data-target="current_password"
                            aria-label="Tampilkan password lama"
                            aria-pressed="false"
                            title="Tampilkan password lama"
                          >
                            <i class="bi bi-eye"></i>
                          </button>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-md-6 mb-3">
                          <label for="new_password" class="form-label">Password Baru</label>
                          <div class="input-group">
                            <input
                              type="password"
                              id="new_password"
                              name="new_password"
                              class="form-control"
                              autocomplete="new-password"
                              minlength="6"
                              placeholder="Minimal 6 karakter"
                              required
                            />
                            <button
                              type="button"
                              class="btn btn-outline-secondary"
                              data-toggle-password
                              data-target="new_password"
                              aria-label="Tampilkan password baru"
                              aria-pressed="false"
                              title="Tampilkan password baru"
                            >
                              <i class="bi bi-eye"></i>
                            </button>
                          </div>
                        </div>
                        <div class="col-md-6 mb-3">
                          <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                          <div class="input-group">
                            <input
                              type="password"
                              id="confirm_password"
                              name="confirm_password"
                              class="form-control"
                              autocomplete="new-password"
                              minlength="6"
                              required
                            />
                            <button
                              type="button"
                              class="btn btn-outline-secondary"
                              data-toggle-password
                              data-target="confirm_password"
                              aria-label="Tampilkan konfirmasi password baru"
                              aria-pressed="false"
                              title="Tampilkan konfirmasi password baru"
                            >
                              <i class="bi bi-eye"></i>
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="card-footer">
                      <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-1"></i>Ubah Password
                      </button>
                    </div>
                  </form>
                </div>
                <!--end::Card Ganti Password-->
              </div>
              <!--end::Kolom kanan-->
            </div>
            <!--end::Row-->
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
    <!--end::Required Plugin(AdminLTE)--><!--begin::Password Toggle-->
    <script src="js/password-toggle.js"></script>
    <!--end::Password Toggle-->
    <!--begin::Avatar Picker-->
    <script src="js/avatar.js"></script>
    <!--end::Avatar Picker-->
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
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
