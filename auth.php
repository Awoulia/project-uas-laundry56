<?php
// Guard halaman: wajib sudah login.
// Include file ini di paling atas halaman yang dilindungi (setelah functions.php).

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sesi kosong? Coba login otomatis lewat cookie "Ingat saya".
if (empty($_SESSION['id_user']) && isset($conn) && $conn instanceof PDO) {
    remember_login($conn);
}

if (empty($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}
