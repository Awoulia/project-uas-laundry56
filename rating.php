<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();
$isAdmin = is_admin($user);

// Ringkasan rating.
$summary = ['avg_rating' => 0, 'total' => 0];
$stmt = $conn->query(
    "SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS total FROM tb_rating"
);
if ($row = $stmt->fetch()) {
    $summary = $row;
}

$avgRating = (float) ($summary['avg_rating'] ?? 0);
$totalRating = (int) ($summary['total'] ?? 0);
$avgRounded = (int) round($avgRating);

// Daftar rating & saran.
$stmtEntries = $conn->query(
    "SELECT r.id, r.rating, r.saran, r.is_anonymous, r.feedback, r.created_at, u.nama_lengkap
     FROM tb_rating r
     LEFT JOIN tb_user u ON u.id = r.id_user
     ORDER BY r.created_at DESC, r.id DESC"
);
$entries = $stmtEntries->fetchAll();

if (!function_exists('stars_html')) {
    function stars_html(int $nilai): string
    {
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            $html .= '<i class="bi ' . ($i <= $nilai ? 'bi-star-fill' : 'bi-star') . '" aria-hidden="true"></i>';
        }
        return $html;
    }
}
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Rating</title>

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Rating" />
    <meta
      name="description"
      content="Berikan rating dan saran untuk Laundry 56. Saran dapat dikirim secara anonim dan mendapat feedback dari admin."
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
                <h1 class="mb-0 fs-3">Rating</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Rating</li>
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
              <!--begin::Kolom kiri: ringkasan & form-->
              <div class="col-lg-4">
                <div class="card card-primary card-outline">
                  <div class="card-body text-center py-4">
                    <p class="text-muted small mb-2 text-uppercase fw-semibold">Rata-rata rating</p>
                    <div class="rating-score">
                      <?= e(number_format($avgRating, 1, ',', '.')) ?><span class="fs-5 text-muted"> / 5</span>
                    </div>
                    <div class="rating-stars fs-4 text-warning mt-2">
                      <?= stars_html($avgRounded) ?>
                    </div>
                    <p class="text-muted small mt-3 mb-0">
                      <i class="bi bi-chat-square-text me-1"></i><?= $totalRating ?> rating telah dikirim
                    </p>
                  </div>
                </div>

                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-star me-1"></i>Beri Rating &amp; Saran</h3>
                  </div>
                  <form action="action_rating.php" method="post">
                    <input type="hidden" name="action" value="submit_rating" />
                    <div class="card-body">
                      <fieldset class="mb-3">
                        <legend class="form-label fs-6 mb-2">Rating Anda</legend>
                        <div class="rating-picker" role="radiogroup" aria-label="Pilih rating 1 sampai 5 bintang">
                          <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input
                              class="visually-hidden rating-input"
                              type="radio"
                              name="rating"
                              id="rating-<?= $i ?>"
                              value="<?= $i ?>"
                              required
                            />
                            <label for="rating-<?= $i ?>" title="<?= $i ?> bintang" aria-label="<?= $i ?> bintang">
                              <i class="bi bi-star-fill" aria-hidden="true"></i>
                            </label>
                          <?php endfor; ?>
                        </div>
                        <div class="form-text">Pilih 1 sampai 5 bintang.</div>
                      </fieldset>

                      <div class="mb-3">
                        <label for="saran" class="form-label">Saran <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea
                          id="saran"
                          name="saran"
                          class="form-control"
                          rows="4"
                          maxlength="500"
                          placeholder="Ceritakan pengalaman Anda atau berikan saran untuk Laundry 56…"
                        ></textarea>
                        <div class="form-text">Maksimal 500 karakter.</div>
                      </div>

                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="anonim" id="anonim" value="1" />
                        <label class="form-check-label" for="anonim">Kirim sebagai anonim</label>
                      </div>
                      <div class="form-text">Nama Anda tidak akan ditampilkan di kotak saran.</div>
                    </div>
                    <div class="card-footer">
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i>Kirim Rating
                      </button>
                    </div>
                  </form>
                </div>
              </div>
              <!--end::Kolom kiri-->

              <!--begin::Kolom kanan: kotak saran-->
              <div class="col-lg-8">
                <div class="card">
                  <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0"><i class="bi bi-chat-square-text me-1"></i>Kotak Saran</h3>
                    <span class="badge text-bg-secondary"><?= count($entries) ?> saran</span>
                  </div>
                  <div class="card-body">
                    <?php if (!$entries): ?>
                      <div class="alert alert-info mb-0" role="status">
                        <i class="bi bi-info-circle me-1"></i>
                        Belum ada rating atau saran. Jadi yang pertama memberikan masukan!
                      </div>
                    <?php else: ?>
                      <div class="rating-entries">
                        <?php foreach ($entries as $entry): ?>
                          <?php
                            $namaTampil = ((int) $entry['is_anonymous'] === 1)
                                ? 'Anonim'
                                : ($entry['nama_lengkap'] ?? 'User');
                            $tanggal = date('d M Y, H:i', strtotime($entry['created_at']));
                            $adaFeedback = trim((string) ($entry['feedback'] ?? '')) !== '';
                          ?>
                          <article class="saran-item">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                              <div class="d-flex align-items-center gap-2">
                                <span class="saran-avatar" aria-hidden="true">
                                  <i class="bi <?= ((int) $entry['is_anonymous'] === 1) ? 'bi-question-circle' : 'bi-person' ?>"></i>
                                </span>
                                <div>
                                  <div class="fw-semibold"><?= e($namaTampil) ?></div>
                                  <div class="text-muted small"><?= e($tanggal) ?></div>
                                </div>
                              </div>
                              <div class="rating-stars text-warning" aria-label="<?= (int) $entry['rating'] ?> dari 5 bintang">
                                <?= stars_html((int) $entry['rating']) ?>
                              </div>
                            </div>

                            <?php if (trim((string) ($entry['saran'] ?? '')) !== ''): ?>
                              <p class="saran-text mb-0"><?= e($entry['saran']) ?></p>
                            <?php else: ?>
                              <p class="saran-text text-muted fst-italic mb-0">Tidak ada saran tertulis.</p>
                            <?php endif; ?>

                            <?php if ($adaFeedback): ?>
                              <div class="feedback-box">
                                <div class="feedback-label"><i class="bi bi-reply me-1"></i>Feedback Admin</div>
                                <p class="mb-0"><?= e($entry['feedback']) ?></p>
                              </div>
                            <?php endif; ?>

                            <?php if ($isAdmin): ?>
                              <form action="action_rating.php" method="post" class="feedback-form mt-3">
                                <input type="hidden" name="action" value="add_feedback" />
                                <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>" />
                                <label class="form-label small mb-1" for="feedback-<?= (int) $entry['id'] ?>">
                                  <?= $adaFeedback ? 'Ubah feedback' : 'Berikan feedback' ?>
                                </label>
                                <textarea
                                  id="feedback-<?= (int) $entry['id'] ?>"
                                  name="feedback"
                                  class="form-control form-control-sm"
                                  rows="2"
                                  maxlength="1000"
                                  required
                                ><?= $adaFeedback ? e($entry['feedback']) : '' ?></textarea>
                                <button type="submit" class="btn btn-sm btn-primary mt-2">
                                  <i class="bi bi-check2 me-1"></i><?= $adaFeedback ? 'Simpan Feedback' : 'Kirim Feedback' ?>
                                </button>
                              </form>
                            <?php endif; ?>
                          </article>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <!--end::Kolom kanan-->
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
            scrollbars: {
              theme: 'os-theme-light',
              autoHide: 'leave',
              clickScroll: true,
            },
          });
        }
      });
    </script>
    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
