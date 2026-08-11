<?php
/**
 * Recommended page - personalized recommendations using basic logic:
 *   viewed products, purchased product categories, popular/rated products.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_once __DIR__ . '/includes/listing-page.php';

$pdo = getDB();

// ---------- Recommendation query builder ----------
$recomExtra = '';
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user_id'];

    // Categories the user has viewed or bought from
    $catStmt = $pdo->prepare(
        "SELECT category_id, SUM(weight) AS w FROM (
            SELECT p.category_id, 3 AS weight FROM viewed_products v JOIN products p ON p.id = v.product_id WHERE v.user_id = ?
            UNION ALL
            SELECT p.category_id, 5 AS weight FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id WHERE o.user_id = ?
         ) t GROUP BY category_id ORDER BY w DESC LIMIT 5"
    );
    $catStmt->execute([$uid, $uid]);
    $favCats = array_map(fn($r) => (int)$r['category_id'], $catStmt->fetchAll());

    if ($favCats) {
        $recomExtra = 'p.category_id IN (' . implode(',', $favCats) . ')';
    }

    // Record this visit so recommendations improve (recorded in product page too)
}

// Fallback: featured + top rated
$recomExtra = $recomExtra !== '' ? $recomExtra : 'p.is_featured = 1';
$recomOrder = 'p.sold_count DESC, p.rating_avg DESC, p.id DESC';

renderListingPage(
    'Recommended for You',
    isLoggedIn() ? 'Picked based on what you have viewed and bought.' : 'Top rated picks, selected for every shopper.',
    $recomExtra,
    $recomOrder,
    false,
    'heart'
);