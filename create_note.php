<?php
/**
 * Action: Create New Note
 * Validates CSRF token, sanitizes input, and saves to database with PDO prepared statement.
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

// 2. Extract and sanitize inputs
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
$is_favorite = !empty($_POST['is_favorite']) ? 1 : 0;

// 3. Validation
if ($title === '') {
    set_flash('error', 'Judul catatan tidak boleh kosong.');
    redirect('../note.php?action=new');
}

// Check category if supplied
if ($category_id !== null) {
    $chkStmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
    $chkStmt->execute([$category_id]);
    if (!$chkStmt->fetch()) {
        $category_id = null;
    }
}

// 4. Insert into database
try {
    $stmt = $pdo->prepare("
        INSERT INTO notes (category_id, title, content, is_favorite, created_at, updated_at) 
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([$category_id, $title, $content, $is_favorite]);
    $newId = (int)$pdo->lastInsertId();

    set_flash('success', 'Catatan berhasil dibuat!');
    redirect('../note.php?id=' . $newId);
} catch (PDOException $e) {
    set_flash('error', 'Gagal menyimpan catatan: ' . $e->getMessage());
    redirect('../index.php');
}
