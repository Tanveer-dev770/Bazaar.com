<?php
/**
 * Admin - Delete category (POST only).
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

$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
$stmt->execute([$id]);
$cat = $stmt->fetch();
if (!$cat) {
    adminFlash('error', 'Category not found.');
    header('Location: index.php');
    exit;
}

try {
    if ($cat['image']) {
        adminDeleteUploaded($cat['image']);
    }
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    adminFlash('success', 'Category "' . $cat['name'] . '" deleted.');
} catch (Throwable $e) {
    adminFlash('error', 'Could not delete this category. It may contain sub-categories or products.');
}

header('Location: index.php');
exit;