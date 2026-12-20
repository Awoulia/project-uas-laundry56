<?php
// Kumpulan helper kecil yang dipakai di halaman dan file action.

function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function rupiah($angka): string
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

/**
 * Tahapan status pesanan yang dipakai untuk timeline.
 */
function status_tahapan(): array
{
    return [
        'diterima' => ['label' => 'Diterima', 'icon' => 'bi-inbox'],
        'diproses' => ['label' => 'Diproses', 'icon' => 'bi-arrow-repeat'],
        'selesai' => ['label' => 'Selesai', 'icon' => 'bi-check2-circle'],
    ];
}

/**
 * Posisi status dalam urutan tahapan (0 = diterima).
 */
function status_index(string $status): int
{
    $index = array_search($status, array_keys(status_tahapan()), true);
    return $index === false ? 0 : (int) $index;
}

/**
 * Persentase progres pesanan (0-100) untuk progress bar.
 */
function status_progress(string $status): int
{
    $total = count(status_tahapan());
    return (int) round(((status_index($status) + 1) / $total) * 100);
}

/**
 * Kalimat singkat yang menjelaskan status pesanan saat ini.
 */
function status_message(string $status): string
{
    return match ($status) {
        'diterima' => 'Pesanan sudah kami terima dan menunggu diproses.',
        'diproses' => 'Cucian sedang diproses oleh tim Laundry 56.',
        'selesai' => 'Pesanan selesai dan siap diambil atau diantar.',
        default => 'Status pesanan belum diketahui.',
    };
}

/**
 * Render timeline tiga tahap: Diterima -> Diproses -> Selesai.
 */
function status_timeline(string $status): string
{
    $tahapan = status_tahapan();
    $aktif = status_index($status);
    $html = '<ol class="order-timeline" aria-label="Progres pesanan">';

    $i = 0;
    foreach ($tahapan as $tahap) {
        $sudah = $status === 'selesai' || $i < $aktif;
        $kelas = $sudah ? 'is-done' : ($i === $aktif ? 'is-active' : 'is-pending');
        $ikon = $sudah ? 'bi-check-lg' : $tahap['icon'];

        $html .= '<li class="order-timeline-step ' . $kelas . '">';
        $html .= '<span class="order-timeline-dot" aria-hidden="true"><i class="bi ' . $ikon . '"></i></span>';
        $html .= '<span class="order-timeline-label">' . e($tahap['label']) . '</span>';
        if ($i === $aktif) {
            $html .= '<span class="visually-hidden">(tahap saat ini)</span>';
        }
        $html .= '</li>';
        $i++;
    }

    return $html . '</ol>';
}

/**
 * Daftar avatar pilihan yang tersedia di assets/img/avatars/.
 * Pilihan avatar disimpan di kolom tb_user.foto dan divalidasi terhadap daftar ini.
 */
function daftar_avatar(): array
{
    return [
        'cowok' => [
            ['file' => 'cowok-1.svg', 'label' => 'Cowok 1'],
            ['file' => 'cowok-2.svg', 'label' => 'Cowok 2'],
            ['file' => 'cowok-3.svg', 'label' => 'Cowok 3'],
            ['file' => 'cowok-4.svg', 'label' => 'Cowok 4'],
        ],
        'cewek' => [
            ['file' => 'cewek-1.svg', 'label' => 'Cewek 1'],
            ['file' => 'cewek-2.svg', 'label' => 'Cewek 2'],
            ['file' => 'cewek-3.svg', 'label' => 'Cewek 3'],
            ['file' => 'cewek-4.svg', 'label' => 'Cewek 4'],
        ],
    ];
}

/**
 * Semua nama file avatar yang sah (daftar datar).
 */
function daftar_file_avatar(): array
{
    $files = [];
    foreach (daftar_avatar() as $grup) {
        foreach ($grup as $avatar) {
            $files[] = $avatar['file'];
        }
    }
    return $files;
}

/**
 * Nama file avatar default (avatar pertama di daftar).
 */
function avatar_default_file(): string
{
    return 'cowok-1.svg';
}

/**
 * URL foto profil default.
 */
function avatar_default(): string
{
    return 'assets/img/avatars/' . avatar_default_file();
}

/**
 * Nama file avatar yang sah; nilai kosong/tidak valid jatuh ke avatar default.
 */
function avatar_file(?string $foto): string
{
    $foto = (string) $foto;
    if (in_array($foto, daftar_file_avatar(), true)) {
        return $foto;
    }
    return avatar_default_file();
}

/**
 * URL foto profil berdasarkan nilai kolom tb_user.foto.
 */
function avatar_url(?string $foto): string
{
    return 'assets/img/avatars/' . avatar_file($foto);
}

/**
 * Label avatar berdasarkan nilai kolom tb_user.foto.
 */
function label_avatar(?string $foto): string
{
    $foto = avatar_file($foto);
    foreach (daftar_avatar() as $grup) {
        foreach ($grup as $avatar) {
            if ($avatar['file'] === $foto) {
                return $avatar['label'];
            }
        }
    }
    return 'Avatar';
}

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }
    $allowed = ['success', 'danger', 'warning', 'info'];
    $type = in_array($flash['type'], $allowed, true) ? $flash['type'] : 'info';

    return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
        . e($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
        . '</div>';
}

