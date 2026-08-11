<?php
/**
 * Admin - Delete product (POST only).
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

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    adminFlash('error', 'Product not found.');
    header('Location: index.php');
    exit;
}

try {
    // Delete related images
    $imgStmt = $pdo->prepare('SELECT image FROM product_images WHERE product_id = ?');
    $imgStmt->execute([$id]);
    foreach ($imgStmt->fetchAll() as $img) {
        adminDeleteUploaded($img['image']);
    }

    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    adminFlash('success', 'Product "' . $product['name'] . '" deleted.');
} catch (Throwable $e) {
    error_log('Product delete error: ' . $e->getMessage());
    adminFlash('error', 'Could not delete the product. It may be referenced by orders.');
}

header('Location: index.php');
exit;