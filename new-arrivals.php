<?php
/**
 * New Arrivals page - recently added products.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_once __DIR__ . '/includes/listing-page.php';

renderListingPage(
    'New Arrivals',
    'Fresh products just added to the store.',
    'p.is_new = 1',
    'p.created_at DESC, p.id DESC',
    false,
    'zap'
);