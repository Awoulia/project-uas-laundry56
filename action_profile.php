<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

if (!is_post()) {
    header("Location: profile.php");
    exit;
}

$user = current_user($conn);
$action = $_POST['action'] ?? '';

if ($action === 'update_profile') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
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

    // Email akun admin utama tidak boleh diubah (menjaga akses tambah admin).
    if (is_super_admin($user) && $email !== $user['email']) {
        $errors[] = 'Email akun admin utama tidak dapat diubah.';
    }

    // Email tidak boleh dipakai user lain.
    if (!$errors && strcasecmp($email, (string) $user['email']) !== 0) {
        $cek = $conn->prepare("SELECT id FROM tb_user WHERE LOWER(email) = LOWER(:email) AND id <> :id LIMIT 1");
        $cek->execute(['email' => $email, 'id' => (int) $user['id']]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah dipakai user lain.';
        }
    }

    if ($errors) {
        set_flash('danger', implode(' ', $errors));
        header("Location: profile.php");
        exit;
    }

    $userId = (int) $user['id'];
    $stmt = $conn->prepare(
        "UPDATE tb_user
         SET nama_lengkap = :nama, email = :email, tgl_lahir = :tgl_lahir, no_telp = :no_telp, alamat = :alamat
         WHERE id = :id"
    );

    try {
        $stmt->execute([
            'nama' => $nama,
            'email' => $email,
            'tgl_lahir' => $tgl_lahir,
            'no_telp' => $telepon,
            'alamat' => $alamat,
            'id' => $userId
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23505') {
            set_flash('danger', 'Email sudah dipakai user lain.');
        } else {
            error_log('Update profil gagal: ' . $e->getMessage());
            set_flash('danger', 'Profil gagal diperbarui. Silakan coba lagi.');
        }

        header("Location: profile.php");
        exit;
    }

    // Samakan data di session dengan data terbaru.
    $_SESSION['nama'] = $nama;
    $_SESSION['email'] = $email;

    set_flash('success', 'Profil berhasil diperbarui.');
    header("Location: profile.php");
    exit;
}

if ($action === 'update_avatar') {
    $foto = trim($_POST['foto'] ?? '');
    $userId = (int) $user['id'];

    if (!in_array($foto, daftar_file_avatar(), true)) {
        set_flash('danger', 'Pilihan foto profil tidak valid.');
        header("Location: profile.php");
        exit;
    }

    $stmt = $conn->prepare("UPDATE tb_user SET foto = :foto WHERE id = :id");
    $stmt->execute(['foto' => $foto, 'id' => $userId]);

    set_flash('success', 'Foto profil berhasil diperbarui.');
    header("Location: profile.php");
    exit;
}

if ($action === 'change_password') {
    $password_lama = $_POST['current_password'] ?? '';
    $password_baru = $_POST['new_password'] ?? '';
    $konfirmasi = $_POST['confirm_password'] ?? '';

    $errors = [];

    if ($password_lama === '' || !password_verify($password_lama, $user['password'])) {
        $errors[] = 'Password lama salah.';
    }
    if (strlen($password_baru) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    }
    if ($password_baru !== $konfirmasi) {
        $errors[] = 'Konfirmasi password baru tidak cocok.';
    }

    if ($errors) {
        set_flash('danger', implode(' ', $errors));
        header("Location: profile.php");
        exit;
    }

    $hash = password_hash($password_baru, PASSWORD_DEFAULT);
    $userId = (int) $user['id'];
    $stmt = $conn->prepare("UPDATE tb_user SET password = :password WHERE id = :id");
    $stmt->execute(['password' => $hash, 'id' => $userId]);

    // Cabut semua token "Ingat saya" supaya cookie lama tidak berlaku lagi.
    remember_revoke_all($conn, $userId);
    remember_clear_cookie();

    set_flash('success', 'Password berhasil diubah.');
    header("Location: profile.php");
    exit;
}

header("Location: profile.php");
exit;
