<?php
/**
 * Flash Sale page - countdown + discounted products.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_once __DIR__ . '/includes/listing-page.php';

renderListingPage(
    'Flash Sale',
    'Huge discounts on today\'s flash picks. Hurry, while stock lasts!',
    "p.is_flash_sale = 1 AND p.sale_price IS NOT NULL AND p.sale_price < p.price",
    'p.sold_count DESC, p.id DESC',
    true,
    'zap'
);