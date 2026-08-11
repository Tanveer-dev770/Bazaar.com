<?php
/**
 * Admin - Create product (uses shared _form.php).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$saveAction = 'create';
$productId = 0;
$existingImages = [];
$errors = [];
$form = [
    'name' => '', 'slug' => '', 'sku' => '', 'category_id' => 0, 'brand_id' => 0,
    'short_description' => '', 'description' => '', 'specifications' => '',
    'price' => '', 'sale_price' => '', 'cost_price' => '', 'stock' => 0,
    'low_stock_threshold' => 5, 'weight' => '', 'status' => 1,
    'is_featured' => 0, 'is_flash_sale' => 0, 'is_best_seller' => 0, 'is_new' => 1,
];

$adminTitle = 'Add Product';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_form.php';
require_once __DIR__ . '/../includes/footer.php';