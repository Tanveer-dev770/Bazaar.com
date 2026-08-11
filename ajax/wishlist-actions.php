<?php
/**
 * AJAX wishlist toggle (add/remove).
 * Logged-in users -> database. Guests -> session (prompt to log in is shown client-side once action exists).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isPost()) {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

requireCsrf();

$productId = (int)post('product_id', 0);
if ($productId <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid product.']);
    exit;
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ? AND status = 1');
    $stmt->execute([$productId]);
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'message' => 'Product not found.']);
        exit;
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'message' => 'An error occurred.']);
    exit;
}

if (isLoggedIn()) {
    $stmt = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?');
    $stmt->execute([$_SESSION['user_id'], $productId]);
    $exists = $stmt->fetch();

    if ($exists) {
        $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?')->execute([$_SESSION['user_id'], $productId]);
        $added = false;
    } else {
        $pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)')->execute([$_SESSION['user_id'], $productId]);
        $added = true;
    }
    echo json_encode(['ok' => true, 'added' => $added, 'count' => wishlistCount(), 'login_required' => false]);
    exit;
}

// Guest: session-based wishlist
$list = $_SESSION['wishlist'] ?? [];
if (in_array($productId, $list, true)) {
    $list = array_diff($list, [$productId]);
    $added = false;
} else {
    $list[] = $productId;
    $added = true;
}
$_SESSION['wishlist'] = array_values($list);
echo json_encode(['ok' => true, 'added' => $added, 'count' => count($list), 'login_required' => false]);