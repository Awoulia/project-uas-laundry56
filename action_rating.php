<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

if (!is_post()) {
    header("Location: rating.php");
    exit;
}

$user = current_user($conn);
$action = $_POST['action'] ?? '';

/**
 * Hitung panjang teks dengan aman (tetap benar untuk karakter Unicode).
 */
function text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

if ($action === 'submit_rating') {
    $rating = (int) ($_POST['rating'] ?? 0);
    $saran = trim((string) ($_POST['saran'] ?? ''));
    $anonim = (($_POST['anonim'] ?? '') === '1') ? 1 : 0;

    $errors = [];

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Pilih rating bintang 1 sampai 5.';
    }
    if (text_length($saran) > 500) {
        $errors[] = 'Saran maksimal 500 karakter.';
    }

    if ($errors) {
        set_flash('danger', implode(' ', $errors));
        header("Location: rating.php");
        exit;
    }

    $userId = (int) $user['id'];
    $stmt = $conn->prepare(
        "INSERT INTO tb_rating (id_user, rating, saran, is_anonymous)
         VALUES (:id_user, :rating, :saran, :is_anonymous)"
    );
    $stmt->execute([
        'id_user' => $userId,
        'rating' => $rating,
        'saran' => $saran,
        'is_anonymous' => (bool) $anonim
    ]);

    set_flash('success', 'Terima kasih! Rating dan saran Anda berhasil dikirim.');
    header("Location: rating.php");
    exit;
}

if ($action === 'add_feedback') {
    if (!is_admin($user)) {
        set_flash('danger', 'Hanya admin yang dapat memberikan feedback.');
        header("Location: rating.php");
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $feedback = trim((string) ($_POST['feedback'] ?? ''));
    $errors = [];

    if ($id <= 0) {
        $errors[] = 'Saran tidak ditemukan.';
    }
    if ($feedback === '') {
        $errors[] = 'Feedback tidak boleh kosong.';
    } elseif (text_length($feedback) > 1000) {
        $errors[] = 'Feedback maksimal 1000 karakter.';
    }

    if ($errors) {
        set_flash('danger', implode(' ', $errors));
        header("Location: rating.php");
        exit;
    }

    $adminId = (int) $user['id'];
    $stmt = $conn->prepare(
        "UPDATE tb_rating
         SET feedback = :feedback, feedback_by = :feedback_by, feedback_at = NOW()
         WHERE id = :id"
    );
    $stmt->execute([
        'feedback' => $feedback,
        'feedback_by' => $adminId,
        'id' => $id
    ]);
    $updated = $stmt->rowCount();

    if ($updated < 1) {
        set_flash('danger', 'Saran tidak ditemukan.');
    } else {
        set_flash('success', 'Feedback berhasil dikirim.');
    }

    header("Location: rating.php");
    exit;
}

header("Location: rating.php");
exit;
