<?php
/**
 * AJAX review submission.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isPost()) {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();
requireCsrf();

$productId = (int)post('product_id', 0);
$rating = (int)post('rating', 0);
$title = mb_substr(trim(post('title')), 0, 200);
$review = mb_substr(trim(post('review')), 0, 4000);

if ($productId <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['ok' => false, 'message' => 'Invalid rating.']);
    exit;
}
if ($review === '') {
    echo json_encode(['ok' => false, 'message' => 'Please write your review.']);
    exit;
}

try {
    $pdo = getDB();

    // Verify product exists + active
    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ? AND status = 1');
    $stmt->execute([$productId]);
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'message' => 'Product not found.']);
        exit;
    }

    // Prevent duplicate reviews from the same user for the same product
    $stmt = $pdo->prepare('SELECT id FROM reviews WHERE product_id = ? AND user_id = ?');
    $stmt->execute([$productId, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        echo json_encode(['ok' => false, 'message' => 'You have already reviewed this product.']);
        exit;
    }

    $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, title, review, status) VALUES (?, ?, ?, ?, ?, 1)')
        ->execute([$productId, $_SESSION['user_id'], $rating, $title, $review]);

    // Update aggregate rating
    $pdo->prepare(
        'UPDATE products p
         SET rating_avg = (SELECT ROUND(AVG(rating), 2) FROM reviews WHERE product_id = p.id AND status = 1),
             rating_count = (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 1)
         WHERE p.id = ?'
    )->execute([$productId]);

    echo json_encode(['ok' => true, 'message' => 'Review submitted.']);
    exit;
} catch (Throwable $e) {
    error_log('Review submit error: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'message' => 'Could not submit review.']);
    exit;
}