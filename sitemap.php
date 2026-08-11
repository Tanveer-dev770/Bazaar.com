<?php
/**
 * Sitemap.xml generator (dynamic).
 * Visit /sitemap.xml to regenerate with current products/categories/brands.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/xml; charset=UTF-8');

$base = rtrim(BASE_URL, '/');

$pages = ['', 'categories.php', 'search.php', 'deals.php', 'flash-sale.php', 'best-selling.php', 'new-arrivals.php', 'recommended.php'];

$urls = [];
foreach ($pages as $p) {
    $urls[] = $base . '/' . ($p === '' ? '' : $p);
}

try {
    $pdo = getDB();

    $rows = $pdo->query('SELECT id, slug, updated_at FROM products WHERE status = 1 ORDER BY id')->fetchAll();
    foreach ($rows as $r) {
        $urls[] = $base . '/product.php?id=' . (int)$r['id'];
    }

    $rows = $pdo->query('SELECT id, slug FROM categories WHERE status = 1 ORDER BY id')->fetchAll();
    foreach ($rows as $r) {
        $urls[] = $base . '/category.php?id=' . (int)$r['id'];
    }
} catch (Throwable $e) {
    // If DB unavailable, still emit static pages.
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '<url><loc>' . htmlspecialchars($u, ENT_XML1, 'UTF-8') . '</loc></url>' . "\n";
}
echo '</urlset>' . "\n";