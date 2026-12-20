<?php
// Koneksi database Supabase menggunakan PDO PostgreSQL.
// Kredensial dapat diatur lewat environment variable:
// SUPABASE_DB_HOST, SUPABASE_DB_PORT, SUPABASE_DB_NAME,
// SUPABASE_DB_USER, SUPABASE_DB_PASSWORD, SUPABASE_DB_SSLMODE.
// Jika environment variable belum diisi, kredensial dibaca dari file
// C:\xampp\config\laundry56_db.php (di luar document root).

$dbConfig = [
    'host' => (string) (getenv('SUPABASE_DB_HOST') ?: ''),
    'port' => (string) (getenv('SUPABASE_DB_PORT') ?: ''),
    'dbname' => (string) (getenv('SUPABASE_DB_NAME') ?: ''),
    'user' => (string) (getenv('SUPABASE_DB_USER') ?: ''),
    'password' => (string) (getenv('SUPABASE_DB_PASSWORD') ?: ''),
    'sslmode' => (string) (getenv('SUPABASE_DB_SSLMODE') ?: ''),
];

$configPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'laundry56_db.php';

if (is_file($configPath)) {
    $fileConfig = require $configPath;

    if (is_array($fileConfig)) {
        foreach ($dbConfig as $key => $value) {
            if ($value === '' && isset($fileConfig[$key]) && $fileConfig[$key] !== '') {
                $dbConfig[$key] = (string) $fileConfig[$key];
            }
        }
    }
}

$host = $dbConfig['host'];
$port = $dbConfig['port'] !== '' ? $dbConfig['port'] : '5432';
$dbname = $dbConfig['dbname'] !== '' ? $dbConfig['dbname'] : 'postgres';
$user = $dbConfig['user'];
$password = $dbConfig['password'];
$sslmode = $dbConfig['sslmode'] !== '' ? $dbConfig['sslmode'] : 'require';

if ($host === '' || $user === '' || $password === '') {
    http_response_code(500);
    error_log('Konfigurasi database Supabase belum lengkap.');
    die('Koneksi database gagal. Periksa konfigurasi Supabase.');
}

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=$sslmode";

    $conn = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Koneksi database gagal. Periksa konfigurasi Supabase.");
}
