<?php
/**
 * Admin - Delete brand (POST only).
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

$stmt = $pdo->prepare('SELECT * FROM brands WHERE id = ?');
$stmt->execute([$id]);
$brand = $stmt->fetch();
if (!$brand) {
    adminFlash('error', 'Brand not found.');
    header('Location: index.php');
    exit;
}

try {
    if ($brand['logo']) {
        adminDeleteUploaded($brand['logo']);
    }
    $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([$id]);
    adminFlash('success', 'Brand "' . $brand['name'] . '" deleted.');
} catch (Throwable $e) {
    adminFlash('error', 'Could not delete this brand.');
}

header('Location: index.php');
exit;