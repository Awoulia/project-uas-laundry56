<?php
$namaTampil = $user['nama_lengkap'] ?? ($_SESSION['nama'] ?? 'User');
$emailTampil = $user['email'] ?? ($_SESSION['email'] ?? '');
$fotoTampil = avatar_url($user['foto'] ?? null);
?>
<nav class="app-header navbar navbar-expand bg-body">
        <!--begin::Container-->
        <div class="container-fluid">
          <!--begin::Mobile Navigation Toggle-->
          <div class="app-header-mobile d-flex align-items-center d-lg-none">
            <button
              type="button"
              class="app-sidebar-toggle"
              data-lte-toggle="sidebar"
              aria-controls="navigation"
              aria-expanded="false"
              aria-label="Buka menu navigasi"
            >
              <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <a href="dashboard.php" class="app-header-brand" aria-label="Laundry 56 - Dashboard">
              Laundry 56
            </a>
          </div>
          <!--end::Mobile Navigation Toggle-->
          <!--begin::End Navbar Links-->
          <ul class="navbar-nav ms-auto">
            <!--begin::User Menu Dropdown-->
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <img
                  src="<?= e($fotoTampil) ?>"
                  data-avatar-img
                  class="user-image rounded-circle shadow"
                  alt="Foto profil"
                />
                <span class="d-none d-xl-inline"><?= e($namaTampil) ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <!--begin::User Image-->
                <li class="user-header text-bg-primary">
                  <img
                    src="<?= e($fotoTampil) ?>"
                    data-avatar-img
                    class="rounded-circle shadow"
                    alt="Foto profil"
                  />
                  <p>
                    <?= e($namaTampil) ?>
                    <small><?= e($emailTampil) ?></small>
                  </p>
                </li>
                <!--end::User Image-->
                <!--begin::Menu Footer-->
                <li class="user-footer">
                  <a href="profile.php" class="btn btn-outline-secondary">Profile</a>
                  <form action="logout.php" method="post" class="float-end">
                    <button type="submit" class="btn btn-outline-danger">Sign out</button>
                  </form>
                </li>
                <!--end::Menu Footer-->
              </ul>
            </li>
            <!--end::User Menu Dropdown-->
          </ul>
          <!--end::End Navbar Links-->
        </div>
        <!--end::Container-->
      </nav>
      <script>
        (() => {
          const toggle = document.querySelector('.app-header [data-lte-toggle="sidebar"]');
          if (!toggle) return;

          const syncAria = () => {
            toggle.setAttribute('aria-expanded', String(document.body.classList.contains('sidebar-open')));
          };

          new MutationObserver(syncAria).observe(document.body, {
            attributes: true,
            attributeFilter: ['class'],
          });

          document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !document.body.classList.contains('sidebar-open')) return;
            document.querySelector('.sidebar-overlay')?.click();
          });
        })();
      </script>
