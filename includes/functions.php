<?php
/**
 * Shared helper functions for the public site.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// ---------------------------------------------------------------
// Output escaping (XSS protection)
// ---------------------------------------------------------------
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function escAttr($value): string
{
    return e($value);
}

// ---------------------------------------------------------------
// Input helpers (never trust user input)
// ---------------------------------------------------------------
function post(string $key, $default = ''): string
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : (string)$default;
}

function get(string $key, $default = ''): string
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : (string)$default;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function requestUri(): string
{
    return $_SERVER['REQUEST_URI'] ?? '/';
}

// ---------------------------------------------------------------
// CSRF protection
// ---------------------------------------------------------------
function csrfToken(): string
{
    if (empty($_SESSION[CSRF_KEY])) {
        $_SESSION[CSRF_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_KEY];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals($_SESSION[CSRF_KEY] ?? '', $token);
}

function requireCsrf(): void
{
    if (!verifyCsrf()) {
        http_response_code(419);
        exit('Session expired or invalid request token. Please go back and try again.');
    }
}

// ---------------------------------------------------------------
// Settings helpers
// ---------------------------------------------------------------
function getSetting(string $key, $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        try {
            $rows = getDB()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
            $cache = [];
            foreach ($rows as $r) {
                $cache[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return isset($cache[$key]) && $cache[$key] !== '' ? (string)$cache[$key] : (string)$default;
}

function currencySymbol(): string
{
    return getSetting('currency_symbol', '৳');
}

function money($amount): string
{
    return currencySymbol() . ' ' . number_format((float)$amount, 0);
}

function moneyDecimal($amount): string
{
    return currencySymbol() . ' ' . number_format((float)$amount, 2);
}

// ---------------------------------------------------------------
// URL helpers
// ---------------------------------------------------------------
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function currentUrl(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . ($_SERVER['REQUEST_URI'] ?? '/');
}

function canonicalUrl(): string
{
    return currentUrl();
}

// ---------------------------------------------------------------
// Slug + product helpers
// ---------------------------------------------------------------
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . time();
}

function productPrice(array $p): float
{
    return ($p['sale_price'] !== null && (float)$p['sale_price'] > 0 && (float)$p['sale_price'] < (float)$p['price'])
        ? (float)$p['sale_price']
        : (float)$p['price'];
}

function productOriginalPrice(array $p): float
{
    return (float)$p['price'];
}

function productDiscountPercent(array $p): int
{
    $orig = (float)$p['price'];
    $now  = productPrice($p);
    if ($orig <= 0 || $now >= $orig) {
        return 0;
    }
    return (int)round((($orig - $now) / $orig) * 100);
}

function hasDiscount(array $p): bool
{
    return productDiscountPercent($p) > 0;
}

function stockLevel(array $p): int
{
    return (int)$p['stock'];
}

function isInStock(array $p): bool
{
    return stockLevel($p) > 0;
}

/**
 * Primary product image or a generated placeholder.
 */
function productImage(array $p): string
{
    if (!empty($p['image'])) {
        $path = ROOT_PATH . '/' . $p['image'];
        if (is_file($path)) {
            return BASE_URL . '/' . $p['image'];
        }
    }
    $text = mb_substr($p['name'], 0, 18);
    return BASE_URL . '/placeholder.php?text=' . rawurlencode($text) . '&label=' . rawurlencode($p['slug']);
}

function categoryImage(array $c): string
{
    if (!empty($c['image'])) {
        $path = ROOT_PATH . '/' . $c['image'];
        if (is_file($path)) {
            return BASE_URL . '/' . $c['image'];
        }
    }
    return BASE_URL . '/placeholder.php?text=' . rawurlencode($c['name']) . '&label=' . rawurlencode($c['slug']) . '&bg=ff9800&fg=ffffff';
}

function bannerImage(array $b): string
{
    if (!empty($b['image'])) {
        $path = ROOT_PATH . '/' . $b['image'];
        if (is_file($path)) {
            return BASE_URL . '/' . $b['image'];
        }
    }
    return BASE_URL . '/placeholder.php?text=' . rawurlencode($b['title'] ?? 'Banner') . '&w=1200&h=400&bg=ff6b00&fg=ffffff';
}

// ---------------------------------------------------------------
// Ratings
// ---------------------------------------------------------------
function starsHtml(float $rating): string
{
    $out = '<span class="stars" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i - 0.25) {
            $out .= '<svg class="star star-full" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>';
        } elseif ($rating >= $i - 0.75) {
            $out .= '<svg class="star star-half" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="hg' . $i . '"><stop offset="50%" stop-color="currentColor"/><stop offset="50%" stop-color="#d9d9d9"/></linearGradient></defs><path fill="url(#hg' . $i . ')" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>';
        } else {
            $out .= '<svg class="star star-empty" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>';
        }
    }
    return $out . '</span>';
}

// ---------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashHtml(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $out = '<div class="flash-messages">';
    foreach ($_SESSION['flash'] as $f) {
        $type = in_array($f['type'], ['success', 'error', 'info', 'warning'], true) ? $f['type'] : 'info';
        $out .= '<div class="flash flash-' . $type . '" role="alert">'
              . '<span>' . e($f['message']) . '</span>'
              . '<button type="button" class="flash-close" aria-label="Dismiss">&times;</button>'
              . '</div>';
    }
    $out .= '</div>';
    unset($_SESSION['flash']);
    return $out;
}

