<?php
/**
 * Action: Upload Attachment
 * Validates CSRF, enforces strict MIME type & extension whitelists,
 * generates cryptographically secure unique filenames, and saves metadata.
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

// 2. Validate Note ID
$noteId = !empty($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
if ($noteId <= 0) {
    set_flash('error', 'ID Catatan tidak valid.');
    redirect('../index.php');
}

// Check if note exists
$chkNote = $pdo->prepare("SELECT id FROM notes WHERE id = ?");
$chkNote->execute([$noteId]);
if (!$chkNote->fetch()) {
    set_flash('error', 'Catatan tujuan tidak ditemukan.');
    redirect('../index.php');
}

// 3. Validate Uploaded File
if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas upload_max_filesize di php.ini.',
        UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas form.',
        UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Silakan coba lagi.',
        UPLOAD_ERR_NO_FILE    => 'Silakan pilih file yang akan diunggah.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary server tidak ditemukan.',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server.',
        UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP membatalkan upload file.',
    ];
    $code = $_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE;
    $msg = $errorMessages[$code] ?? 'Terjadi kesalahan saat mengunggah file.';
    set_flash('error', $msg);
    redirect('../note.php?id=' . $noteId . '#attachments');
}

$file = $_FILES['attachment'];
$maxSize = 10 * 1024 * 1024; // 10 Megabytes limit

if ($file['size'] > $maxSize) {
    set_flash('error', 'Ukuran file terlalu besar! Maksimal 10 MB.');
    redirect('../note.php?id=' . $noteId . '#attachments');
}

// 4. Validate Extension & MIME Type
$allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'docx'];
$originalName = basename($file['name']);
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

if (!in_array($extension, $allowedExtensions, true)) {
    set_flash('error', 'Format file tidak didukung! Format yang diperbolehkan: PDF, JPG, JPEG, PNG, DOCX.');
    redirect('../note.php?id=' . $noteId . '#attachments');
}

// Verify real MIME type using PHP fileinfo
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowedMimes = [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg', 'image/pjpeg'],
    'jpeg' => ['image/jpeg', 'image/pjpeg'],
    'png'  => ['image/png'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/octet-stream',
        'application/msword'
    ]
];

if (!isset($allowedMimes[$extension]) || !in_array($mimeType, $allowedMimes[$extension], true)) {
    set_flash('error', 'Validasi keamanan gagal: Tipe MIME file (' . e($mimeType) . ') tidak cocok dengan ekstensi.');
    redirect('../note.php?id=' . $noteId . '#attachments');
}

// 5. Generate secure unique filename
$randomBytes = bin2hex(random_bytes(16));
$storedName = 'doc_' . time() . '_' . $randomBytes . '.' . $extension;
$destination = UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName;

// Ensure uploads directory exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// 6. Move file and save record
if (move_uploaded_file($file['tmp_name'], $destination)) {
    try {
        $relativePath = 'uploads/' . $storedName;
        $stmt = $pdo->prepare("
            INSERT INTO attachments (note_id, original_name, stored_name, file_path, file_type, file_size, uploaded_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $noteId,
            $originalName,
            $storedName,
            $relativePath,
            $mimeType,
            (int)$file['size']
        ]);

        set_flash('success', 'File "' . $originalName . '" berhasil dilampirkan!');
    } catch (PDOException $e) {
        // Cleanup file if DB insert fails
        @unlink($destination);
        set_flash('error', 'Gagal mencatat metadata file ke database: ' . $e->getMessage());
    }
} else {
    set_flash('error', 'Gagal memindahkan file yang diunggah ke folder penyimpanan.');
}

redirect('../note.php?id=' . $noteId . '#attachments');
