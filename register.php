<?php
require __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Kalau sudah login, langsung arahkan ke dashboard.
if (!empty($_SESSION['id_user'])) {
  header("Location: dashboard.php");
  exit;
}

$flash = render_flash();
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Daftar</title>

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#f3f6f2" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Daftar" />
    <meta
      name="description"
      content="Daftar akun baru di Sistem Manajemen Laundry 56 untuk mulai mengelola pesanan laundry Anda."
    />
    <!--end::Primary Meta Tags-->

    <!--begin::Third Party Plugin(Bootstrap Icons)-->
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css" />
    <!--end::Third Party Plugin(Bootstrap Icons)-->

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="adminlte.css" />
    <!--end::Required Plugin(AdminLTE)-->

    <!--begin::Auth Theme-->
    <link rel="stylesheet" href="assets/css/auth.css" />
    <!--end::Auth Theme-->
  </head>
  <!--end::Head-->

  <!--begin::Body-->
  <body class="auth-page">
    <!--begin::Decorative Bubbles-->
    <div class="auth-bubbles" aria-hidden="true">
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
      <span class="auth-bubble"></span>
    </div>
    <!--end::Decorative Bubbles-->

    <main class="auth-shell">
      <div class="auth-card auth-card--wide">
        <!--begin::Brand-->
        <div class="auth-brand">
          <span class="auth-mark" aria-hidden="true">
            <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
              <defs>
                <clipPath id="authDrumClip">
                  <circle cx="16" cy="19" r="5.9" />
                </clipPath>
              </defs>
              <rect x="4" y="3" width="24" height="26" rx="6" stroke="currentColor" stroke-width="2" />
              <path d="M4 10h24" stroke="currentColor" stroke-width="2" />
              <circle cx="8.6" cy="6.5" r="1.1" fill="currentColor" />
              <circle cx="12.2" cy="6.5" r="1.1" fill="currentColor" opacity=".55" />
              <circle cx="16" cy="19" r="7" stroke="currentColor" stroke-width="2" />
              <g clip-path="url(#authDrumClip)">
                <g class="auth-drum">
                  <path
                    d="M8 19c2-2.4 4 2.4 8 0s6 2.4 8 0"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                  />
                </g>
              </g>
            </svg>
          </span>
          <span>
            <span class="auth-brand-name"><b>Laundry</b> 56</span>
            <span class="auth-brand-tag">Sistem Manajemen Laundry</span>
          </span>
        </div>
        <!--end::Brand-->

        <div class="auth-heading">
          <h1>Buat akun baru</h1>
          <p>Daftar untuk mulai mengelola pesanan dan pelanggan laundry Anda.</p>
        </div>

        <?= $flash ?>

        <form action="action_register.php" method="post">
          <div class="auth-grid">
            <div class="auth-field auth-span">
              <label for="registerNama" class="form-label">Nama Lengkap</label>
              <div class="auth-input">
                <i class="bi bi-person" aria-hidden="true"></i>
                <input
                  id="registerNama"
                  name="registerNama"
                  type="text"
                  class="form-control"
                  placeholder="Nama lengkap Anda"
                  autocomplete="name"
                  required
                  autofocus
                />
              </div>
            </div>

            <div class="auth-field auth-span">
              <label for="registerEmail" class="form-label">Email</label>
              <div class="auth-input">
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <input
                  id="registerEmail"
                  name="registerEmail"
                  type="email"
                  class="form-control"
                  placeholder="nama@email.com"
                  autocomplete="email"
                  required
                />
              </div>
            </div>

            <div class="auth-field">
              <label for="registerPassword" class="form-label">Password</label>
              <div class="auth-input auth-input-password">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input
                  id="registerPassword"
                  name="registerPassword"
                  type="password"
                  class="form-control"
                  placeholder="Min. 6 karakter"
                  autocomplete="new-password"
                  minlength="6"
                  required
                />
                <button
                  type="button"
                  class="auth-eye"
                  data-toggle-password
                  data-target="registerPassword"
                  aria-label="Tampilkan password"
                  aria-pressed="false"
                  title="Tampilkan password"
                >
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="auth-field">
              <label for="registerDate" class="form-label">Tanggal Lahir</label>
              <div class="auth-input">
                <i class="bi bi-calendar-event" aria-hidden="true"></i>
                <input
                  id="registerDate"
                  name="registerDate"
                  type="date"
                  class="form-control"
                  autocomplete="bday"
                  required
                />
              </div>
            </div>

            <div class="auth-field">
              <label for="registerTelp" class="form-label">No. Telepon</label>
              <div class="auth-input">
                <i class="bi bi-telephone" aria-hidden="true"></i>
                <input
                  id="registerTelp"
                  name="registerTelp"
                  type="tel"
                  class="form-control"
                  placeholder="08xxxxxxxxxx"
                  inputmode="numeric"
                  pattern="[0-9]{8,16}"
                  maxlength="16"
                  autocomplete="tel"
                  title="8-16 digit angka"
                  required
                />
              </div>
            </div>

            <div class="auth-field">
              <label for="registerAlamat" class="form-label">Alamat</label>
              <div class="auth-input">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <input
                  id="registerAlamat"
                  name="registerAlamat"
                  type="text"
                  class="form-control"
                  placeholder="Alamat lengkap"
                  autocomplete="street-address"
                  required
                />
              </div>
            </div>
          </div>

          <button type="submit" class="auth-submit mt-2">
            Daftar Sekarang
            <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </button>
        </form>

        <p class="auth-alt">
          Sudah punya akun? <a href="index.php">Masuk di sini</a>
        </p>
      </div>

      <p class="auth-foot">&copy; <?= date('Y') ?> Laundry 56 &middot; </p>
    </main>

    <!--begin::Required Plugin(Bootstrap 5 + Popper)-->
    <script src="js/vendor/bootstrap.bundle.min.js"></script>
    <!--end::Required Plugin(Bootstrap 5 + Popper)--><!--begin::Required Plugin(AdminLTE)-->
    <script src="js/adminlte.js"></script>
    <!--end::Required Plugin(AdminLTE)--><!--begin::Password Toggle-->
    <script src="js/password-toggle.js"></script>
    <!--end::Password Toggle-->
  </body>
  <!--end::Body-->
</html>
