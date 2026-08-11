<?php
/**
 * Admin - Delete coupon (POST only).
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

$stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
$stmt->execute([$id]);
$coupon = $stmt->fetch();
if (!$coupon) {
    adminFlash('error', 'Coupon not found.');
    header('Location: index.php');
    exit;
}

$pdo->prepare('DELETE FROM coupons WHERE id = ?')->execute([$id]);
adminFlash('success', 'Coupon "' . $coupon['code'] . '" deleted.');

header('Location: index.php');
exit;