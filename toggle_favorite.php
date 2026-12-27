<?php
/**
 * Action: Toggle Favorite Status
 * Handles both AJAX fetch requests and standard form submissions.
 */
require_once __DIR__ . '/../config/database.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
          || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

$token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? null;
if (!verify_csrf_token($token)) {
    if ($isAjax) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF tidak valid']);
        exit;
    }
    set_flash('error', 'Token keamanan tidak valid.');
    redirect('../index.php');
}

$noteId = !empty($_POST['id']) ? (int)$_POST['id'] : (!empty($_GET['id']) ? (int)$_GET['id'] : 0);

if ($noteId <= 0) {
    if ($isAjax) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID catatan tidak valid']);
        exit;
    }
    redirect('../index.php');
}

try {
    // Toggle current value (0 -> 1, 1 -> 0)
    $stmt = $pdo->prepare("UPDATE notes SET is_favorite = (1 - is_favorite) WHERE id = ?");
    $stmt->execute([$noteId]);

    // Fetch new state
    $chk = $pdo->prepare("SELECT is_favorite FROM notes WHERE id = ?");
    $chk->execute([$noteId]);
    $newStatus = (int)$chk->fetchColumn();

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'is_favorite' => $newStatus]);
        exit;
    }

    $msg = $newStatus ? 'Catatan ditambahkan ke Favorit.' : 'Catatan dihapus dari Favorit.';
    set_flash('success', $msg);

    // Redirect to referrer if available
    $referrer = $_SERVER['HTTP_REFERER'] ?? '../index.php';
    header("Location: " . $referrer);
    exit;

} catch (PDOException $e) {
    if ($isAjax) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    set_flash('error', 'Gagal memperbarui status favorit: ' . $e->getMessage());
    redirect('../index.php');
}