// ---------------------------------------------------------------
// Inline SVG icon helper (consistent style, server-side rendering)
// ---------------------------------------------------------------
function bzIcon(string $name): string
{
    $icons = [
        'search' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>',
        'cart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1.5"/><circle cx="19" cy="21" r="1.5"/><path d="M1 1h4l2.5 13.5a2 2 0 0 0 2 1.5h9.5a2 2 0 0 0 2-1.6L23 6H6"/></svg>',
        'user' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'heart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
        'menu' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        'chevronLeft' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>',
        'chevronRight' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>',
        'chevronDown' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
        'trash' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
        'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
        'star' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>',
        'grid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
        'truck' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        'refresh' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>',
        'tag' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        'zap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        'gift' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>',
        'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
        'box' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        'layers' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'image' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>',
        'percent' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>',
        'chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'logout' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        'eye' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
        'edit' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
        'plus' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        'doc' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        'phone' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
        'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
        'wallet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>',
        'alert' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        'list' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>',
        'shield-check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
    ];

    return $icons[$name] ?? '';
}

// ---------------------------------------------------------------
// Cart helpers (session for guests, DB for logged-in users)
// ---------------------------------------------------------------
function cartCount(): int
{
    if (isLoggedIn()) {
        try {
            $stmt = getDB()->prepare('SELECT COALESCE(SUM(quantity),0) AS c FROM cart WHERE user_id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
    $items = $_SESSION['cart'] ?? [];
    $count = 0;
    foreach ($items as $it) {
        $count += (int)($it['qty'] ?? 1);
    }
    return $count;
}

/**
 * Get cart as array of ['product' => row, 'qty' => int, 'line_total' => float, 'key' => id].
 */
function cartItems(): array
{
    $result = [];
    if (isLoggedIn()) {
        try {
            $stmt = getDB()->prepare(
                'SELECT c.product_id, c.quantity, p.*, pi.image
                 FROM cart c
                 JOIN products p ON p.id = c.product_id
                 LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
                 WHERE c.user_id = ?
                 ORDER BY c.created_at DESC'
            );
            $stmt->execute([$_SESSION['user_id']]);
            $rows = $stmt->fetchAll();
            foreach ($rows as $row) {
                if ((int)$row['status'] !== 1) {
                    continue;
                }
                $price = productPrice($row);
                $qty = (int)$row['quantity'];
                $result[] = [
                    'key'        => (int)$row['product_id'],
                    'qty'        => $qty,
                    'price'      => $price,
                    'line_total' => $price * $qty,
                    'product'    => $row,
                ];
            }
        } catch (Throwable $e) {
            return [];
        }
    } else {
        foreach (($_SESSION['cart'] ?? []) as $key => $item) {
            $pid = (int)($item['product_id'] ?? $key);
            try {
                $stmt = getDB()->prepare(
                    'SELECT p.*, pi.image
                     FROM products p
                     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
                     WHERE p.id = ? AND p.status = 1'
                );
                $stmt->execute([$pid]);
                $row = $stmt->fetch();
            } catch (Throwable $e) {
                $row = false;
            }
            if (!$row) {
                continue;
            }
            $price = productPrice($row);
            $qty = max(1, (int)($item['qty'] ?? 1));
            $result[] = [
                'key'        => $pid,
                'qty'        => $qty,
                'price'      => $price,
                'line_total' => $price * $qty,
                'product'    => $row,
            ];
        }
    }
    return $result;
}

function cartSubtotal(): float
{
    $total = 0;
    foreach (cartItems() as $it) {
        $total += $it['line_total'];
    }
    return $total;
}

// ---------------------------------------------------------------
// Wishlist helpers
// ---------------------------------------------------------------
function wishlistIds(): array
{
    if (isLoggedIn()) {
        try {
            $stmt = getDB()->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {
            return [];
        }
    }
    return array_map('intval', $_SESSION['wishlist'] ?? []);
}

function inWishlist(int $productId): bool
{
    return in_array($productId, wishlistIds(), true);
}

function wishlistCount(): int
{
    return count(wishlistIds());
}

// ---------------------------------------------------------------
// Page metadata
// ---------------------------------------------------------------
function pageTitle(string $title): string
{
    $site = getSetting('site_name', APP_NAME);
    return $title !== '' ? $title . ' - ' . $site : $site;
}

// ---------------------------------------------------------------
// Flash sale countdown (returns seconds until the promo ends)
// ---------------------------------------------------------------
function flashSaleEndsAt(): int
{
    // Flash sales run from 00:00 to 23:59 of the current day
    return (int)strtotime(date('Y-m-d 23:59:59'));
}

// ---------------------------------------------------------------
// Simple CSV-safe export helper (admin)
// ---------------------------------------------------------------
function csvRow(array $fields): string
{
    $out = [];
    foreach ($fields as $f) {
        $f = (string)$f;
        if (preg_match('/["\n,;]/', $f)) {
            $f = '"' . str_replace('"', '""', $f) . '"';
        }
        $out[] = $f;
    }
    return implode(',', $out) . "\n";
}

// ---------------------------------------------------------------
// Basic rate limiting for login forms
// ---------------------------------------------------------------
function tooManyAttempts(string $identifier, int $max = 5, int $windowSec = 600): bool
{
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > (NOW() - INTERVAL ' . (int)$windowSec . ' SECOND)');
        $stmt->execute([$identifier]);
        return (int)$stmt->fetchColumn() >= $max;
    } catch (Throwable $e) {
        return false;
    }
}

function recordAttempt(string $identifier, string $ip): void
{
    try {
        $stmt = getDB()->prepare('INSERT INTO login_attempts (identifier, ip_address) VALUES (?, ?)');
        $stmt->execute([$identifier, $ip]);
    } catch (Throwable $e) {
        // ignore
    }
}

function clearAttempts(string $identifier): void
{
    try {
        $stmt = getDB()->prepare('DELETE FROM login_attempts WHERE identifier = ?');
        $stmt->execute([$identifier]);
    } catch (Throwable $e) {
        // ignore
    }
}

function clientIp(): string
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
