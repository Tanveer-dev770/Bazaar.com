<?php
/**
 * Secure customer logout.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$redirect = get('redirect') !== '' ? get('redirect') : 'index.php';

// Whitelist local redirect targets to avoid open redirects
if (!preg_match('#^[a-zA-Z0-9\-_/.\?=&]+$#', $redirect)) {
    $redirect = 'index.php';
}

// Preserve cart/wishlist? No - clear session fully for security.
logoutCustomer();

// Start a fresh session so flash works
session_start();
flash('info', 'You have been logged out.');
header('Location: ' . url($redirect));
exit;