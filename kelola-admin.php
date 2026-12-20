<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);

// Hanya admin utama (admin@gmail.com) yang boleh menambah admin baru.
if (!is_super_admin($user)) {
    set_flash('danger', 'Hanya admin utama yang dapat menambah admin baru.');
    header("Location: dashboard.php");
    exit;
}

$flash = render_flash();

// Daftar akun admin yang sudah ada.
$stmt = $conn->query(
    "SELECT id, nama_lengkap, email, foto, role, is_super_admin
     FROM tb_user
     WHERE role = 'admin'
     ORDER BY is_super_admin DESC, nama_lengkap ASC"
);
$admins = $stmt->fetchAll();
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Kelola Admin</title>

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Kelola Admin" />
    <meta
      name="description"
      content="Kelola akun admin Laundry 56. Hanya admin utama yang dapat menambahkan admin baru."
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
                <h1 class="mb-0 fs-3">Kelola Admin</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Kelola Admin</li>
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

            <div class="row">
              <!--begin::Form Tambah Admin-->
              <div class="col-lg-7">
                <div class="card card-primary card-outline">
                  <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-person-plus me-1"></i>Tambah Admin Baru</h3>
                  </div>
                  <form action="action_admin.php" method="post" autocomplete="off">
                    <input type="hidden" name="action" value="create_admin" />
                    <div class="card-body">
                      <p class="text-muted small">
                        Admin baru mendapat hak akses yang sama seperti admin utama, tetapi tidak dapat
                        menambahkan admin lain.
                      </p>
                      <div class="mb-3">
                        <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                        <input
                          type="text"
                          id="nama_lengkap"
                          name="nama_lengkap"
                          class="form-control"
                          maxlength="100"
                          required
                        />
                      </div>
                      <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control" required />
                      </div>
                      <div class="row">
                        <div class="col-md-6 mb-3">
                          <label for="password" class="form-label">Password</label>
                          <div class="input-group">
                            <input
                              type="password"
                              id="password"
                              name="password"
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
                              data-target="password"
                              aria-label="Tampilkan password"
                              aria-pressed="false"
                              title="Tampilkan password"
                            >
                              <i class="bi bi-eye"></i>
                            </button>
                          </div>
                        </div>
                        <div class="col-md-6 mb-3">
                          <label for="confirm_password" class="form-label">Konfirmasi Password</label>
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
                              aria-label="Tampilkan konfirmasi password"
                              aria-pressed="false"
                              title="Tampilkan konfirmasi password"
                            >
                              <i class="bi bi-eye"></i>
                            </button>
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-md-6 mb-3">
                          <label for="tgl_lahir" class="form-label">Tanggal Lahir</label>
                          <input type="date" id="tgl_lahir" name="tgl_lahir" class="form-control" required />
                        </div>
                        <div class="col-md-6 mb-3">
                          <label for="no_telp" class="form-label">No. Telepon</label>
                          <input
                            type="text"
                            id="no_telp"
                            name="no_telp"
                            class="form-control"
                            inputmode="numeric"
                            pattern="[0-9]{8,16}"
                            title="8-16 digit angka"
                            required
                          />
                        </div>
                      </div>
                      <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea id="alamat" name="alamat" class="form-control" rows="3" required></textarea>
                      </div>
                    </div>
                    <div class="card-footer">
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-person-plus me-1"></i>Tambah Admin
                      </button>
                    </div>
                  </form>
                </div>
              </div>
              <!--end::Form Tambah Admin-->

              <!--begin::Daftar Admin-->
              <div class="col-lg-5">
                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-people me-1"></i>Daftar Admin</h3>
                  </div>
                  <div class="card-body p-0">
                    <div class="table-responsive">
                      <table class="table table-striped mb-0">
                        <thead>
                          <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Email</th>
                            <th scope="col">Peran</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php if (!$admins): ?>
                          <tr>
                            <td colspan="3" class="text-center text-muted py-3">Belum ada admin.</td>
                          </tr>
                          <?php endif; ?>
                          <?php foreach ($admins as $admin): ?>
                          <tr>
                            <td>
                              <span class="d-inline-flex align-items-center gap-2">
                                <img
                                  src="<?= e(avatar_url($admin['foto'] ?? null)) ?>"
                                  alt="Avatar <?= e($admin['nama_lengkap']) ?>"
                                  class="rounded-circle"
                                  width="30"
                                  height="30"
                                />
                                <span class="fw-semibold"><?= e($admin['nama_lengkap']) ?></span>
                              </span>
                            </td>
                            <td><?= e($admin['email']) ?></td>
                            <td>
                              <?php if ((int) $admin['is_super_admin'] === 1): ?>
                              <span class="badge text-bg-primary">Admin Utama</span>
                              <?php else: ?>
                              <span class="badge text-bg-secondary">Admin</span>
                              <?php endif; ?>
                            </td>
                          </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
              <!--end::Daftar Admin-->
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
    <script src="js/vendor/bootstrap.bundle.min.js"></script>
    <script src="js/adminlte.js"></script>
    <script src="js/password-toggle.js"></script>
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
