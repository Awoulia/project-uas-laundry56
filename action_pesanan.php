<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

if (!is_post()) {
    header("Location: pesanan.php");
    exit;
}

$user = current_user($conn);
$action = $_POST['action'] ?? '';
$isAdmin = is_admin($user);

function text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

function can_access_order(array $user, array $order, bool $isAdmin): bool
{
    return $isAdmin || ((int) $order['id_user'] === (int) $user['id']);
}

function fetch_order(PDO $conn, int $id): ?array
{
    $stmt = $conn->prepare("
        SELECT *
        FROM tb_pesanan
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute(['id' => $id]);

    $row = $stmt->fetch();

    return $row ?: null;
}

function recalc_completion(PDO $conn, int $id): void
{
    // Pesanan selesai hanya jika user dan admin sama-sama konfirmasi.
    $stmt = $conn->prepare("
        UPDATE tb_pesanan
        SET status = CASE
            WHEN user_confirm_selesai = TRUE
             AND admin_confirm_selesai = TRUE
            THEN 'selesai'
            ELSE 'diproses'
        END
        WHERE id = :id
          AND status <> 'diterima'
    ");

    $stmt->execute(['id' => $id]);
}

function fetch_layanan_aktif(PDO $conn, int $id): ?array
{
    $stmt = $conn->prepare("
        SELECT id, kota, jenis, nama_layanan, harga, satuan
        FROM tb_harga
        WHERE id = :id
          AND is_active = TRUE
        LIMIT 1
    ");

    $stmt->execute(['id' => $id]);

    $row = $stmt->fetch();

    return $row ?: null;
}

function fetch_outlet(
    PDO $conn,
    int $id,
    bool $onlyActive = false
): ?array {
    $sql = "
        SELECT id, nama_outlet, kota, is_active
        FROM tb_outlet
        WHERE id = :id
    ";

    if ($onlyActive) {
        $sql .= " AND is_active = TRUE";
    }

    $sql .= " LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $id]);

    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Validasi baris-baris item pesanan.
 * Mengembalikan daftar item valid.
 * Kesalahan dikumpulkan ke $errors.
 */
function validasi_item_pesanan(
    PDO $conn,
    $layananIds,
    $jumlahInput,
    array &$errors,
    ?string $kotaOutlet = null
): array {

    if (!is_array($layananIds)) {
        $layananIds = [$layananIds];
    }

    if (!is_array($jumlahInput)) {
        $jumlahInput = [$jumlahInput];
    }

    $totalBaris = max(count($layananIds), count($jumlahInput));

    $items = [];
    $dicek = 0;

    for ($i = 0; $i < $totalBaris; $i++) {

        $idLayanan = (int) ($layananIds[$i] ?? 0);
        $rawJumlah = trim((string) ($jumlahInput[$i] ?? ''));

        if ($idLayanan <= 0 && $rawJumlah === '') {
            continue;
        }

        $dicek++;

        $prefix = 'Item' .
            ($totalBaris > 1 ? ' ke-' . $dicek : '') . ': ';

        if ($idLayanan <= 0) {
            $errors[] = $prefix . 'pilih layanan terlebih dahulu.';
            continue;
        }

        if ($rawJumlah === '') {
            $errors[] = $prefix . 'jumlah/kilo wajib diisi.';
            continue;
        }

        $rawJumlah = str_replace(',', '.', $rawJumlah);

        if (!is_numeric($rawJumlah)) {
            $errors[] = $prefix . 'jumlah/kilo harus berupa angka.';
            continue;
        }

        $jumlah = (float) $rawJumlah;

        if ($jumlah <= 0) {
            $errors[] = $prefix . 'jumlah/kilo harus lebih dari 0.';
            continue;
        }

        if ($jumlah > 1000) {
            $errors[] = $prefix . 'jumlah/kilo maksimal 1000.';
            continue;
        }

        $layanan = fetch_layanan_aktif($conn, $idLayanan);

        if (!$layanan) {
            $errors[] = $prefix .
                'layanan tidak ditemukan atau sudah tidak aktif.';
            continue;
        }

        if (
            $kotaOutlet !== null &&
            (string) $layanan['kota'] !== $kotaOutlet
        ) {
            $errors[] = $prefix .
                'layanan "' . $layanan['nama_layanan'] .
                '" tidak tersedia di outlet kota ' . $kotaOutlet .
                ' (layanan ini untuk kota ' . $layanan['kota'] . ').';

            continue;
        }

        if ((string) $layanan['jenis'] === 'Satuan') {

            if (abs($jumlah - round($jumlah)) > 0.0001) {
                $errors[] = $prefix .
                    'jumlah untuk layanan satuan harus bilangan bulat.';
                continue;
            }

            $jumlah = (float) round($jumlah);

        } else {

            $jumlah = round($jumlah, 2);

            if ($jumlah <= 0) {
                $errors[] = $prefix .
                    'jumlah/kilo harus lebih dari 0.';
                continue;
            }
        }

        $harga = (int) $layanan['harga'];

        $items[] = [
            'id_layanan' => (int) $layanan['id'],
            'nama_layanan' => (string) $layanan['nama_layanan'],
            'kota' => (string) $layanan['kota'],
            'jenis' => (string) $layanan['jenis'],
            'harga_satuan' => $harga,
            'jumlah' => $jumlah,
            'satuan' => (string) $layanan['satuan'],
            'subtotal' => hitung_subtotal_item($harga, $jumlah),
        ];
    }

    if ($dicek === 0) {
        $errors[] = 'Tambahkan minimal satu item pesanan.';
    }

    return $items;
}

function simpan_item_pesanan(
    PDO $conn,
    int $idPesanan,
    array $item
): void {

    $stmt = $conn->prepare("
        INSERT INTO tb_pesanan_item (
            id_pesanan,
            id_layanan,
            nama_layanan,
            kota,
            jenis,
            harga_satuan,
            jumlah,
            satuan,
            subtotal
        )
        VALUES (
            :id_pesanan,
            :id_layanan,
            :nama_layanan,
            :kota,
            :jenis,
            :harga_satuan,
            :jumlah,
            :satuan,
            :subtotal
        )
    ");

    $berhasil = $stmt->execute([
        'id_pesanan' => $idPesanan,
        'id_layanan' => (int) $item['id_layanan'],
        'nama_layanan' => (string) $item['nama_layanan'],
        'kota' => (string) $item['kota'],
        'jenis' => (string) $item['jenis'],
        'harga_satuan' => (int) $item['harga_satuan'],
        'jumlah' => (float) $item['jumlah'],
        'satuan' => (string) $item['satuan'],
        'subtotal' => (int) $item['subtotal']
    ]);

    if (!$berhasil) {
        throw new RuntimeException('Gagal menyimpan item pesanan.');
    }
}

function buat_kode_pesanan(PDO $conn): string
{
    for ($percobaan = 0; $percobaan < 10; $percobaan++) {
        $kode = 'L56-' . date('YmdHis') . '-' . random_int(100, 999);
        $cek = $conn->prepare("
            SELECT 1
            FROM tb_pesanan
            WHERE kode_pesanan = :kode
            LIMIT 1
        ");
        $cek->execute(['kode' => $kode]);

        if (!$cek->fetch()) {
            return $kode;
        }
    }

    throw new RuntimeException('Gagal membuat kode pesanan unik.');
}

if ($action === 'create') {
    if (!$isAdmin) {
        set_flash('danger', 'Hanya admin yang dapat membuat pesanan.');
        header("Location: pesanan.php");
        exit;
    }

    $idUser = (int) ($_POST['id_user'] ?? 0);
    $idOutlet = (int) ($_POST['id_outlet'] ?? 0);
    $statusAwal = (string) ($_POST['status'] ?? 'diterima');
    $layananIds = $_POST['layanan_id'] ?? [];
    $jumlahInput = $_POST['jumlah'] ?? [];
    $estimasiJemput = trim((string) ($_POST['estimasi_jemput'] ?? ''));
    $estimasiAntar = trim((string) ($_POST['estimasi_antar'] ?? ''));
    $catatan = trim((string) ($_POST['catatan'] ?? ''));

    $errors = [];

    if ($idUser <= 0) {
        $errors[] = 'Pelanggan wajib dipilih.';
    } else {
        $cekUser = $conn->prepare("SELECT id FROM tb_user WHERE id = :id LIMIT 1");
        $cekUser->execute(['id' => $idUser]);

        if (!$cekUser->fetch()) {
            $errors[] = 'Pelanggan tidak ditemukan.';
        }
    }

    $kotaOutlet = null;
    if ($idOutlet <= 0) {
        $errors[] = 'Outlet wajib dipilih.';
    } else {
        $outlet = fetch_outlet($conn, $idOutlet, true);

        if (!$outlet) {
            $errors[] = 'Outlet tidak ditemukan atau sudah tidak aktif.';
        } else {
            $kotaOutlet = (string) $outlet['kota'];
        }
    }

    if (!in_array($statusAwal, ['diterima', 'diproses'], true)) {
        $errors[] = 'Status awal pesanan tidak valid.';
    }
    if (text_length($estimasiJemput) > 100) {
        $errors[] = 'Estimasi penjemputan maksimal 100 karakter.';
    }
    if (text_length($estimasiAntar) > 100) {
        $errors[] = 'Estimasi pengantaran maksimal 100 karakter.';
    }
    if (text_length($catatan) > 1000) {
        $errors[] = 'Catatan maksimal 1000 karakter.';
    }

    $items = validasi_item_pesanan(
        $conn,
        $layananIds,
        $jumlahInput,
        $errors,
        $kotaOutlet
    );

    if ($errors || !$items) {
        set_flash('danger', implode(' ', $errors ?: ['Item pesanan tidak valid.']));
        header("Location: pesanan.php");
        exit;
    }

    $ringkasan = [];
    $totalHarga = 0;
    foreach ($items as $item) {
        $ringkasan[] = '- ' . ringkasan_baris_item($item);
        $totalHarga += (int) $item['subtotal'];
    }

    $conn->beginTransaction();

    try {
        $kodePesanan = buat_kode_pesanan($conn);

        $stmt = $conn->prepare("
            INSERT INTO tb_pesanan (
                id_user,
                id_outlet,
                kode_pesanan,
                item_pesanan,
                jumlah_harga,
                estimasi_jemput,
                estimasi_antar,
                catatan,
                status
            )
            VALUES (
                :id_user,
                :id_outlet,
                :kode_pesanan,
                :item_pesanan,
                :jumlah_harga,
                :estimasi_jemput,
                :estimasi_antar,
                :catatan,
                :status
            )
            RETURNING id
        ");

        $stmt->execute([
            'id_user' => $idUser,
            'id_outlet' => $idOutlet,
            'kode_pesanan' => $kodePesanan,
            'item_pesanan' => implode("\n", $ringkasan),
            'jumlah_harga' => $totalHarga,
            'estimasi_jemput' => $estimasiJemput === '' ? null : $estimasiJemput,
            'estimasi_antar' => $estimasiAntar === '' ? null : $estimasiAntar,
            'catatan' => $catatan === '' ? null : $catatan,
            'status' => $statusAwal
        ]);

        $idPesanan = (int) $stmt->fetchColumn();

        if ($idPesanan <= 0) {
            throw new RuntimeException('Gagal menyimpan pesanan.');
        }

        foreach ($items as $item) {
            simpan_item_pesanan($conn, $idPesanan, $item);
        }

        $conn->commit();

        set_flash(
            'success',
            'Pesanan ' . $kodePesanan . ' berhasil dibuat dengan total ' .
            rupiah($totalHarga) . '.'
        );
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        error_log('Buat pesanan: ' . $e->getMessage());
        set_flash('danger', 'Gagal membuat pesanan. Silakan coba lagi.');
    }

    header("Location: pesanan.php");
    exit;
}

if ($action === 'add_item') {
    if (!$isAdmin) {
        set_flash('danger', 'Hanya admin yang dapat menambah item pesanan.');
        header("Location: pesanan.php");
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $order = $id > 0 ? fetch_order($conn, $id) : null;

    if (!$order) {
        set_flash('danger', 'Pesanan tidak ditemukan.');
        header("Location: pesanan.php");
        exit;
    }
    if (($order['status'] ?? '') !== 'diterima') {
        set_flash('warning', 'Item hanya bisa ditambahkan selama pesanan belum diproses.');
        header("Location: pesanan.php");
        exit;
    }

    // Pesanan yang dibuat di outlet tertentu hanya boleh ditambah layanan dari kota outlet itu.
    // Pesanan lama tanpa outlet tetap menerima semua layanan aktif.
    $kotaOutlet = null;
    if (($order['id_outlet'] ?? null) !== null && (int) $order['id_outlet'] > 0) {
        $outletPesanan = fetch_outlet($conn, (int) $order['id_outlet']);
        if (!$outletPesanan) {
            set_flash('danger', 'Outlet pesanan tidak ditemukan.');
            header("Location: pesanan.php");
            exit;
        }
        $kotaOutlet = (string) $outletPesanan['kota'];
    }

    $errors = [];
    $items = validasi_item_pesanan(
        $conn,
        [$_POST['id_layanan'] ?? 0],
        [$_POST['jumlah'] ?? ''],
        $errors,
        $kotaOutlet
    );

    if ($errors || !$items) {
        set_flash('danger', implode(' ', $errors ?: ['Item pesanan tidak valid.']));
        header("Location: pesanan.php");
        exit;
    }

    $item = $items[0];
    $subtotal = (int) $item['subtotal'];
    $ringkasanBaris = '- ' . ringkasan_baris_item($item);

    $itemLama = trim((string) ($order['item_pesanan'] ?? ''));
    $itemGabung = $itemLama === '' ? $ringkasanBaris : ($itemLama . "\n" . $ringkasanBaris);
    $jumlahBaru = (int) ($order['jumlah_harga'] ?? 0) + $subtotal;


$conn->beginTransaction();

try {
    // Kunci baris pesanan agar status tidak berubah di tengah proses.
    $lock = $conn->prepare("
        SELECT status
        FROM tb_pesanan
        WHERE id = :id
        FOR UPDATE
    ");

    $lock->execute(['id' => $id]);
    $rowLock = $lock->fetch();

    if (!$rowLock || (string) $rowLock['status'] !== 'diterima') {
        throw new RuntimeException(
            'Item hanya bisa ditambahkan selama pesanan belum diproses.'
        );
    }

    // Simpan item baru.
    simpan_item_pesanan($conn, $id, $item);

    // Perbarui ringkasan dan total harga pesanan.
    $stmt = $conn->prepare("
        UPDATE tb_pesanan
        SET item_pesanan = :item_pesanan,
            jumlah_harga = :jumlah_harga
        WHERE id = :id
          AND status = 'diterima'
    ");

    $stmt->execute([
        'item_pesanan' => $itemGabung,
        'jumlah_harga' => $jumlahBaru,
        'id' => $id
    ]);

    if ($stmt->rowCount() === 0) {
        throw new RuntimeException('Gagal memperbarui pesanan.');
    }

    $conn->commit();

    set_flash(
        'success',
        'Item "' . $item['nama_layanan'] . '" (' .
        format_jumlah_item($item['jumlah']) . ' ' .
        $item['satuan'] . ') ditambahkan. Subtotal ' .
        rupiah($subtotal) . '.'
    );

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('Tambah item pesanan: ' . $e->getMessage());

    if (
        $e instanceof RuntimeException &&
        $e->getMessage() ===
        'Item hanya bisa ditambahkan selama pesanan belum diproses.'
    ) {
        set_flash('warning', $e->getMessage());
    } else {
        set_flash('danger', 'Gagal menambah item. Silakan coba lagi.');
    }
}

    header("Location: pesanan.php");
    exit;
}

if ($action === 'set_status') {
    if (!$isAdmin) {
        set_flash('danger', 'Hanya admin yang dapat mengubah status pesanan.');
        header("Location: pesanan.php");
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $statusBaru = (string) ($_POST['status'] ?? '');
    $order = $id > 0 ? fetch_order($conn, $id) : null;

    if (!$order) {
        set_flash('danger', 'Pesanan tidak ditemukan.');
        header("Location: pesanan.php");
        exit;
    }

    if ((string) ($order['status'] ?? '') === 'selesai') {
        set_flash('warning', 'Status pesanan yang sudah selesai tidak dapat diubah.');
        header("Location: pesanan.php");
        exit;
    }

    if (!in_array($statusBaru, ['diterima', 'diproses'], true)) {
        set_flash('danger', 'Status pesanan tidak valid.');
        header("Location: pesanan.php");
        exit;
    }

    // Perubahan status manual mereset konfirmasi selesai sebelumnya.
    $stmt = $conn->prepare("
        UPDATE tb_pesanan
        SET status = :status,
            user_confirm_selesai = FALSE,
            admin_confirm_selesai = FALSE
        WHERE id = :id
          AND status <> 'selesai'
    ");
    $stmt->execute([
        'status' => $statusBaru,
        'id' => $id
    ]);

    if ($stmt->rowCount() === 0) {
        set_flash('warning', 'Status pesanan tidak dapat diubah.');
    } else {
        $label = $statusBaru === 'diterima' ? 'Diterima' : 'Sedang Diproses';
        set_flash('success', 'Status pesanan diperbarui menjadi ' . $label . '.');
    }

    header("Location: pesanan.php");
    exit;
}

if ($action === 'confirm_selesai') {
    $id = (int) ($_POST['id'] ?? 0);

    $order = $id > 0 ? fetch_order($conn, $id) : null;

    if (!$order || !can_access_order($user, $order, $isAdmin)) {
        set_flash('danger', 'Pesanan tidak ditemukan.');
        header("Location: pesanan.php");
        exit;
    }

    if (($order['status'] ?? '') === 'diterima') {
        set_flash(
            'warning',
            'Pesanan harus diproses dulu sebelum dikonfirmasi selesai.'
        );

        header("Location: pesanan.php");
        exit;
    }

    if (($order['status'] ?? '') === 'selesai') {
        set_flash('info', 'Pesanan ini sudah selesai.');
        header("Location: pesanan.php");
        exit;
    }

    if ($isAdmin) {
        $stmt = $conn->prepare("
            UPDATE tb_pesanan
            SET admin_confirm_selesai = TRUE
            WHERE id = :id
        ");

        $stmt->execute(['id' => $id]);

        recalc_completion($conn, $id);

        set_flash(
            'success',
            'Konfirmasi selesai dari admin tersimpan. ' .
            'Pesanan selesai jika pelanggan juga sudah konfirmasi.'
        );

    } else {
        $userId = (int) $user['id'];

        $stmt = $conn->prepare("
            UPDATE tb_pesanan
            SET user_confirm_selesai = TRUE
            WHERE id = :id
              AND id_user = :id_user
        ");

        $stmt->execute([
            'id' => $id,
            'id_user' => $userId
        ]);

        recalc_completion($conn, $id);

        set_flash(
            'success',
            'Konfirmasi selesai dari Anda tersimpan. ' .
            'Pesanan selesai jika admin juga sudah konfirmasi.'
        );
    }

    header("Location: pesanan.php");
    exit;
}

header("Location: pesanan.php");
exit;
