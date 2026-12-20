<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$flash = render_flash();
$isAdmin = is_admin($user);
$userId = (int) $user['id'];

function status_badge(string $status): string
{
    $map = [
        'diterima' => ['label' => 'Diterima', 'class' => 'text-bg-warning'],
        'diproses' => ['label' => 'Sedang Diproses', 'class' => 'text-bg-primary'],
        'selesai' => ['label' => 'Selesai', 'class' => 'text-bg-success'],
    ];
    $s = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'text-bg-secondary'];
    return '<span class="badge ' . $s['class'] . '">' . e($s['label']) . '</span>';
}

function fmt_tanggal(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }
    return date('d M Y, H:i', $ts);
}

/**
 * Bangun URL halaman Pesanan sambil mempertahankan filter yang sedang aktif.
 */
function pesanan_url(array $override = []): string
{
    $params = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'status' => (string) ($_GET['status'] ?? ''),
        'urut' => (string) ($_GET['urut'] ?? ''),
        'page' => (string) ($_GET['page'] ?? ''),
    ];

    foreach ($override as $key => $value) {
        $params[$key] = (string) $value;
    }

    if (($params['urut'] ?? '') === 'terbaru') {
        unset($params['urut']);
    }
    if (($params['page'] ?? '') === '1') {
        unset($params['page']);
    }

    $params = array_filter($params, static fn($value) => $value !== '');
    return 'pesanan.php' . ($params ? '?' . http_build_query($params) : '');
}

// Ringkasan jumlah pesanan.
$counts = ['total' => 0, 'diterima' => 0, 'diproses' => 0, 'selesai' => 0];
$sqlCount = "SELECT
    COUNT(*) AS total,
    COUNT(*) FILTER (WHERE status = 'diterima') AS diterima,
    COUNT(*) FILTER (WHERE status = 'diproses') AS diproses,
    COUNT(*) FILTER (WHERE status = 'selesai') AS selesai
    FROM tb_pesanan";
if ($isAdmin) {
    $stmt = $conn->query($sqlCount);
} else {
    $stmt = $conn->prepare($sqlCount . " WHERE id_user = :id_user");
    $stmt->execute(['id_user' => $userId]);
}
if ($row = $stmt->fetch()) {
    $counts['total'] = (int) ($row['total'] ?? 0);
    $counts['diterima'] = (int) ($row['diterima'] ?? 0);
    $counts['diproses'] = (int) ($row['diproses'] ?? 0);
    $counts['selesai'] = (int) ($row['selesai'] ?? 0);
}

// Parameter pencarian, filter, urutan, dan halaman.
$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$urut = (string) ($_GET['urut'] ?? 'terbaru');
$perPage = 5;
$page = max(1, (int) ($_GET['page'] ?? 1));

if (!in_array($statusFilter, ['', 'diterima', 'diproses', 'selesai'], true)) {
    $statusFilter = '';
}
if (!in_array($urut, ['terbaru', 'terlama', 'harga_tinggi', 'harga_rendah'], true)) {
    $urut = 'terbaru';
}

// Susun kondisi filter dengan prepared statement.
$kondisi = [];
$paramsFilter = [];
if (!$isAdmin) {
    $kondisi[] = 'p.id_user = :id_user';
    $paramsFilter['id_user'] = $userId;
}
if ($statusFilter !== '') {
    $kondisi[] = 'p.status = :status';
    $paramsFilter['status'] = $statusFilter;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $kondisi[] = '(p.kode_pesanan ILIKE :q1 OR p.item_pesanan ILIKE :q2 OR p.catatan ILIKE :q3 OR u.nama_lengkap ILIKE :q4 OR u.email ILIKE :q5 OR o.nama_outlet ILIKE :q6)';
    for ($i = 1; $i <= 6; $i++) {
        $paramsFilter['q' . $i] = $like;
    }
}
$whereSql = $kondisi ? ' WHERE ' . implode(' AND ', $kondisi) : '';

// Hitung total pesanan sesuai filter (untuk pagination).
$totalFilter = 0;
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM tb_pesanan p
     LEFT JOIN tb_user u ON u.id = p.id_user
     LEFT JOIN tb_outlet o ON o.id = p.id_outlet" . $whereSql
);
$stmt->execute($paramsFilter);
if ($row = $stmt->fetch()) {
    $totalFilter = (int) ($row['total'] ?? 0);
}

