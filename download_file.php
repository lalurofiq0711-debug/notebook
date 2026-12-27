<?php
/**
 * Action: Secure File Download
 * Streams file download safely using original filename and prevents directory traversal.
 */
require_once __DIR__ . '/../config/database.php';

$attachmentId = !empty($_GET['id']) ? (int)$_GET['id'] : 0;

if ($attachmentId <= 0) {
    http_response_code(400);
    die('Permintaan download tidak valid.');
}

try {
    $stmt = $pdo->prepare("SELECT original_name, stored_name, file_type, file_size FROM attachments WHERE id = ?");
    $stmt->execute([$attachmentId]);
    $file = $stmt->fetch();

    if (!$file) {
        http_response_code(404);
        die('File lampiran tidak ditemukan di database.');
    }

    $safeStoredName = basename($file['stored_name']);
    $fullPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeStoredName;

    if (!is_file($fullPath) || !file_exists($fullPath)) {
        http_response_code(404);
        die('File fisik tidak ditemukan pada server penyimpanan.');
    }

    // Sanitize download filename for HTTP header
    $safeDownloadName = str_replace(['"', "'", "\r", "\n"], '', $file['original_name']);

    // Send HTTP download headers
    header('Content-Description: File Transfer');
    header('Content-Type: ' . ($file['file_type'] ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . $safeDownloadName . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($fullPath));

    // Clear output buffer and stream file
    if (ob_get_level()) {
        ob_end_clean();
    }
    readfile($fullPath);
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    die('Kesalahan database saat mengunduh file.');
}
