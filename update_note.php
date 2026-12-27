<?php
/**
 * Action: Update Existing Note
 * Validates CSRF token, sanitizes input, and updates record via PDO prepared statement.
 */
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

// 1. Verify CSRF Token
if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect('../index.php');
}

// 2. Extract inputs
$id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
$is_favorite = !empty($_POST['is_favorite']) ? 1 : 0;

if ($id <= 0) {
    set_flash('error', 'Catatan tidak ditemukan.');
    redirect('../index.php');
}

if ($title === '') {
    set_flash('error', 'Judul catatan tidak boleh kosong.');
    redirect('../note.php?id=' . $id);
}

// Check category if supplied
if ($category_id !== null) {
    $chkStmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
    $chkStmt->execute([$category_id]);
    if (!$chkStmt->fetch()) {
        $category_id = null;
    }
}

// 3. Update database
try {
    $stmt = $pdo->prepare("
        UPDATE notes 
        SET category_id = ?, title = ?, content = ?, is_favorite = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$category_id, $title, $content, $is_favorite, $id]);

    set_flash('success', 'Catatan berhasil diperbarui!');
    redirect('../note.php?id=' . $id);
} catch (PDOException $e) {
    set_flash('error', 'Gagal memperbarui catatan: ' . $e->getMessage());
    redirect('../note.php?id=' . $id);
}
