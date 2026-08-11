<?php
/**
 * Product card include.
 * Usage: bazaar_product_card($product) where $product is a DB row
 * (should include `image` aliased from product_images).
 */

function bazaar_product_card(array $p): string
{
    $id        = (int)$p['id'];
    $name      = $p['name'] ?? '';
    $slug      = $p['slug'] ?? ('product-' . $id);
    $price     = productPrice($p);
    $orig      = productOriginalPrice($p);
    $disc      = productDiscountPercent($p);
    $rating    = (float)($p['rating_avg'] ?? 0);
    $reviews   = (int)($p['rating_count'] ?? 0);
    $inStock   = isInStock($p);
    $link      = url('product.php?id=' . $id);
    $image     = productImage($p);
    $wished    = inWishlist($id);
    $badges    = '';
    $out       = '';

    if ($disc > 0) {
        $badges .= '<span class="badge badge-discount">-' . $disc . '%</span>';
    }
    if (!empty($p['is_flash_sale'])) {
        $badges .= '<span class="badge badge-flash">Flash</span>';
    }
    if (!empty($p['is_new'])) {
        $badges .= '<span class="badge badge-new">New</span>';
    }
    if (!empty($p['is_featured'])) {
        $badges .= '<span class="badge badge-featured">Featured</span>';
    }

    $out .= '<article class="product-card" itemscope itemtype="https://schema.org/Product">';
    $out .= '<div class="product-media">';
    $out .= '<span class="product-badges">' . $badges . '</span>';
    $out .= '<button type="button" class="wish-btn' . ($wished ? ' active' : '') . '" data-wishlist-toggle="' . $id . '" aria-label="' . ($wished ? 'Remove from' : 'Add to') . ' wishlist" aria-pressed="' . ($wished ? 'true' : 'false') . '">' . bzIcon('heart') . '</button>';
    $out .= '<a href="' . e($link) . '" tabindex="-1" aria-label="' . e($name) . '">';
    $out .= '<img src="' . e($image) . '" alt="' . e($name) . '" loading="lazy" width="400" height="400" itemprop="image">';
    $out .= '</a>';
    $out .= '</div>';

    $out .= '<div class="product-body">';
    $out .= '<h3 class="product-title" itemprop="name"><a href="' . e($link) . '">' . e($name) . '</a></h3>';
    $out .= '<div class="product-rating">' . starsHtml($rating) . '<span>(' . $reviews . ')</span></div>';

    $out .= '<div class="product-price-row" itemprop="offers" itemscope itemtype="https://schema.org/Offer">';
    $out .= '<span class="price-current" itemprop="price" content="' . e(number_format($price, 2, '.', '')) . '">' . money($price) . '</span>';
    if ($disc > 0) {
        $out .= '<span class="price-original" aria-label="Original price">' . money($orig) . '</span>';
    }
    $out .= '</div>';

    $out .= '<div class="product-stock">' . ($inStock ? 'In stock' : 'Out of stock') . '</div>';

    $out .= '<div class="product-actions">';
    if ($inStock) {
        $out .= '<button type="button" class="add-cart-btn" data-add-to-cart="' . $id . '"><span data-icon="cart"></span><span class="btn-text">Add to Cart</span></button>';
    } else {
        $out .= '<button type="button" class="add-cart-btn" disabled aria-disabled="true"><span data-icon="cart"></span><span class="btn-text">Sold Out</span></button>';
    }
    $out .= '</div></div></article>';

    return $out;
}

/**
 * Render a grid of products with a passed array of product rows.
 */
function bazaar_product_grid(array $products, string $columnsClass = 'product-grid'): string
{
    if (empty($products)) {
        return '<p class="text-center muted">No products available right now.</p>';
    }
    $out = '<div class="' . e($columnsClass) . '">';
    foreach ($products as $p) {
        $out .= bazaar_product_card($p);
    }
    $out .= '</div>';
    return $out;
}