$totalPages = max(1, (int) ceil($totalFilter / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$orderSql = match ($urut) {
    'terlama' => 'p.created_at ASC, p.id ASC',
    'harga_tinggi' => 'p.jumlah_harga DESC, p.id DESC',
    'harga_rendah' => 'p.jumlah_harga ASC, p.id ASC',
    default => "CASE p.status WHEN 'diterima' THEN 1 WHEN 'diproses' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END, p.created_at DESC, p.id DESC",
};

// Daftar pesanan sesuai filter + halaman aktif.
$stmt = $conn->prepare(
    "SELECT p.*, u.nama_lengkap, u.email, u.no_telp, u.alamat, o.nama_outlet, o.kota AS outlet_kota
     FROM tb_pesanan p
     LEFT JOIN tb_user u ON u.id = p.id_user
     LEFT JOIN tb_outlet o ON o.id = p.id_outlet" . $whereSql . "
     ORDER BY " . $orderSql . "
     LIMIT :limit OFFSET :offset"
);
foreach ($paramsFilter as $namaParam => $nilaiParam) {
    $stmt->bindValue(
        ':' . $namaParam,
        $nilaiParam,
        $namaParam === 'id_user' ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

// Ambil rincian item (layanan + kilo/jumlah) untuk pesanan yang tampil di halaman ini.
$orderItems = [];
if ($orders) {
    $orderIds = array_map(static fn(array $o): int => (int) $o['id'], $orders);
    $placeholders = [];
    $paramItems = [];
    foreach ($orderIds as $index => $orderId) {
        $namaParam = 'order' . $index;
        $placeholders[] = ':' . $namaParam;
        $paramItems[$namaParam] = $orderId;
    }
    $stmtItems = $conn->prepare(
        "SELECT * FROM tb_pesanan_item WHERE id_pesanan IN (" . implode(',', $placeholders) . ") ORDER BY id ASC"
    );
    $stmtItems->execute($paramItems);
    while ($itemRow = $stmtItems->fetch()) {
        $orderItems[(int) $itemRow['id_pesanan']][] = $itemRow;
    }
}

$adaFilter = $q !== '' || $statusFilter !== '' || $urut !== 'terbaru';
$mulai = $totalFilter > 0 ? $offset + 1 : 0;
$akhir = min($offset + $perPage, $totalFilter);

// Jendela nomor halaman (maksimal 5 nomor + elipsis).
$nomorHalaman = [];
$mulaiHalaman = max(1, $page - 2);
$akhirHalaman = min($totalPages, $page + 2);
if ($mulaiHalaman > 1) {
    $nomorHalaman[] = 1;
    if ($mulaiHalaman > 2) {
        $nomorHalaman[] = '...';
    }
}
for ($i = $mulaiHalaman; $i <= $akhirHalaman; $i++) {
    $nomorHalaman[] = $i;
}
if ($akhirHalaman < $totalPages) {
    if ($akhirHalaman < $totalPages - 1) {
        $nomorHalaman[] = '...';
    }
    $nomorHalaman[] = $totalPages;
}

// Daftar user + outlet untuk form buat pesanan (admin).
$customers = [];
$outlets = [];
$layananOptions = [];
$layananPerKota = [];
if ($isAdmin) {
    $resUsers = $conn->query("SELECT id, nama_lengkap, email FROM tb_user ORDER BY nama_lengkap ASC");
    $customers = $resUsers->fetchAll();

    // Outlet aktif; kota outlet menentukan layanan & harga yang tersedia.
    $resOutlets = $conn->query(
        "SELECT id, nama_outlet, kota FROM tb_outlet WHERE is_active = TRUE ORDER BY kota ASC, nama_outlet ASC"
    );
    while ($row = $resOutlets->fetch()) {
        $row['id'] = (int) $row['id'];
        $outlets[] = $row;
    }

    // Pilihan layanan untuk form item pesanan (kiloan/satuan).
    $stmtLayanan = $conn->query(
        "SELECT id, kota, jenis, nama_layanan, harga, satuan
         FROM tb_harga
         WHERE is_active = TRUE
         ORDER BY kota ASC, CASE jenis WHEN 'Kiloan' THEN 0 WHEN 'Satuan' THEN 1 ELSE 2 END, nama_layanan ASC"
    );
    while ($row = $stmtLayanan->fetch()) {
        $row['id'] = (int) $row['id'];
        $row['harga'] = (int) $row['harga'];
        $layananOptions[] = $row;

        // Data untuk dropdown item dinamis di form Buat Pesanan Baru (difilter per kota outlet).
        $layananPerKota[(string) $row['kota']][] = [
            'id' => (int) $row['id'],
            'nama_layanan' => (string) $row['nama_layanan'],
            'harga' => (int) $row['harga'],
            'satuan' => (string) $row['satuan'],
            'jenis' => (string) $row['jenis'],
        ];
    }
}
?>
<!doctype html>
<html lang="id" data-bs-theme="light" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laundry 56 | Pesanan</title>

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#eef3f8" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Laundry 56 | Pesanan" />
    <meta
      name="description"
      content="Pantau status pesanan laundry Anda: diterima, sedang diproses, hingga selesai."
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
                <h1 class="mb-0 fs-3">Pesanan</h1>
              </div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pesanan</li>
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

            <!--begin::Ringkasan-->
            <div class="row g-3 mb-4">
              <div class="col-6 col-lg-3">
                <div class="small-box text-bg-primary mb-0">
                  <div class="inner">
                    <h3><?= $counts['total'] ?></h3>
                    <p>Total Pesanan</p>
                  </div>
                  <i class="bi bi-bag-check small-box-icon" aria-hidden="true" style="font-size:3rem;position:absolute;right:12px;top:12px;opacity:.25;"></i>
                </div>
              </div>
              <div class="col-6 col-lg-3">
                <div class="small-box text-bg-warning mb-0">
                  <div class="inner">
                    <h3><?= $counts['diterima'] ?></h3>
                    <p>Diterima</p>
                  </div>
                  <i class="bi bi-inbox small-box-icon" aria-hidden="true" style="font-size:3rem;position:absolute;right:12px;top:12px;opacity:.25;"></i>
                </div>
              </div>
              <div class="col-6 col-lg-3">
                <div class="small-box text-bg-info mb-0">
                  <div class="inner">
                    <h3><?= $counts['diproses'] ?></h3>
                    <p>Sedang Diproses</p>
                  </div>
                  <i class="bi bi-arrow-repeat small-box-icon" aria-hidden="true" style="font-size:3rem;position:absolute;right:12px;top:12px;opacity:.25;"></i>
                </div>
              </div>
              <div class="col-6 col-lg-3">
                <div class="small-box text-bg-success mb-0">
                  <div class="inner">
                    <h3><?= $counts['selesai'] ?></h3>
                    <p>Selesai</p>
                  </div>
                  <i class="bi bi-check2-circle small-box-icon" aria-hidden="true" style="font-size:3rem;position:absolute;right:12px;top:12px;opacity:.25;"></i>
                </div>
              </div>
            </div>
            <!--end::Ringkasan-->

            <?php if ($isAdmin): ?>
              <!--begin::Form buat pesanan (admin)-->
              <div class="card mb-4">
                <div class="card-header">
                  <h3 class="card-title mb-0"><i class="bi bi-plus-circle me-1"></i>Buat Pesanan Baru</h3>
                </div>
                <form action="action_pesanan.php" method="post" id="form-buat-pesanan" autocomplete="off">
                  <input type="hidden" name="action" value="create" />
                  <div class="card-body">
                    <div class="row g-3">
                      <div class="col-md-4">
                        <label for="id_user" class="form-label">Pelanggan</label>
                        <select id="id_user" name="id_user" class="form-select" required>
                          <option value="">-- Pilih pelanggan --</option>
                          <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                              <?= e($c['nama_lengkap']) ?> (<?= e($c['email']) ?>)
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="col-md-5">
                        <label for="id_outlet" class="form-label">Outlet</label>
                        <select id="id_outlet" name="id_outlet" class="form-select" required>
                          <option value="">-- Pilih outlet --</option>
                          <?php foreach ($outlets as $o): ?>
                            <option value="<?= (int) $o['id'] ?>" data-kota="<?= e($o['kota']) ?>">
                              <?= e($o['nama_outlet']) ?> &mdash; <?= e($o['kota']) ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="outlet-kota-info">
                          Pilih outlet untuk menampilkan layanan sesuai kotanya.
                        </div>
                      </div>
                      <div class="col-md-3">
                        <label for="status_awal" class="form-label">Status Awal</label>
                        <select id="status_awal" name="status" class="form-select">
                          <option value="diterima">Diterima</option>
                          <option value="diproses">Sedang Diproses</option>
                        </select>
                      </div>
                      <div class="col-12">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                          <label class="form-label mb-0">Item Pesanan</label>
                          <button type="button" class="btn btn-sm btn-outline-primary" id="add-order-item">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Pesanan Lain
                          </button>
                        </div>
                        <div id="order-items" class="d-grid gap-2">
                          <div class="order-item-row" data-order-item-row>
                            <div class="row g-2 align-items-start">
                              <div class="col-lg-6">
                                <label class="form-label small mb-1" for="layanan-0">Item Pesanan</label>
                                <select
                                  id="layanan-0"
                                  name="layanan_id[]"
                                  class="form-select order-service-select"
                                  required
                                  disabled
                                >
                                  <option value="">-- Pilih outlet dulu --</option>
                                </select>
                                <div class="form-text order-unit-price" data-unit-price></div>
                              </div>
                              <div class="col-6 col-lg-3">
                                <label class="form-label small mb-1" for="jumlah-0">Kilo / Jumlah</label>
                                <div class="input-group">
                                  <input
                                    type="number"
                                    id="jumlah-0"
                                    name="jumlah[]"
                                    class="form-control order-qty"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="Kilo"
                                    required
                                  />
                                  <span class="input-group-text order-unit" data-unit>kg</span>
                                </div>
                              </div>
                              <div class="col-6 col-lg-2">
                                <label class="form-label small mb-1">Subtotal</label>
                                <div class="order-row-subtotal" data-row-subtotal>Rp 0</div>
                              </div>
                              <div class="col-lg-1 d-flex align-items-lg-end">
                                <button
                                  type="button"
                                  class="btn btn-outline-danger btn-sm w-100 order-remove"
                                  data-remove-row
                                  aria-label="Hapus item pesanan"
                                  title="Hapus item pesanan"
                                >
                                  <i class="bi bi-trash"></i>
                                </button>
                              </div>
                            </div>
                          </div>
                        </div>
                        <div class="form-text mt-2">
                          Pilih outlet terlebih dahulu; daftar item hanya berisi layanan dari kota outlet
                          tersebut. Lalu isi kilo (kg) atau jumlah (pcs). Harga dihitung otomatis dari
                          harga layanan &times; jumlah. Gunakan <strong>Tambah Pesanan Lain</strong>
                          untuk menambah item opsional sebanyak yang diperlukan.
                        </div>
                      </div>
                      <div class="col-12">
                        <div class="order-total-box d-flex flex-wrap justify-content-between align-items-center gap-2">
                          <span class="fw-semibold"><i class="bi bi-calculator me-1"></i>Total Harga</span>
                          <span class="fs-5 fw-bold text-primary" id="order-total">Rp 0</span>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <label for="estimasi_jemput" class="form-label">Estimasi Penjemputan</label>
                        <input
                          type="text"
                          id="estimasi_jemput"
                          name="estimasi_jemput"
                          class="form-control"
                          maxlength="100"
                          placeholder="Contoh: 20 Des 2026, 09:00 - 10:00"
                        />
                      </div>
                      <div class="col-md-6">
                        <label for="estimasi_antar" class="form-label">Estimasi Pengantaran</label>
                        <input
                          type="text"
                          id="estimasi_antar"
                          name="estimasi_antar"
                          class="form-control"
                          maxlength="100"
                          placeholder="Contoh: 22 Des 2026, 15:00 - 17:00"
                        />
                      </div>
                      <div class="col-12">
                        <label for="catatan" class="form-label">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea
                          id="catatan"
                          name="catatan"
                          class="form-control"
                          rows="2"
                          maxlength="1000"
                          placeholder="Catatan tambahan untuk pesanan ini"
                        ></textarea>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                      <i class="bi bi-plus-lg me-1"></i>Buat Pesanan
                    </button>
                  </div>
                </form>
                <template id="order-item-template">
                  <div class="order-item-row" data-order-item-row>
                    <div class="row g-2 align-items-start">
                      <div class="col-lg-6">
                        <label class="form-label small mb-1" for="layanan-__INDEX__">Item Pesanan</label>
                        <select
                          id="layanan-__INDEX__"
                          name="layanan_id[]"
                          class="form-select order-service-select"
                          disabled
                        >
                          <option value="">-- Pilih outlet dulu --</option>
                        </select>
                        <div class="form-text order-unit-price" data-unit-price></div>
                      </div>
                      <div class="col-6 col-lg-3">
                        <label class="form-label small mb-1" for="jumlah-__INDEX__">Kilo / Jumlah</label>
                        <div class="input-group">
                          <input
                            type="number"
                            id="jumlah-__INDEX__"
                            name="jumlah[]"
                            class="form-control order-qty"
                            min="0.01"
                            step="0.01"
                            placeholder="Kilo"
                          />
                          <span class="input-group-text order-unit" data-unit>kg</span>
                        </div>
                      </div>
                      <div class="col-6 col-lg-2">
                        <label class="form-label small mb-1">Subtotal</label>
                        <div class="order-row-subtotal" data-row-subtotal>Rp 0</div>
                      </div>
                      <div class="col-lg-1 d-flex align-items-lg-end">
                        <button
                          type="button"
                          class="btn btn-outline-danger btn-sm w-100 order-remove"
                          data-remove-row
                          aria-label="Hapus item pesanan"
                          title="Hapus item pesanan"
                        >
                          <i class="bi bi-trash"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </template>
              </div>
              <!--end::Form buat pesanan (admin)-->
            <?php endif; ?>

            <!--begin::Daftar pesanan-->
            <div class="card">
              <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h3 class="card-title mb-0">
                  <i class="bi bi-list-ul me-1"></i><?= $isAdmin ? 'Daftar Semua Pesanan' : 'Pesanan Saya' ?>
                </h3>
                <span class="badge text-bg-secondary">
                  <?= $totalFilter ?> pesanan<?= $adaFilter ? ' (difilter)' : '' ?>
                </span>
              </div>
              <div class="card-body">
                <form class="order-toolbar" action="pesanan.php" method="get" role="search">
                  <div class="order-toolbar-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input
                      type="search"
                      name="q"
                      value="<?= e($q) ?>"
                      class="form-control"
                      placeholder="Cari kode pesanan, item, atau nama pelanggan"
                      aria-label="Cari pesanan"
                    />
                  </div>
                  <select name="status" class="form-select" aria-label="Filter status pesanan">
                    <option value=""<?= $statusFilter === '' ? ' selected' : '' ?>>Semua status</option>
                    <option value="diterima"<?= $statusFilter === 'diterima' ? ' selected' : '' ?>>Diterima</option>
                    <option value="diproses"<?= $statusFilter === 'diproses' ? ' selected' : '' ?>>Diproses</option>
                    <option value="selesai"<?= $statusFilter === 'selesai' ? ' selected' : '' ?>>Selesai</option>
                  </select>
                  <select name="urut" class="form-select" aria-label="Urutkan pesanan">
                    <option value="terbaru"<?= $urut === 'terbaru' ? ' selected' : '' ?>>Terbaru</option>
                    <option value="terlama"<?= $urut === 'terlama' ? ' selected' : '' ?>>Terlama</option>
                    <option value="harga_tinggi"<?= $urut === 'harga_tinggi' ? ' selected' : '' ?>>Harga tertinggi</option>
                    <option value="harga_rendah"<?= $urut === 'harga_rendah' ? ' selected' : '' ?>>Harga terendah</option>
                  </select>
                  <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                  <?php if ($adaFilter): ?>
                    <a href="pesanan.php" class="btn btn-outline-secondary">Reset</a>
                  <?php endif; ?>
                </form>

                <?php if ($adaFilter): ?>
                  <div class="small text-muted mb-3">
                    <?php if ($totalFilter > 0): ?>
                      Menampilkan <?= $mulai ?>&ndash;<?= $akhir ?> dari <?= $totalFilter ?> pesanan yang cocok.
                    <?php else: ?>
                      Tidak ada pesanan yang cocok dengan pencarian/filter.
                    <?php endif; ?>
                  </div>
                <?php endif; ?>

                <?php if (!$orders): ?>
                  <div class="alert alert-info mb-0" role="status">
                    <i class="bi bi-info-circle me-1"></i>
                    <?php if ($adaFilter): ?>
                      Tidak ada pesanan yang cocok. Coba kata kunci lain atau <a href="pesanan.php" class="alert-link">reset filter</a>.
                    <?php elseif ($isAdmin): ?>
                      Belum ada pesanan. Buat pesanan baru dari form di atas.
                    <?php else: ?>
                      Belum ada pesanan. Hubungi admin lewat menu <a href="antar-jemput.php" class="alert-link">Antar-Jemput</a> untuk membuat pesanan.
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <div class="d-grid gap-3">
                    <?php foreach ($orders as $order): ?>
                      <?php
                        $status = (string) ($order['status'] ?? 'diterima');
                        $userDone = (int) ($order['user_confirm_selesai'] ?? 0) === 1;
                        $adminDone = (int) ($order['admin_confirm_selesai'] ?? 0) === 1;
                        $isOwner = ((int) $order['id_user'] === $userId);

                        $itemsPesanan = $orderItems[(int) $order['id']] ?? [];
                        $legacyLines = [];
                        if ($itemsPesanan) {
                            $generatedLines = [];
                            foreach ($itemsPesanan as $it) {
                                $generatedLines[] = '- ' . ringkasan_baris_item($it);
                            }
                            $storedLines = preg_split('/\R/', (string) ($order['item_pesanan'] ?? '')) ?: [];
                            foreach ($storedLines as $line) {
                                $line = trim((string) $line);
                                if ($line !== '' && !in_array($line, $generatedLines, true)) {
                                    $legacyLines[] = $line;
                                }
                            }
                        }
                      ?>
                      <article class="saran-item" id="order-<?= (int) $order['id'] ?>">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                              <span class="fw-bold"><?= e($order['kode_pesanan']) ?></span>
                              <?= status_badge($status) ?>
                            </div>
                            <div class="text-muted small mt-1">
                              <i class="bi bi-clock me-1"></i>Dibuat: <?= e(fmt_tanggal($order['created_at'])) ?>
                            </div>
                            <?php if ($isAdmin): ?>
                              <div class="text-muted small mt-1">
                                <i class="bi bi-person me-1"></i><?= e($order['nama_lengkap'] ?? 'Pelanggan') ?>
                                <?php if (!empty($order['no_telp'])): ?>
                                  <span class="ms-1">&middot; <?= e($order['no_telp']) ?></span>
                                <?php endif; ?>
                              </div>
                            <?php endif; ?>
                            <div class="text-muted small mt-1">
                              <i class="bi bi-shop me-1"></i>
                              <?php if (!empty($order['nama_outlet'])): ?>
                                <?= e($order['nama_outlet']) ?>
                                <?php if (!empty($order['outlet_kota'])): ?>
                                  <span class="ms-1">&middot; <?= e($order['outlet_kota']) ?></span>
                                <?php endif; ?>
                              <?php else: ?>
                                Tanpa outlet
                              <?php endif; ?>
                            </div>
                          </div>
                          <div class="d-flex flex-column align-items-end gap-2">
                            <div class="fw-bold text-primary fs-5"><?= e(rupiah($order['jumlah_harga'])) ?></div>
                            <a
                              href="invoice.php?id=<?= (int) $order['id'] ?>"
                              class="btn btn-sm btn-outline-secondary"
                              target="_blank"
                              rel="noopener"
                            >
                              <i class="bi bi-printer me-1"></i>Invoice
                            </a>
                          </div>
                        </div>

                        <div class="order-progress mb-3">
                          <?= status_timeline($status) ?>
                          <div class="small text-muted mt-2"><?= e(status_message($status)) ?></div>
                        </div>

                        <div class="row g-2 mb-2">
                          <div class="col-md-12">
                            <div class="small text-muted mb-1">Item Pesanan</div>
                            <?php if ($itemsPesanan): ?>
                              <?php if ($legacyLines): ?>
                                <div class="fw-semibold mb-2" style="white-space: pre-line;"><?= e(implode("\n", $legacyLines)) ?></div>
                              <?php endif; ?>
                              <div class="table-responsive order-item-table-wrap">
                                <table class="table table-sm align-middle mb-0 order-item-table">
                                  <thead>
                                    <tr>
                                      <th scope="col">Layanan</th>
                                      <th scope="col" class="text-end">Jumlah</th>
                                      <th scope="col" class="text-end">Harga Satuan</th>
                                      <th scope="col" class="text-end">Subtotal</th>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    <?php foreach ($itemsPesanan as $it): ?>
                                      <tr>
                                        <td>
                                          <span class="fw-semibold"><?= e($it['nama_layanan']) ?></span>
                                          <span class="text-muted small d-block"><?= e($it['kota'] !== '' ? $it['kota'] : '-') ?></span>
                                        </td>
                                        <td class="text-end text-nowrap"><?= e(format_jumlah_item($it['jumlah'])) ?> <?= e($it['satuan']) ?></td>
                                        <td class="text-end text-nowrap"><?= e(rupiah($it['harga_satuan'])) ?>/<?= e($it['satuan']) ?></td>
                                        <td class="text-end text-nowrap fw-semibold"><?= e(rupiah($it['subtotal'])) ?></td>
                                      </tr>
                                    <?php endforeach; ?>
                                  </tbody>
                                </table>
                              </div>
                            <?php else: ?>
                              <div class="fw-semibold" style="white-space: pre-line;"><?= e($order['item_pesanan']) ?></div>
                            <?php endif; ?>
                          </div>
                          <div class="col-sm-6">
                            <div class="small text-muted mb-1"><i class="bi bi-box-arrow-in-down me-1"></i>Estimasi Penjemputan</div>
                            <div><?= e(($order['estimasi_jemput'] ?? '') !== '' ? $order['estimasi_jemput'] : '-') ?></div>
                          </div>
                          <div class="col-sm-6">
                            <div class="small text-muted mb-1"><i class="bi bi-box-arrow-up me-1"></i>Estimasi Pengantaran</div>
                            <div><?= e(($order['estimasi_antar'] ?? '') !== '' ? $order['estimasi_antar'] : '-') ?></div>
                          </div>
                          <?php if (!empty($order['catatan'])): ?>
                            <div class="col-12">
                              <div class="small text-muted mb-1">Catatan</div>
                              <div style="white-space: pre-line;"><?= e($order['catatan']) ?></div>
                            </div>
                          <?php endif; ?>
                        </div>

                        <?php if ($isAdmin && $status === 'diterima'): ?>
                          <?php
                            // Pesanan ber-outlet hanya boleh ditambah layanan dari kota outlet tersebut.
                            $kotaOutletPesanan = (string) ($order['outlet_kota'] ?? '');
                            $opsiTambahan = $layananOptions;
                            if (($order['id_outlet'] ?? null) !== null && (int) $order['id_outlet'] > 0) {
                                $opsiTambahan = array_values(array_filter(
                                    $layananOptions,
                                    static fn(array $l): bool => (string) $l['kota'] === $kotaOutletPesanan
                                ));
                            }
                          ?>
                          <div class="border rounded-3 p-3 bg-white mt-2">
                            <div class="small fw-semibold mb-2">
                              <i class="bi bi-plus-circle me-1"></i>Tambah Pilihan Pesanan
                            </div>
                            <form action="action_pesanan.php" method="post" class="row g-2 align-items-end order-add-form">
                              <input type="hidden" name="action" value="add_item" />
                              <input type="hidden" name="id" value="<?= (int) $order['id'] ?>" />
                              <div class="col-md-6 col-lg-5">
                                <label class="form-label small mb-1" for="layanan-<?= (int) $order['id'] ?>">Pilih layanan</label>
                                <select
                                  id="layanan-<?= (int) $order['id'] ?>"
                                  name="id_layanan"
                                  class="form-select form-select-sm order-add-service"
                                  required
                                >
                                  <?= render_layanan_options($opsiTambahan) ?>
                                </select>
                              </div>
                              <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label small mb-1" for="tambah-jumlah-<?= (int) $order['id'] ?>">Kilo / Jumlah</label>
                                <div class="input-group input-group-sm">
                                  <input
                                    type="number"
                                    id="tambah-jumlah-<?= (int) $order['id'] ?>"
                                    name="jumlah"
                                    class="form-control order-add-qty"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="Kilo"
                                    required
                                  />
                                  <span class="input-group-text" data-add-unit>kg</span>
                                </div>
                              </div>
                              <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label small mb-1">Subtotal</label>
                                <div class="order-add-subtotal" data-add-subtotal>Rp 0</div>
                              </div>
                              <div class="col-md-6 col-lg-3">
                                <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                                  <i class="bi bi-plus-lg me-1"></i>Tambah Item
                                </button>
                              </div>
                              <div class="col-12">
                                <div class="form-text">
                                  <?php if ($kotaOutletPesanan !== ''): ?>
                                    Hanya layanan kota <strong><?= e($kotaOutletPesanan) ?></strong>
                                    (sesuai outlet pesanan) yang ditampilkan.
                                  <?php endif; ?>
                                  Isi kilo (kg) atau jumlah (pcs); harga otomatis dihitung. Item bisa
                                  ditambahkan lagi selama pesanan belum diproses.
                                </div>
                              </div>
                            </form>
                          </div>
                        <?php endif; ?>

                        <!-- Konfirmasi selesai -->
                        <div class="border rounded-3 p-3 bg-white mt-2">
                          <div class="small fw-semibold mb-2">
                            <i class="bi bi-check2-square me-1"></i>Konfirmasi Selesai
                          </div>
                          <div class="d-flex flex-wrap gap-3 small mb-2">
                            <span class="<?= $userDone ? 'text-success' : 'text-muted' ?>">
                              <i class="bi <?= $userDone ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>Pelanggan
                            </span>
                            <span class="<?= $adminDone ? 'text-success' : 'text-muted' ?>">
                              <i class="bi <?= $adminDone ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>Admin
                            </span>
                          </div>
                          <?php if ($status === 'selesai'): ?>
                            <div class="text-success small fw-semibold">
                              <i class="bi bi-check2-all me-1"></i>Pesanan telah selesai (dikonfirmasi pelanggan &amp; admin).
                            </div>
                          <?php elseif ($status === 'diterima'): ?>
                            <div class="text-muted small">Pesanan akan bisa dikonfirmasi selesai setelah status diproses.</div>
                          <?php else: ?>
                            <div class="text-muted small mb-2">Pesanan selesai jika pelanggan <strong>dan</strong> admin sama-sama mengonfirmasi.</div>
                          <?php endif; ?>

                          <div class="d-flex flex-wrap gap-2 mt-2">
                            <?php if ($isAdmin && $status !== 'selesai'): ?>
                              <?php if ($status !== 'diterima'): ?>
                                <form action="action_pesanan.php" method="post" class="d-inline">
                                  <input type="hidden" name="action" value="set_status" />
                                  <input type="hidden" name="id" value="<?= (int) $order['id'] ?>" />
                                  <input type="hidden" name="status" value="diterima" />
                                  <button type="submit" class="btn btn-sm btn-outline-warning">Tandai Diterima</button>
                                </form>
                              <?php endif; ?>
                              <?php if ($status !== 'diproses'): ?>
                                <form action="action_pesanan.php" method="post" class="d-inline">
                                  <input type="hidden" name="action" value="set_status" />
                                  <input type="hidden" name="id" value="<?= (int) $order['id'] ?>" />
                                  <input type="hidden" name="status" value="diproses" />
                                  <button type="submit" class="btn btn-sm btn-outline-primary">Tandai Diproses</button>
                                </form>
                              <?php endif; ?>
                              <?php if ($status === 'diproses' && !$adminDone): ?>
                                <form action="action_pesanan.php" method="post" class="d-inline">
                                  <input type="hidden" name="action" value="confirm_selesai" />
                                  <input type="hidden" name="id" value="<?= (int) $order['id'] ?>" />
                                  <button type="submit" class="btn btn-sm btn-success">
                                    <i class="bi bi-check2 me-1"></i>Konfirmasi Selesai (Admin)
                                  </button>
                                </form>
                              <?php endif; ?>
                            <?php endif; ?>

                            <?php if (!$isAdmin && $isOwner && $status === 'diproses' && !$userDone): ?>
                              <form action="action_pesanan.php" method="post" class="d-inline">
                                <input type="hidden" name="action" value="confirm_selesai" />
                                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>" />
                                <button type="submit" class="btn btn-sm btn-success">
                                  <i class="bi bi-check2 me-1"></i>Konfirmasi Pesanan Selesai
                                </button>
                              </form>
                            <?php endif; ?>

                            <?php if (!$isAdmin && $isOwner && $status === 'diproses' && $userDone && !$adminDone): ?>
                              <span class="small text-muted align-self-center">Menunggu konfirmasi admin.</span>
                            <?php endif; ?>
                            <?php if ($isAdmin && $status === 'diproses' && $adminDone && !$userDone): ?>
                              <span class="small text-muted align-self-center">Menunggu konfirmasi pelanggan.</span>
                            <?php endif; ?>
                          </div>
                        </div>
                      </article>
                    <?php endforeach; ?>
                  </div>

                  <?php if ($totalPages > 1): ?>
                    <nav class="mt-4" aria-label="Navigasi halaman pesanan">
                      <ul class="pagination pagination-sm justify-content-center mb-0">
                        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                          <a
                            class="page-link"
                            href="<?= e(pesanan_url(['page' => max(1, $page - 1)])) ?>"
                            aria-label="Halaman sebelumnya"
                          ><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                        </li>
                        <?php foreach ($nomorHalaman as $nomor): ?>
                          <?php if ($nomor === '...'): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                          <?php else: ?>
                            <li class="page-item<?= (int) $nomor === $page ? ' active' : '' ?>">
                              <a
                                class="page-link"
                                href="<?= e(pesanan_url(['page' => $nomor])) ?>"
                                <?= (int) $nomor === $page ? 'aria-current="page"' : '' ?>
                              ><?= (int) $nomor ?></a>
                            </li>
                          <?php endif; ?>
                        <?php endforeach; ?>
                        <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
                          <a
                            class="page-link"
                            href="<?= e(pesanan_url(['page' => min($totalPages, $page + 1)])) ?>"
                            aria-label="Halaman berikutnya"
                          ><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                        </li>
                      </ul>
                    </nav>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
            <!--end::Daftar pesanan-->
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
    <?php if ($isAdmin): ?>
      <script type="application/json" id="layanan-kota-data"><?= json_encode(
          $layananPerKota,
          JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
      ) ?></script>
    <?php endif; ?>
    <script src="js/adminlte.js"></script>
    <script src="js/pesanan.js"></script>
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
