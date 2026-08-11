<?php
/**
 * Best Selling page - ordered by sales/popularity.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_once __DIR__ . '/includes/listing-page.php';

renderListingPage(
    'Best Sellers',
    'The most popular products our customers love.',
    'p.sold_count > 0',
    'p.sold_count DESC, p.rating_avg DESC, p.id DESC',
    false,
    'truck'
);