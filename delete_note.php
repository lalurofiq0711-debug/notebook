<?php
/**
 * Action: Delete Note
 * Removes note, associated attachments in database, and physical files on disk.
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

$id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    set_flash('error', 'Catatan tidak valid.');
    redirect('../index.php');
}

try {
    // 2. Fetch all physical attachments to delete files from disk
    $attStmt = $pdo->prepare("SELECT stored_name FROM attachments WHERE note_id = ?");
    $attStmt->execute([$id]);
    $files = $attStmt->fetchAll();

    foreach ($files as $file) {
        $filePath = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($file['stored_name']);
        if (is_file($filePath) && file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    // 3. Delete note record (CASCADE will handle attachments table records)
    $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ?");
    $stmt->execute([$id]);

    set_flash('success', 'Catatan beserta semua lampirannya berhasil dihapus.');
} catch (PDOException $e) {
    set_flash('error', 'Gagal menghapus catatan: ' . $e->getMessage());
}

redirect('../index.php');
