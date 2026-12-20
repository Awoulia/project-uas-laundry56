
<?php

require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';

if (!is_post()) {
    header("Location: register.php");
    exit;
}

$nama = trim($_POST['registerNama'] ?? '');
$email = trim($_POST['registerEmail'] ?? '');
$password = $_POST['registerPassword'] ?? '';
$tgl_lahir = trim($_POST['registerDate'] ?? '');
$telepon = trim($_POST['registerTelp'] ?? '');
$alamat = trim($_POST['registerAlamat'] ?? '');

$errors = [];

if ($nama === '') {
    $errors[] = 'Nama lengkap wajib diisi.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}

if (strlen($password) < 6) {
    $errors[] = 'Password minimal 6 karakter.';
}

$tanggal = DateTime::createFromFormat('Y-m-d', $tgl_lahir);

if (!$tanggal || $tanggal->format('Y-m-d') !== $tgl_lahir) {
    $errors[] = 'Tanggal lahir tidak valid.';
}

if (!preg_match('/^[0-9]{8,16}$/', $telepon)) {
    $errors[] = 'No. telepon harus 8-16 digit angka.';
}

if ($alamat === '') {
    $errors[] = 'Alamat wajib diisi.';
}

if ($errors) {
    set_flash('danger', implode(' ', $errors));
    header("Location: register.php");
    exit;
}

// Periksa email yang sudah terdaftar.
$cek = $conn->prepare("
    SELECT id
    FROM tb_user
    WHERE LOWER(email) = LOWER(:email)
    LIMIT 1
");

$cek->execute(['email' => $email]);

if ($cek->fetch()) {
    set_flash(
        'danger',
        'Email sudah terdaftar. Silakan gunakan email lain.'
    );

    header("Location: register.php");
    exit;
}

// Hash password sebelum disimpan.
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare("
        INSERT INTO tb_user
        (nama_lengkap, email, password, tgl_lahir, no_telp, alamat)
        VALUES
        (:nama, :email, :password, :tgl_lahir, :telepon, :alamat)
    ");

    $stmt->execute([
        'nama' => $nama,
        'email' => $email,
        'password' => $hash,
        'tgl_lahir' => $tgl_lahir,
        'telepon' => $telepon,
        'alamat' => $alamat
    ]);

    set_flash('success', 'Registrasi berhasil. Silakan login.');

    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    error_log("Registrasi gagal: " . $e->getMessage());

    if ($e->getCode() === '23505') {
        set_flash(
            'danger',
            'Email sudah terdaftar. Silakan gunakan email lain.'
        );
    } else {
        set_flash(
            'danger',
            'Registrasi gagal. Silakan coba lagi.'
        );
    }

    header("Location: register.php");
    exit;
}