<?php
/**
 * Admin authentication bootstrap.
 * Guards admin pages. Include at the top of every admin page.
 */

require_once __DIR__ . '/../../config/config.php';

// Separate admin session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', SESSION_COOKIE_HTTPONLY ? '1' : '0');
    ini_set('session.cookie_samesite', SESSION_COOKIE_SAMESITE);
    session_name(ADMIN_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => ADMIN_SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => SESSION_COOKIE_SAMESITE,
    ]);
    session_start();
}

function db(): PDO
{
    return getDB();
}

// --- helpers used by admin pages (kept local to admin) ---
function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

function adminUser(): ?array
{
    if (!isAdminLoggedIn()) {
        return null;
    }
    static $admin = null;
    if ($admin === null) {
        try {
            $stmt = getDB()->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
            $stmt->execute([$_SESSION['admin_id']]);
            $row = $stmt->fetch();
            $admin = ($row && (int)$row['status'] === 1) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
    return $admin;
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function requireAdminRole(string $role): void
{
    $admin = adminUser();
    if (!$admin) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
    if ($admin['role'] !== 'super_admin' && $admin['role'] !== $role) {
        http_response_code(403);
        die('Access denied for your role.');
    }
}

function adminCsrfToken(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function adminCsrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(adminCsrfToken()) . '">';
}

function adminVerifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals($_SESSION['admin_csrf'] ?? '', $token);
}

function adminRequireCsrf(): void
{
    if (!adminVerifyCsrf()) {
        http_response_code(419);
        exit('Invalid CSRF token. Please go back and try again.');
    }
}

function adminFlash(string $type, string $message): void
{
    $_SESSION['admin_flash'][] = ['type' => $type, 'message' => $message];
}

function adminFlashHtml(): string
{
    if (empty($_SESSION['admin_flash'])) {
        return '';
    }
    $out = '';
    foreach ($_SESSION['admin_flash'] as $f) {
        $type = in_array($f['type'], ['success', 'error', 'info', 'warning'], true) ? $f['type'] : 'info';
        $out .= '<div class="admin-alert ' . $type . '">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['admin_flash']);
    return $out;
}

function adminLogout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function adminPost(string $key, $default = ''): string
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : (string)$default;
}

function adminGet(string $key, $default = ''): string
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : (string)$default;
}

function adminIsPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function adminMoney($amount): string
{
    return getSetting('currency_symbol', '৳') . ' ' . number_format((float)$amount, 2);
}

function adminClientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidate = trim((string)end($parts));
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            $ip = $candidate;
        }
    }
    return $ip;
}

/**
 * Upload validation for admin image uploads.
 * Returns [success(bool), path(string), message(string)]
 */
function adminUploadImage(array $file, string $subdir = 'products'): array
{
    if (!isset($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [false, '', 'No file selected.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, '', 'Upload failed with code ' . (int)$file['error'] . '.'];
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return [false, '', 'File is too large. Max size is ' . round(MAX_UPLOAD_SIZE / 1024 / 1024) . ' MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        return [false, '', 'Only JPG, PNG, WEBP and GIF images are allowed.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) {
        return [false, '', 'Invalid file extension.'];
    }

    $targetDir = UPLOADS_PATH . '/' . $subdir;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    // Secure unique filename
    $filename = substr(md5(random_bytes(16)), 0, 8) . '-' . time() . '.' . $ext;
    $destination = $targetDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [false, '', 'Could not save the uploaded file.'];
    }

    // Reject PHP within uploads (do not allow PHP to execute here)
    file_put_contents($targetDir . '/index.html', '');
    @touch($targetDir . '/.htaccess');
    if (is_writable($targetDir)) {
        @file_put_contents($targetDir . '/.htaccess', "Options -Indexes\nphp_flag engine off\nRemoveHandler .php .phtml .php3 .php4 .php5 .php7 .phps\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7)\">\n    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n</FilesMatch>\n");
    }

    return [true, 'uploads/' . $subdir . '/' . $filename, 'Uploaded successfully.'];
}

/**
 * Remove an uploaded image safely (only within uploads dir).
 */
function adminDeleteUploaded(?string $path): void
{
    if ($path && strpos($path, 'uploads/') === 0) {
        $full = ROOT_PATH . '/' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}