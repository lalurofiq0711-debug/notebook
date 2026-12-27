<?php
/**
 * Action: Delete Attachment File
 * Safely removes physical file from uploads folder and deletes record from MySQL.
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

$attachmentId = !empty($_POST['attachment_id']) ? (int)$_POST['attachment_id'] : 0;
$noteId = !empty($_POST['note_id']) ? (int)$_POST['note_id'] : 0;

if ($attachmentId <= 0) {
    set_flash('error', 'Lampiran tidak valid.');
    redirect('../note.php?id=' . $noteId);
}

try {
    // 2. Fetch attachment data
    $stmt = $pdo->prepare("SELECT note_id, original_name, stored_name FROM attachments WHERE id = ?");
    $stmt->execute([$attachmentId]);
    $attachment = $stmt->fetch();

    if (!$attachment) {
        set_flash('error', 'Lampiran tidak ditemukan di database.');
        redirect('../note.php?id=' . $noteId);
    }

    $targetNoteId = (int)$attachment['note_id'];
    $filePath = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($attachment['stored_name']);

    // 3. Remove physical file
    if (is_file($filePath) && file_exists($filePath)) {
        @unlink($filePath);
    }

    // 4. Delete record from database
    $delStmt = $pdo->prepare("DELETE FROM attachments WHERE id = ?");
    $delStmt->execute([$attachmentId]);

    set_flash('success', 'Lampiran "' . $attachment['original_name'] . '" berhasil dihapus.');
    redirect('../note.php?id=' . $targetNoteId . '#attachments');
} catch (PDOException $e) {
    set_flash('error', 'Gagal menghapus lampiran: ' . $e->getMessage());
    redirect('../note.php?id=' . $noteId);
}
