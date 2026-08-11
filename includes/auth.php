<?php
/**
 * Session bootstrap + customer authentication helpers.
 * Every public page should include this file first.
 */

require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', SESSION_COOKIE_HTTPONLY ? '1' : '0');
    ini_set('session.cookie_samesite', SESSION_COOKIE_SAMESITE);
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => SESSION_COOKIE_HTTPONLY,
        'samesite' => SESSION_COOKIE_SAMESITE,
    ]);
    session_start();

    // Regenerate id on login/privilege changes is handled in auth pages.
    if (empty($_SESSION['started_at'])) {
        $_SESSION['started_at'] = time();
        session_regenerate_id(true);
    }
}

/**
 * Is a customer currently logged in?
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Current customer array or null.
 */
function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$_SESSION['user_id']]);
            $row = $stmt->fetch();
            $user = ($row && (int)$row['status'] === 1) ? $row : null;
            if ($user === null) {
                session_unset();
                session_destroy();
            }
        } catch (Throwable $e) {
            return null;
        }
    }
    return $user;
}

/**
 * Login a customer, regenerating the session id.
 */
function loginCustomer(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $stmt->execute([$userId]);
    } catch (Throwable $e) {
        // non fatal
    }
}

/**
 * Logout a customer (secure logout).
 */
function logoutCustomer(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Require login; redirect otherwise.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? BASE_URL;
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}
