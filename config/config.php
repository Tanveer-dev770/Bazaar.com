<?php
/**
 * Global configuration for Bazaar e-commerce marketplace.
 * Edit these values to match your local environment.
 */

// ---------------------------------------------------------------
// Environment
// ---------------------------------------------------------------
define('ENVIRONMENT', 'development');          // development | production
define('BASE_URL', 'http://localhost/bazaar');  // Site base URL (no trailing slash)
define('APP_NAME', 'Bazaar');
define('APP_VERSION', '1.0.0');

// ---------------------------------------------------------------
// Database
// ---------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'bazaar_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------
// Paths
// ---------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));            // /project-root
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

// ---------------------------------------------------------------
// Security
// ---------------------------------------------------------------
define('CSRF_KEY', 'bazaar_csrf');
define('SESSION_NAME', 'bazaar_session');
define('SESSION_LIFETIME', 86400 * 7);           // 7 days
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SAMESITE', 'Lax');
define('ADMIN_SESSION_NAME', 'bazaar_admin_session');
define('ADMIN_SESSION_LIFETIME', 86400 * 2);     // 2 days

// ---------------------------------------------------------------
// Uploads
// ---------------------------------------------------------------
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);      // 5 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp', 'gif']);

// ---------------------------------------------------------------
// Pagination
// ---------------------------------------------------------------
define('PRODUCTS_PER_PAGE', 20);
define('ADMIN_PER_PAGE', 15);

// ---------------------------------------------------------------
// Timezone
// ---------------------------------------------------------------
date_default_timezone_set('Asia/Dhaka');

// ---------------------------------------------------------------
// Error reporting (development only)
// ---------------------------------------------------------------
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/security-logs/php-error.log');
}
