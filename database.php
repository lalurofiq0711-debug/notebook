<?php
/**
 * MyNotebook - Database Configuration & Global Helpers
 * Secure PDO connection with prepared statements & security utilities
 */

// Start session securely if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials (Default for Laragon / XAMPP)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'mynotebook_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Directory Paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Create upload directory if it doesn't exist
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}

// Establish PDO Database Connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Elegant fallback UI if database connection fails
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Error - MyNotebook</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #fbfbfa; color: #37352f; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; box-sizing: border-box; }
            .error-card { background: #ffffff; border: 1px solid #e9e9e7; border-radius: 8px; padding: 32px; max-width: 520px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
            h2 { margin-top: 0; color: #eb5757; font-size: 1.25rem; display: flex; align-items: center; gap: 8px; }
            p { font-size: 0.95rem; line-height: 1.6; color: #5f5e5b; }
            code { background: #f1f1ef; padding: 2px 6px; border-radius: 4px; font-size: 0.88rem; font-family: monospace; }
            .steps { background: #f7f6f3; border-radius: 6px; padding: 16px 20px; margin: 16px 0; font-size: 0.9rem; }
            .steps ol { margin: 0; padding-left: 20px; }
            .steps li { margin-bottom: 6px; }
        </style>
    </head>
    <body>
        <div class="error-card">
            <h2>⚠️ Gagal Terhubung ke Database</h2>
            <p>Aplikasi tidak dapat terhubung ke MySQL Database <code><?= htmlspecialchars(DB_NAME) ?></code>.</p>
            <div class="steps">
                <strong>Langkah Penyelesaian:</strong>
                <ol>
                    <li>Pastikan MySQL di <strong>Laragon / XAMPP</strong> sudah berjalan (Status: Started).</li>
                    <li>Buka <strong>phpMyAdmin</strong> atau HeidiSQL.</li>
                    <li>Import file <code>database.sql</code> yang tersedia di root proyek.</li>
                    <li>Cek kembali konfigurasi di file <code>config/database.php</code>.</li>
                </ol>
            </div>
            <p style="font-size:0.8rem; color:#9b9a97;">Pesan Sistem: <?= htmlspecialchars($e->getMessage()) ?></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// =====================================================
// HELPER FUNCTIONS & SECURITY UTILITIES
// =====================================================

/**
 * Sanitize output string to prevent XSS (Cross-Site Scripting)
 */
function e($string): string {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF Token and store in session
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field
 */
function csrf_input(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Verify CSRF Token from POST request
 */
function verify_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Set flash message for user notification
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'error', 'info', 'warning'
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash message
 */
function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirect to specific relative URL
 */
function redirect(string $path): void {
    header("Location: " . $path);
    exit;
}

/**
 * Format bytes into human readable format (KB, MB, GB)
 */
function format_bytes(int $bytes, int $precision = 1): string {
    if ($bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes, 1024));
    return round($bytes / pow(1024, $i), $precision) . ' ' . ($units[$i] ?? 'B');
}

/**
 * Format timestamp into Indonesian human readable date
 */
function format_date(?string $timestamp): string {
    if (!$timestamp) return '-';
    $time = strtotime($timestamp);
    if (!$time) return '-';
    
    // Relative time for today
    $diff = time() - $time;
    if ($diff < 60) {
        return 'Baru saja';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    } elseif ($diff < 86400 && date('Y-m-d', $time) === date('Y-m-d')) {
        return 'Hari ini, ' . date('H:i', $time);
    }
    
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    
    $m = (int)date('n', $time);
    return date('d', $time) . ' ' . $months[$m] . ' ' . date('Y, H:i', $time);
}

/**
 * Get category color and styling
 */
function get_category_badge_style(string $name): array {
    $styles = [
        'Personal'  => ['bg' => '#f3e8ff', 'color' => '#7e22ce', 'border' => '#e9d5ff'],
        'College'   => ['bg' => '#e0f2fe', 'color' => '#0369a1', 'border' => '#bae6fd'],
        'Ideas'     => ['bg' => '#dcfce7', 'color' => '#15803d', 'border' => '#bbf7d0'],
        'Projects'  => ['bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a'],
        'Important' => ['bg' => '#fee2e2', 'color' => '#b91c1c', 'border' => '#fecaca'],
    ];
    return $styles[$name] ?? ['bg' => '#f3f4f6', 'color' => '#4b5563', 'border' => '#e5e7eb'];
}
