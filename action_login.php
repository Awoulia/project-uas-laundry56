
<?php

require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_post()) {
    header("Location: index.php");
    exit;
}

$email = trim($_POST['loginEmail'] ?? '');
$password = $_POST['loginPassword'] ?? '';

if ($email === '' || $password === '') {
    set_flash('danger', 'Email dan password wajib diisi.');
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT id, nama_lengkap, email, password
    FROM tb_user
    WHERE LOWER(email) = LOWER(:email)
    LIMIT 1
");

$stmt->execute(['email' => $email]);
$row = $stmt->fetch();

$loginOk = false;

if ($row) {
    $stored = $row['password'];
    $info = password_get_info($stored);

    if ($info['algo'] !== null) {
        $loginOk = password_verify($password, $stored);
    } elseif (hash_equals($stored, $password)) {
        $loginOk = true;

        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $update = $conn->prepare("
            UPDATE tb_user
            SET password = :password
            WHERE id = :id
        ");

        $update->execute([
            'password' => $newHash,
            'id' => (int) $row['id']
        ]);
    }
}

if (!$loginOk) {
    set_flash('danger', 'Email atau password salah.');
    header("Location: index.php");
    exit;
}

session_regenerate_id(true);

$_SESSION['id_user'] = (int) $row['id'];
$_SESSION['nama'] = $row['nama_lengkap'];
$_SESSION['email'] = $row['email'];

if (!empty($_POST['rememberMe'])) {
    remember_create_token($conn, (int) $row['id']);
} else {
    remember_revoke_current($conn);
}

set_flash('success', 'Login berhasil. Selamat datang, ' . $row['nama_lengkap'] . '!');

header("Location: dashboard.php");
exit;
