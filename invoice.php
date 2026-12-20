<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

$user = current_user($conn);
$isAdmin = is_admin($user);
$id = (int) ($_GET['id'] ?? 0);

$order = null;
if ($id > 0) {
    $stmt = $conn->prepare(
        "SELECT p.*, u.nama_lengkap, u.email, u.no_telp, u.alamat, o.nama_outlet, o.kota AS outlet_kota
         FROM tb_pesanan p
         LEFT JOIN tb_user u ON u.id = p.id_user
         LEFT JOIN tb_outlet o ON o.id = p.id_outlet
         WHERE p.id = :id LIMIT 1"
    );
    $stmt->execute(['id' => $id]);
    if ($row = $stmt->fetch()) {
        $order = $row;
    }
}

// Hanya admin atau pemilik pesanan yang boleh melihat invoice.
$bolehAkses = $order && ($isAdmin || (int) $order['id_user'] === (int) $user['id']);

if (!$bolehAkses) {
    http_response_code(404);
    ?>
    <!doctype html>
    <html lang="id">
      <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Invoice tidak ditemukan | Laundry 56</title>
        <style>
          body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #eef3f8; color: #33404d; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; padding: 24px; }
          .box { max-width: 420px; background: #fff; border-radius: 16px; padding: 32px; text-align: center; box-shadow: 0 12px 30px rgba(35, 55, 80, 0.08); }
          h1 { margin: 0 0 8px; font-size: 1.2rem; }
          p { margin: 0 0 20px; color: #6a7683; font-size: 0.9rem; line-height: 1.5; }
          a { display: inline-block; padding: 10px 18px; border-radius: 10px; background: #4f78a3; color: #fff; text-decoration: none; font-weight: 600; font-size: 0.88rem; }
        </style>
      </head>
      <body>
        <div class="box">
          <h1>Invoice tidak ditemukan</h1>
          <p>Pesanan tidak ada atau kamu tidak punya akses untuk melihat invoice ini.</p>
          <a href="pesanan.php">Kembali ke Pesanan</a>
        </div>
      </body>
    </html>
    <?php
    exit;
}

$status = (string) ($order['status'] ?? 'diterima');
$statusMap = [
    'diterima' => ['label' => 'Diterima', 'class' => 'badge-warning'],
    'diproses' => ['label' => 'Sedang Diproses', 'class' => 'badge-primary'],
    'selesai' => ['label' => 'Selesai', 'class' => 'badge-success'],
];
$statusInfo = $statusMap[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-primary'];

// Ambil rincian item terstruktur (pesanan baru); pesanan lama memakai teks item_pesanan.
$stmtItems = $conn->prepare("SELECT * FROM tb_pesanan_item WHERE id_pesanan = :id ORDER BY id ASC");
$stmtItems->execute(['id' => $id]);
$invoiceItems = $stmtItems->fetchAll();

// Pecah item pesanan per baris untuk ditampilkan sebagai daftar item invoice.
$storedLines = [];
foreach (preg_split('/\R/', (string) $order['item_pesanan']) ?: [] as $baris) {
    $baris = trim(preg_replace('/^\s*[-*•]\s*/u', '', (string) $baris));
    if ($baris !== '') {
        $storedLines[] = $baris;
    }
}

$barisItem = [];
if ($invoiceItems) {
    $generatedLines = [];
    foreach ($invoiceItems as $it) {
        $generatedLines[] = ringkasan_baris_item($it);
    }
    foreach ($storedLines as $baris) {
        if (!in_array($baris, $generatedLines, true)) {
            $barisItem[] = $baris;
        }
    }
} else {
    $barisItem = $storedLines ?: ['-'];
}

$dibuat = strtotime((string) $order['created_at']);
$tanggalInvoice = $dibuat !== false ? date('d M Y, H:i', $dibuat) : '-';
$kodeInvoice = (string) $order['kode_pesanan'];
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Invoice <?= e($kodeInvoice) ?> | Laundry 56</title>
    <meta name="robots" content="noindex" />
    <link rel="stylesheet" href="assets/css/fonts.css" />
    <style>
      :root {
        --ink: #2f3b46;
        --muted: #6a7683;
        --line: #dfe6ea;
        --primary: #4f78a3;
        --soft: #f5f8fb;
      }

      * {
        box-sizing: border-box;
      }

      body {
        margin: 0;
        background: #eef3f8;
        color: var(--ink);
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
        font-size: 14px;
        line-height: 1.5;
      }

      .invoice-page {
        max-width: 820px;
        margin: 0 auto;
        padding: 24px 16px 48px;
      }

      .invoice-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 16px;
      }

      .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 9px 16px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: #fff;
        color: var(--ink);
        font: inherit;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
      }

      .btn:hover {
        border-color: #b9cbdd;
        background: var(--soft);
      }

      .btn-primary {
        border-color: var(--primary);
        background: var(--primary);
        color: #fff;
      }

      .btn-primary:hover {
        border-color: #436a93;
        background: #436a93;
      }

      .invoice-sheet {
        background: #fff;
        border-radius: 16px;
        padding: 40px;
        box-shadow: 0 12px 30px rgba(35, 55, 80, 0.08);
      }

      .invoice-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 24px;
        padding-bottom: 22px;
        border-bottom: 2px solid var(--line);
      }

      .invoice-brand {
        display: flex;
        align-items: center;
        gap: 12px;
      }

      .invoice-mark {
        display: grid;
        place-items: center;
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: var(--primary);
        color: #fff;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.02em;
      }

      .invoice-brand-name {
        font-size: 1.15rem;
        font-weight: 800;
        line-height: 1.2;
      }

      .invoice-brand-sub {
        margin-top: 2px;
        color: var(--muted);
        font-size: 0.78rem;
      }

      .invoice-title {
        text-align: right;
      }

      .invoice-title-main {
        color: var(--primary);
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: 0.12em;
        line-height: 1.1;
      }

      .invoice-title-sub {
        margin-top: 4px;
        color: var(--muted);
        font-size: 0.8rem;
        word-break: break-word;
      }

      .invoice-meta {
        display: flex;
        justify-content: space-between;
        gap: 24px;
        padding: 22px 0;
      }

      .meta-label {
        margin-bottom: 4px;
        color: var(--muted);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }

      .meta-strong {
        font-weight: 700;
      }

      .meta-customer div + div {
        margin-top: 1px;
        color: var(--muted);
        font-size: 0.84rem;
      }

      .meta-list {
        display: grid;
        grid-template-columns: auto auto;
        gap: 5px 18px;
        margin: 0;
        font-size: 0.82rem;
      }

      .meta-list dt {
        color: var(--muted);
      }

      .meta-list dd {
        margin: 0;
        font-weight: 600;
        text-align: right;
      }

      .badge {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
      }

      .badge-warning {
        background: #fff3cd;
        color: #8a6d1a;
      }

      .badge-primary {
        background: #e3eef8;
        color: #355f8a;
      }

      .badge-success {
        background: #dff2e7;
        color: #2a6d4b;
      }

      .invoice-items {
        width: 100%;
        border-collapse: collapse;
      }

      .invoice-items th {
        padding: 10px 12px;
        border-bottom: 1px solid var(--line);
        background: var(--soft);
        color: var(--muted);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-align: left;
        text-transform: uppercase;
      }

      .invoice-items td {
        padding: 12px;
        border-bottom: 1px solid var(--line);
        vertical-align: top;
      }

      .invoice-items .num {
        width: 42px;
        color: var(--muted);
      }

      .invoice-items .text-end {
        text-align: right;
        white-space: nowrap;
      }

      .invoice-items .muted {
        color: var(--muted);
        font-size: 0.85em;
      }

      .invoice-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-top: 18px;
        padding: 14px 18px;
        border-radius: 12px;
        background: var(--soft);
      }

      .invoice-total span {
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--muted);
      }

      .invoice-total strong {
        color: var(--primary);
        font-size: 1.25rem;
      }

      .invoice-extras {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-top: 16px;
      }

      .invoice-box {
        padding: 12px 14px;
        border: 1px solid var(--line);
        border-radius: 10px;
        font-size: 0.82rem;
      }

      .invoice-box h3 {
        margin: 0 0 4px;
        color: var(--muted);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }

      .invoice-box p {
        margin: 0;
        white-space: pre-line;
      }

      .invoice-foot {
        margin-top: 28px;
        padding-top: 16px;
        border-top: 1px solid var(--line);
        color: var(--muted);
        font-size: 0.78rem;
        text-align: center;
      }

      .invoice-foot p {
        margin: 0 0 4px;
      }

      @media (max-width: 560px) {
        .invoice-sheet {
          padding: 24px 18px;
        }

        .invoice-head,
        .invoice-meta {
          flex-direction: column;
          gap: 14px;
        }

        .invoice-title {
          text-align: left;
        }

        .meta-list {
          grid-template-columns: auto 1fr;
        }

        .meta-list dd {
          text-align: left;
        }

        .invoice-extras {
          grid-template-columns: minmax(0, 1fr);
        }
      }

      @media print {
        @page {
          size: A4;
          margin: 14mm;
        }

        body {
          background: #fff;
          font-size: 12px;
        }

        .invoice-page {
          max-width: none;
          padding: 0;
        }

        .no-print {
          display: none !important;
        }

        .invoice-sheet {
          padding: 0;
          border-radius: 0;
          box-shadow: none;
        }

        .invoice-items th,
        .invoice-total,
        .badge {
          -webkit-print-color-adjust: exact;
          print-color-adjust: exact;
        }

        a {
          color: inherit;
          text-decoration: none;
        }
      }
    </style>
  </head>
  <body>
    <div class="invoice-page">
      <div class="invoice-actions no-print">
        <a href="pesanan.php" class="btn">&larr; Kembali ke Pesanan</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Invoice</button>
      </div>

      <article class="invoice-sheet" aria-label="Invoice <?= e($kodeInvoice) ?>">
        <header class="invoice-head">
          <div class="invoice-brand">
            <span class="invoice-mark" aria-hidden="true">56</span>
            <div>
              <div class="invoice-brand-name">Laundry 56</div>
              <div class="invoice-brand-sub">Wish you wash here!</div>
            </div>
          </div>
          <div class="invoice-title">
            <div class="invoice-title-main">INVOICE</div>
            <div class="invoice-title-sub"><?= e($kodeInvoice) ?></div>
          </div>
        </header>

        <section class="invoice-meta">
          <div class="meta-customer">
            <div class="meta-label">Ditagihkan kepada</div>
            <div class="meta-strong"><?= e($order['nama_lengkap'] ?? 'Pelanggan') ?></div>
            <?php if (!empty($order['no_telp'])): ?>
              <div><?= e($order['no_telp']) ?></div>
            <?php endif; ?>
            <?php if (!empty($order['email'])): ?>
              <div><?= e($order['email']) ?></div>
            <?php endif; ?>
            <?php if (!empty($order['alamat'])): ?>
              <div><?= e($order['alamat']) ?></div>
            <?php endif; ?>
          </div>
          <dl class="meta-list">
            <dt>Tanggal</dt>
            <dd><?= e($tanggalInvoice) ?></dd>
            <dt>Outlet</dt>
            <dd>
              <?php if (!empty($order['nama_outlet'])): ?>
                <?= e($order['nama_outlet']) ?>
                <?php if (!empty($order['outlet_kota'])): ?>
                  (<?= e($order['outlet_kota']) ?>)
                <?php endif; ?>
              <?php else: ?>
                -
              <?php endif; ?>
            </dd>
            <dt>Status</dt>
            <dd><span class="badge <?= e($statusInfo['class']) ?>"><?= e($statusInfo['label']) ?></span></dd>
            <?php if (!empty($order['estimasi_jemput'])): ?>
              <dt>Estimasi jemput</dt>
              <dd><?= e($order['estimasi_jemput']) ?></dd>
            <?php endif; ?>
            <?php if (!empty($order['estimasi_antar'])): ?>
              <dt>Estimasi antar</dt>
              <dd><?= e($order['estimasi_antar']) ?></dd>
            <?php endif; ?>
          </dl>
        </section>

        <?php if ($invoiceItems): ?>
        <table class="invoice-items">
          <thead>
            <tr>
              <th class="num" scope="col">No</th>
              <th scope="col">Deskripsi Item</th>
              <th class="text-end" scope="col">Jumlah</th>
              <th class="text-end" scope="col">Harga Satuan</th>
              <th class="text-end" scope="col">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php $nomorItem = 1; ?>
            <?php foreach ($invoiceItems as $it): ?>
              <tr>
                <td class="num"><?= $nomorItem++ ?></td>
                <td>
                  <?= e($it['nama_layanan']) ?>
                  <?php if (($it['kota'] ?? '') !== ''): ?>
                    <span class="muted">(<?= e($it['kota']) ?>)</span>
                  <?php endif; ?>
                </td>
                <td class="text-end"><?= e(format_jumlah_item($it['jumlah'])) ?> <?= e($it['satuan']) ?></td>
                <td class="text-end"><?= e(rupiah($it['harga_satuan'])) ?></td>
                <td class="text-end"><?= e(rupiah($it['subtotal'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php foreach ($barisItem as $baris): ?>
              <tr>
                <td class="num"><?= $nomorItem++ ?></td>
                <td><?= e($baris) ?></td>
                <td class="text-end">-</td>
                <td class="text-end">-</td>
                <td class="text-end">-</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <table class="invoice-items">
          <thead>
            <tr>
              <th class="num" scope="col">No</th>
              <th scope="col">Deskripsi Item</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($barisItem as $index => $item): ?>
              <tr>
                <td class="num"><?= $index + 1 ?></td>
                <td><?= e($item) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>

        <div class="invoice-total">
          <span>Total Tagihan</span>
          <strong><?= e(rupiah($order['jumlah_harga'])) ?></strong>
        </div>

        <div class="invoice-extras">
          <div class="invoice-box">
            <h3>Status Pesanan</h3>
            <p><?= e(status_message($status)) ?></p>
          </div>
          <div class="invoice-box">
            <h3>Catatan</h3>
            <p><?= !empty($order['catatan']) ? e($order['catatan']) : '-' ?></p>
          </div>
        </div>

        <footer class="invoice-foot">
          <p><strong>Terima kasih telah menggunakan Laundry 56.</strong></p>
          <p>Pembayaran dilakukan saat pengambilan atau pengantaran pesanan.</p>
          <p>Invoice dibuat otomatis pada <?= e(date('d M Y, H:i')) ?>.</p>
        </footer>
      </article>
    </div>
  </body>
</html>
