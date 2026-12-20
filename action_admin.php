<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

if (!is_post()) {
    header("Location: kelola-admin.php");
    exit;
}

$user = current_user($conn);

// Hanya admin utama (admin@gmail.com) yang boleh menambah admin baru.
if (!is_super_admin($user)) {
    set_flash('danger', 'Hanya admin utama yang dapat menambah admin baru.');
    header("Location: dashboard.php");
    exit;
}

if (($_POST['action'] ?? '') !== 'create_admin') {
    header("Location: kelola-admin.php");
    exit;
}

$nama = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$konfirmasi = $_POST['confirm_password'] ?? '';
$tgl_lahir = trim($_POST['tgl_lahir'] ?? '');
$telepon = trim($_POST['no_telp'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');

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
if ($password !== $konfirmasi) {
    $errors[] = 'Konfirmasi password tidak cocok.';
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

    // Email tidak boleh sudah terdaftar (case-insensitive).
if (!$errors) {
    $cek = $conn->prepare("SELECT id FROM tb_user WHERE LOWER(email) = LOWER(:email) LIMIT 1");
    $cek->execute(['email' => $email]);
    if ($cek->fetch()) {
        $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain.';
    }
}

if ($errors) {
    set_flash('danger', implode(' ', $errors));
    header("Location: kelola-admin.php");
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO tb_user (nama_lengkap, email, password, tgl_lahir, no_telp, alamat, role, is_super_admin)
     VALUES (:nama, :email, :password, :tgl_lahir, :no_telp, :alamat, 'admin', FALSE)"
);

try {
    $hasil = $stmt->execute([
        'nama' => $nama,
        'email' => $email,
        'password' => $hash,
        'tgl_lahir' => $tgl_lahir,
        'no_telp' => $telepon,
        'alamat' => $alamat
    ]);
} catch (PDOException $e) {
    error_log('Tambah admin gagal: ' . $e->getMessage());
    $hasil = false;
}

if ($hasil) {
    set_flash('success', 'Admin baru "' . $nama . '" berhasil ditambahkan.');
    header("Location: kelola-admin.php");
    exit;
}

set_flash('danger', 'Gagal menambahkan admin. Silakan coba lagi.');
header("Location: kelola-admin.php");
exit;
