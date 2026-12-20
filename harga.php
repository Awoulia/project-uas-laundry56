<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();

$kotaList = ['Bandung', 'Bekasi', 'Jakarta', 'Tangerang'];
$kota = $_GET['kota'] ?? 'Bandung';
if (!in_array($kota, $kotaList, true)) {
    $kota = 'Bandung';
}

// Ambil daftar harga aktif untuk kota terpilih.
$stmt = $conn->prepare(
    "SELECT id, jenis, nama_layanan, harga, satuan, estimasi, keterangan
     FROM tb_harga
     WHERE kota = :kota AND is_active = TRUE
     ORDER BY CASE jenis WHEN 'Kiloan' THEN 0 WHEN 'Satuan' THEN 1 ELSE 2 END, harga ASC"
);
$stmt->execute(['kota' => $kota]);

$harga = ['Kiloan' => [], 'Satuan' => []];
while ($row = $stmt->fetch()) {
    $row['id'] = (int) $row['id'];
    $row['harga'] = (int) $row['harga'];
    $harga[$row['jenis']][] = $row;
}

// Data untuk kalkulator estimasi (JS).
$layananJson = json_encode(
    array_merge($harga['Kiloan'], $harga['Satuan']),
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Cek Harga</title>


    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Cek Harga" />
    <meta name="description" content="Cek harga laundry kiloan dan satuan untuk area Bandung, Bekasi, Jakarta, dan Tangerang." />
    <!--end::Primary Meta Tags-->

    <!--begin::Accessibility Features-->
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
                <h1 class="mb-0 fs-3">Cek Harga</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Cek Harga</li>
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

            <!--begin::Pilihan Kota-->
            <div class="card mb-4">
              <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                  <div>
                    <div class="text-muted small mb-1"><i class="bi bi-geo-alt me-1"></i>Pilih kota</div>
                    <h2 class="fs-5 mb-0">Daftar harga laundry area <span class="text-primary"><?= e($kota) ?></span></h2>
                  </div>
                  <ul class="nav nav-pills gap-2" aria-label="Pilih kota">
                    <?php foreach ($kotaList as $k): ?>
                      <li class="nav-item">
                        <a
                          href="harga.php?kota=<?= urlencode($k) ?>"
                          class="nav-link <?= $k === $kota ? 'active' : '' ?>"
                          <?= $k === $kota ? 'aria-current="page"' : '' ?>
                        >
                          <i class="bi bi-geo-alt me-1"></i><?= e($k) ?>
                        </a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            </div>
            <!--end::Pilihan Kota-->

            <div class="row">
              <!--begin::Kalkulator Estimasi-->
              <div class="col-lg-4 order-lg-2 mb-4">
                <div class="card card-primary card-outline">
                  <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-calculator me-1"></i>Kalkulator Estimasi</h3>
                  </div>
                  <div class="card-body">
                    <div class="mb-3">
                      <label for="kalkulatorLayanan" class="form-label">Pilih Layanan</label>
                      <select id="kalkulatorLayanan" class="form-select">
                        <option value="">-- Pilih layanan --</option>
                        <?php foreach (['Kiloan', 'Satuan'] as $jenis): ?>
                          <?php if (!empty($harga[$jenis])): ?>
                            <optgroup label="<?= e($jenis) ?>">
                              <?php foreach ($harga[$jenis] as $item): ?>
                                <option value="<?= $item['id'] ?>">
                                  <?= e($item['nama_layanan']) ?> (<?= e(rupiah($item['harga'])) ?>/<?= e($item['satuan']) ?>)
                                </option>
                              <?php endforeach; ?>
                            </optgroup>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="mb-3">
                      <label for="kalkulatorJumlah" class="form-label" id="kalkulatorJumlahLabel">Berat / Jumlah</label>
                      <div class="input-group">
                        <input
                          type="number"
                          id="kalkulatorJumlah"
                          class="form-control"
                          min="0"
                          step="0.5"
                          placeholder="Contoh: 3"
                          inputmode="decimal"
                        />
                        <span class="input-group-text" id="kalkulatorSatuan">kg / pcs</span>
                      </div>
                    </div>
                    <div class="alert alert-primary mb-0" role="status" aria-live="polite">
                      <div class="small text-uppercase fw-semibold opacity-75">Estimasi Biaya</div>
                      <div class="fs-2 fw-bold" id="kalkulatorHasil">Rp 0</div>
                      <div class="small" id="kalkulatorRincian">
                        Pilih layanan dan masukkan jumlah untuk melihat estimasi.
                      </div>
                      <div class="small mt-1" id="kalkulatorEstimasi"></div>
                    </div>
                  </div>
                  <div class="card-footer small text-muted">
                    Estimasi belum termasuk biaya tambahan seperti antar-jemput atau layanan khusus.
                  </div>
                </div>
              </div>
              <!--end::Kalkulator Estimasi-->

              <!--begin::Daftar Harga-->
              <div class="col-lg-8 order-lg-1">
                <?php foreach (['Kiloan', 'Satuan'] as $jenis): ?>
                  <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                      <h3 class="card-title mb-0">
                        <i class="bi <?= $jenis === 'Kiloan' ? 'bi-bag-check' : 'bi-tags' ?> me-1"></i>Laundry <?= e($jenis) ?>
                        <span class="badge text-bg-secondary ms-1"><?= $jenis === 'Kiloan' ? 'per kg' : 'per pcs' ?></span>
                      </h3>
                      <span class="small text-muted"><?= count($harga[$jenis]) ?> layanan</span>
                    </div>
                    <div class="card-body p-0">
                      <?php if (empty($harga[$jenis])): ?>
                        <p class="text-muted p-3 mb-0">Belum ada data harga untuk kategori ini di <?= e($kota) ?>.</p>
                      <?php else: ?>
                        <div class="table-responsive">
                          <table class="table table-striped align-middle mb-0">
                            <thead>
                              <tr>
                                <th scope="col" class="ps-3">Layanan</th>
                                <th scope="col">Estimasi</th>
                                <th scope="col" class="text-end pe-3">Harga</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach ($harga[$jenis] as $item): ?>
                                <tr>
                                  <td class="ps-3">
                                    <div class="fw-semibold"><?= e($item['nama_layanan']) ?></div>
                                    <?php if (!empty($item['keterangan'])): ?>
                                      <div class="small text-muted"><?= e($item['keterangan']) ?></div>
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-nowrap"><i class="bi bi-clock me-1 text-muted"></i><?= e($item['estimasi']) ?></td>
                                  <td class="text-end pe-3 text-nowrap">
                                    <span class="fw-bold"><?= e(rupiah($item['harga'])) ?></span>
                                    <span class="text-muted small">/<?= e($item['satuan']) ?></span>
                                  </td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>

                <p class="small text-muted">
                  <i class="bi bi-info-circle me-1"></i>Harga di atas adalah kisaran harga pasar untuk area <?= e($kota) ?> dan dapat berubah sewaktu-waktu.
                </p>
              </div>
              <!--end::Daftar Harga-->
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

    <!--begin::Kalkulator Estimasi Harga-->
    <script>
      (() => {
        'use strict';

        const layanan = <?= $layananJson ?>;
        const pilih = document.getElementById('kalkulatorLayanan');
        const jumlah = document.getElementById('kalkulatorJumlah');
        const label = document.getElementById('kalkulatorJumlahLabel');
        const satuanEl = document.getElementById('kalkulatorSatuan');
        const hasil = document.getElementById('kalkulatorHasil');
        const rincian = document.getElementById('kalkulatorRincian');
        const estimasi = document.getElementById('kalkulatorEstimasi');

        const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

        function hitung() {
          const item = layanan.find((x) => String(x.id) === pilih.value);

          if (!item) {
            label.textContent = 'Berat / Jumlah';
            satuanEl.textContent = 'kg / pcs';
            jumlah.step = '0.5';
            hasil.textContent = 'Rp 0';
            rincian.textContent = 'Pilih layanan dan masukkan jumlah untuk melihat estimasi.';
            estimasi.textContent = '';
            return;
          }

          const isKiloan = item.satuan === 'kg';
          label.textContent = isKiloan ? 'Berat (kg)' : 'Jumlah (pcs)';
          satuanEl.textContent = item.satuan;
          jumlah.step = isKiloan ? '0.5' : '1';

          const raw = parseFloat(String(jumlah.value).replace(',', '.'));
          const qty = isKiloan ? raw : Math.floor(raw);

          if (!qty || qty <= 0) {
            hasil.textContent = 'Rp 0';
            rincian.textContent =
              'Masukkan ' + (isKiloan ? 'berat' : 'jumlah') + ' terlebih dahulu.';
            estimasi.textContent = '';
            return;
          }

          hasil.textContent = rupiah(item.harga * qty);
          rincian.textContent =
            qty.toLocaleString('id-ID') +
            ' ' +
            item.satuan +
            ' × ' +
            rupiah(item.harga) +
            ' (' +
            item.nama_layanan +
            ')';
          estimasi.textContent = 'Estimasi selesai: ' + item.estimasi;
        }

        pilih.addEventListener('change', hitung);
        jumlah.addEventListener('input', hitung);
        hitung();
      })();
    </script>
    <!--end::Kalkulator Estimasi Harga-->
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
