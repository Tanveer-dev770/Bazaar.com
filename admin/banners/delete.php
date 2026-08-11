<?php
/**
 * Admin - Delete banner (POST only).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

if (!adminIsPost()) {
    header('Location: index.php');
    exit;
}
adminRequireCsrf();

$id = (int)adminPost('id', 0);
$pdo = getDB();

$stmt = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
$stmt->execute([$id]);
$banner = $stmt->fetch();
if (!$banner) {
    adminFlash('error', 'Banner not found.');
    header('Location: index.php');
    exit;
}

if ($banner['image']) {
    adminDeleteUploaded($banner['image']);
}
$pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([$id]);
adminFlash('success', 'Banner deleted.');

header('Location: index.php');
exit;