<?php
/**
 * Admin - Edit product (uses shared _form.php).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    adminFlash('error', 'Product not found.');
    header('Location: index.php');
    exit;
}

$saveAction = 'edit';
$productId = $id;
$errors = [];
$form = [
    'name' => $product['name'],
    'slug' => $product['slug'],
    'sku' => $product['sku'] ?? '',
    'category_id' => (int)$product['category_id'],
    'brand_id' => (int)($product['brand_id'] ?? 0),
    'short_description' => $product['short_description'] ?? '',
    'description' => $product['description'] ?? '',
    'specifications' => $product['specifications'] ?? '',
    'price' => $product['price'],
    'sale_price' => $product['sale_price'] ?? '',
    'cost_price' => $product['cost_price'] ?? '',
    'stock' => (int)$product['stock'],
    'low_stock_threshold' => (int)$product['low_stock_threshold'],
    'weight' => $product['weight'] ?? '',
    'status' => (int)$product['status'],
    'is_featured' => (int)$product['is_featured'],
    'is_flash_sale' => (int)$product['is_flash_sale'],
    'is_best_seller' => (int)$product['is_best_seller'],
    'is_new' => (int)$product['is_new'],
];

$stmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC');
$stmt->execute([$id]);
$existingImages = $stmt->fetchAll();

$adminTitle = 'Edit Product';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_form.php';
require_once __DIR__ . '/../includes/footer.php';