/**
 * Ambil data user yang sedang login berdasarkan $_SESSION['id_user'].
 * Kalau user sudah tidak ada di database, session dihapus lalu diarahkan ke login.
 */
function current_user(PDO $conn): array
{
    static $user = null;

    if ($user !== null) {
        return $user;
    }

    $id = (int) ($_SESSION['id_user'] ?? 0);

    $stmt = $conn->prepare("
        SELECT id, nama_lengkap, email, password, tgl_lahir,
               no_telp, alamat, foto, role, is_super_admin
        FROM tb_user
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION = [];
        session_destroy();
        header("Location: index.php");
        exit;
    }

    $user = $row;

    return $user;
}

/**
 * Cek apakah user yang sedang login berrole admin.
 */
function is_admin(array $user): bool
{
    return ($user['role'] ?? '') === 'admin';
}

/**
 * Admin utama (akun admin@gmail.com) — satu-satunya yang boleh menambah admin baru.
 */
function is_super_admin(array $user): bool
{
    return is_admin($user) && (int) ($user['is_super_admin'] ?? 0) === 1;
}

/**
 * Ambil pesanan milik user yang sudah dikonfirmasi selesai oleh admin,
 * tetapi belum dikonfirmasi selesai oleh user.
 */

function pending_user_confirmation(PDO $conn, int $userId): array
{
    $stmt = $conn->prepare("
        SELECT id, kode_pesanan
        FROM tb_pesanan
        WHERE id_user = :id_user
          AND status = 'diproses'
          AND admin_confirm_selesai = TRUE
          AND user_confirm_selesai = FALSE
        ORDER BY created_at DESC, id DESC
    ");

    $stmt->execute(['id_user' => $userId]);

    return $stmt->fetchAll();
}


/**
 * Format jumlah/berat item pesanan (contoh: 2,5 atau 3).
 */
function format_jumlah_item($jumlah): string
{
    $teks = number_format((float) $jumlah, 2, ',', '.');
    $teks = rtrim(rtrim($teks, '0'), ',');
    return $teks === '' ? '0' : $teks;
}

/**
 * Subtotal satu item pesanan: harga layanan x jumlah/kilo.
 */
function hitung_subtotal_item(int $harga, float $jumlah): int
{
    return (int) round($harga * $jumlah);
}

/**
 * Ringkasan satu baris item pesanan untuk kolom teks tb_pesanan.item_pesanan.
 */
function ringkasan_baris_item(array $item): string
{
    $kota = trim((string) ($item['kota'] ?? ''));
    $nama = (string) ($item['nama_layanan'] ?? '');
    $label = $nama . ($kota !== '' ? ' [' . $kota . ']' : '');

    return $label . ' ' . format_jumlah_item($item['jumlah'] ?? 0) . ' ' . ($item['satuan'] ?? '')
        . ' × ' . rupiah($item['harga_satuan'] ?? 0) . ' = ' . rupiah($item['subtotal'] ?? 0);
}

/**
 * Opsi <option> layanan dari tb_harga, dikelompokkan per kota.
 * Setiap opsi membawa data harga/satuan/jenis untuk perhitungan otomatis di browser.
 */
function render_layanan_options(array $layananOptions): string
{
    $perKota = [];
    foreach ($layananOptions as $layanan) {
        $perKota[(string) $layanan['kota']][] = $layanan;
    }

    $html = '<option value="">-- Pilih item pesanan --</option>';
    foreach ($perKota as $kota => $daftar) {
        $html .= '<optgroup label="' . e($kota) . '">';
        foreach ($daftar as $layanan) {
            $satuan = (string) $layanan['satuan'];
            $label = $layanan['nama_layanan'] . ' (' . rupiah((int) $layanan['harga']) . '/' . $satuan . ')';
            $html .= '<option value="' . (int) $layanan['id'] . '"'
                . ' data-harga="' . (int) $layanan['harga'] . '"'
                . ' data-satuan="' . e($satuan) . '"'
                . ' data-jenis="' . e((string) $layanan['jenis']) . '">'
                . e($label) . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
}

/**
 * Jumlah penanda kecil di menu Pesanan pada sidebar.
 * - Admin: pesanan baru (status "diterima") yang belum diproses.
 * - Pelanggan: pesanan yang menunggu konfirmasi selesai dari pelanggan.
 */

function jumlah_notifikasi_pesanan(PDO $conn, array $user): int
{
    if (!is_admin($user)) {
        $userId = (int) ($user['id'] ?? 0);

        return $userId > 0
            ? count(pending_user_confirmation($conn, $userId))
            : 0;
    }

    $stmt = $conn->query("
        SELECT COUNT(*) AS jumlah
        FROM tb_pesanan
        WHERE status = 'diterima'
    ");

    return (int) $stmt->fetchColumn();
}


/**
 * Hapus session login saat ini (dipakai di logout.php).
 */
function destroy_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
}

/* ============================================================
   Fitur "Ingat saya" (remember me)
   Cookie berisi "selector:validator". Database hanya menyimpan
   selector dan hash SHA-256 validator.
   ============================================================ */

const REMEMBER_COOKIE_NAME = 'remember_me';
const REMEMBER_LIFETIME_DAYS = 30;

/**
 * Opsi cookie remember me (HttpOnly, SameSite=Lax, Secure saat HTTPS).
 */
function remember_cookie_options(int $expires): array
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function remember_cookie_value(): ?string
{
    $value = $_COOKIE[REMEMBER_COOKIE_NAME] ?? null;
    return is_string($value) && $value !== '' ? $value : null;
}

function remember_clear_cookie(): void
{
    setcookie(REMEMBER_COOKIE_NAME, '', remember_cookie_options(time() - 3600));
    unset($_COOKIE[REMEMBER_COOKIE_NAME]);
}

function remember_purge_expired(PDO $conn): void
{
    $conn->exec("
        DELETE FROM tb_remember_tokens
        WHERE expires_at <= NOW()
    ");
}

function remember_create_token(PDO $conn, int $userId): bool
{
    remember_purge_expired($conn);

    try {
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        return false;
    }

    $hash = hash('sha256', $validator);
    $expiresAt = date(
        'Y-m-d H:i:s',
        time() + REMEMBER_LIFETIME_DAYS * 86400
    );

    try {
        $stmt = $conn->prepare("
            INSERT INTO tb_remember_tokens
            (id_user, selector, token_hash, expires_at)
            VALUES (:id_user, :selector, :token_hash, :expires_at)
        ");

        $stmt->execute([
            'id_user' => $userId,
            'selector' => $selector,
            'token_hash' => $hash,
            'expires_at' => $expiresAt
        ]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }

    $cookieValue = $selector . ':' . $validator;

    setcookie(
        REMEMBER_COOKIE_NAME,
        $cookieValue,
        remember_cookie_options(time() + REMEMBER_LIFETIME_DAYS * 86400)
    );

    $_COOKIE[REMEMBER_COOKIE_NAME] = $cookieValue;

    return true;
}

function remember_revoke_current(PDO $conn): void
{
    $raw = remember_cookie_value();

    if ($raw !== null) {
        $parts = explode(':', $raw, 2);
        $selector = $parts[0] ?? '';

        if ($selector !== '' && ctype_xdigit($selector)) {
            $stmt = $conn->prepare("
                DELETE FROM tb_remember_tokens
                WHERE selector = :selector
            ");

            $stmt->execute(['selector' => $selector]);
        }
    }

    remember_clear_cookie();
}

function remember_revoke_all(PDO $conn, int $userId): void
{
    $stmt = $conn->prepare("
        DELETE FROM tb_remember_tokens
        WHERE id_user = :id_user
    ");

    $stmt->execute(['id_user' => $userId]);
}

function remember_login(PDO $conn): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!empty($_SESSION['id_user'])) {
        return null;
    }

    $raw = remember_cookie_value();

    if ($raw === null) {
        return null;
    }

    $parts = explode(':', $raw, 2);

    if (count($parts) !== 2) {
        remember_clear_cookie();
        return null;
    }

    [$selector, $validator] = $parts;

    if (
        $selector === '' ||
        $validator === '' ||
        !ctype_xdigit($selector) ||
        !ctype_xdigit($validator)
    ) {
        remember_clear_cookie();
        return null;
    }

    $stmt = $conn->prepare("
        SELECT
            t.id AS token_id,
            t.id_user,
            t.token_hash,
            t.expires_at,
            u.nama_lengkap,
            u.email
        FROM tb_remember_tokens t
        INNER JOIN tb_user u ON u.id = t.id_user
        WHERE t.selector = :selector
        LIMIT 1
    ");

    $stmt->execute(['selector' => $selector]);
    $row = $stmt->fetch();

    if (!$row) {
        remember_clear_cookie();
        return null;
    }

    $tokenId = (int) $row['token_id'];

    $validHash = hash_equals(
        (string) $row['token_hash'],
        hash('sha256', $validator)
    );

    $expired = strtotime((string) $row['expires_at']) <= time();

    if (!$validHash || $expired) {
        $del = $conn->prepare("
            DELETE FROM tb_remember_tokens WHERE id = :id
        ");

        $del->execute(['id' => $tokenId]);
        remember_clear_cookie();

        return null;
    }

    $del = $conn->prepare("
        DELETE FROM tb_remember_tokens WHERE id = :id
    ");

    $del->execute(['id' => $tokenId]);

    $userId = (int) $row['id_user'];

    session_regenerate_id(true);

    $_SESSION['id_user'] = $userId;
    $_SESSION['nama'] = $row['nama_lengkap'];
    $_SESSION['email'] = $row['email'];

    remember_create_token($conn, $userId);

    return [
        'id' => $userId,
        'nama_lengkap' => $row['nama_lengkap'],
        'email' => $row['email']
    ];
}
