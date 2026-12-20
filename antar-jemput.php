<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();

// Ganti nomor ini dengan nomor WhatsApp admin (format internasional, tanpa + / spasi).
$adminWaNumber = '6281289839118';
$adminWaDisplay = '+62 812-8983-9118';

$namaUser = trim((string) ($user['nama_lengkap'] ?? 'Pelanggan'));
$alamatUser = trim((string) ($user['alamat'] ?? ''));
$pesanWa = "Halo Admin Laundry 56, saya {$namaUser} ingin request layanan antar-jemput laundry.";
if ($alamatUser !== '') {
    $pesanWa .= "\n\nNama: {$namaUser}\nAlamat: {$alamatUser}\nJenis layanan: (isi jenis layanan)\nJadwal jemput: (isi jadwal)\nCatatan: (opsional)";
} else {
    $pesanWa .= "\n\nNama: {$namaUser}\nAlamat: (isi alamat)\nJenis layanan: (isi jenis layanan)\nJadwal jemput: (isi jadwal)\nCatatan: (opsional)";
}
$waLink = 'https://wa.me/' . rawurlencode($adminWaNumber) . '?text=' . rawurlencode($pesanWa);
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Antar-Jemput</title>

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Antar-Jemput" />
    <meta
      name="description"
      content="Layanan antar-jemput Laundry 56. Hubungi admin via WhatsApp untuk jadwalkan penjemputan dan pengantaran laundry Anda."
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
                <h1 class="mb-0 fs-3">Antar-Jemput</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Antar-Jemput</li>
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

            <div class="row g-4">
              <div class="col-lg-7">
                <div class="card card-primary card-outline">
                  <div class="card-body p-4 p-md-5">
                    <span class="badge text-bg-light border mb-3">
                      <i class="bi bi-truck me-1" aria-hidden="true"></i>Layanan Pickup &amp; Delivery
                    </span>
                    <h2 class="fs-3 fw-bold mb-3">Laundry beres tanpa harus keluar rumah</h2>
                    <p class="text-muted mb-4" style="line-height: 1.75;">
                      Jadwalkan penjemputan dan pengantaran laundry Anda lewat WhatsApp Admin.
                      Tim Laundry 56 akan menjemput cucian ke alamat Anda dan mengantarkannya kembali
                      setelah selesai diproses.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                      <a
                        class="btn btn-success btn-lg"
                        href="<?= e($waLink) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                      >
                        <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>Chat Admin via WhatsApp
                      </a>
                      <a class="btn btn-outline-primary btn-lg" href="pesanan.php">
                        <i class="bi bi-bag-check me-2" aria-hidden="true"></i>Lihat Pesanan Saya
                      </a>
                    </div>

                    <p class="small text-muted mb-0">
                      <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                      Nomor admin: <span class="fw-semibold"><?= e($adminWaDisplay) ?></span>.
                      Pesan WhatsApp akan berisi nama dan alamat Anda agar proses lebih cepat.
                    </p>
                  </div>
                </div>
              </div>

              <div class="col-lg-5">
                <div class="card h-100">
                  <div class="card-header">
                    <h3 class="card-title mb-0"><i class="bi bi-list-check me-1"></i>Cara menggunakan layanan</h3>
                  </div>
                  <div class="card-body">
                    <ol class="mb-0 ps-3" style="line-height: 1.9;">
                      <li>Klik tombol <strong>Chat Admin via WhatsApp</strong>.</li>
                      <li>Kirim detail alamat, jenis layanan, dan jadwal penjemputan.</li>
                      <li>Admin akan mengonfirmasi dan membuat pesanan Anda.</li>
                      <li>Pantau status pesanan di menu <a href="pesanan.php">Pesanan</a>.</li>
                      <li>Setelah laundry diterima, konfirmasi pesanan selesai di halaman Pesanan.</li>
                    </ol>
                  </div>
                </div>
              </div>
            </div>

            <div class="row g-4 mt-1">
              <div class="col-md-4">
                <div class="card h-100 mb-0">
                  <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-2">
                      <span class="saran-avatar" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
                      <h3 class="fs-6 fw-bold mb-0">Jemput di lokasi Anda</h3>
                    </div>
                    <p class="text-muted small mb-0">Kurir menjemput cucian sesuai alamat dan jadwal yang disepakati.</p>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card h-100 mb-0">
                  <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-2">
                      <span class="saran-avatar" aria-hidden="true"><i class="bi bi-arrow-repeat"></i></span>
                      <h3 class="fs-6 fw-bold mb-0">Proses transparan</h3>
                    </div>
                    <p class="text-muted small mb-0">Status pesanan diperbarui admin dari diterima, diproses, sampai selesai.</p>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card h-100 mb-0">
                  <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-2">
                      <span class="saran-avatar" aria-hidden="true"><i class="bi bi-house-check"></i></span>
                      <h3 class="fs-6 fw-bold mb-0">Diantar kembali</h3>
                    </div>
                    <p class="text-muted small mb-0">Laundry bersih diantar kembali ke alamat Anda sesuai estimasi.</p>
                  </div>
                </div>
              </div>
            </div>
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
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
