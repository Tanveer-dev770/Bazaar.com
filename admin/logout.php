<?php
/**
 * Admin logout (secure).
 */

require_once __DIR__ . '/includes/auth.php';

adminLogout();

// Restart session for flash message
session_name(ADMIN_SESSION_NAME);
session_start();
adminFlash('success', 'You have been logged out.');
header('Location: ' . BASE_URL . '/admin/login.php');
exit;