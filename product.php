<?php
/**
 * Product details page with gallery, reviews, related products, JSON-LD.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product-card.php';

$id = (int)get('id', 0);
$pdo = getDB();

$stmt = $pdo->prepare(
    "SELECT p.*, b.name AS brand_name, c.name AS category_name, c.parent_id AS category_parent_id, pi.image
     FROM products p
     LEFT JOIN brands b ON b.id = p.brand_id
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
     WHERE p.id = ? AND p.status = 1"
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// Bump view count and record view for recommendations
$pdo->prepare('UPDATE products SET viewed_count = viewed_count + 1 WHERE id = ?')->execute([$id]);
try {
    $pdo->prepare('INSERT INTO viewed_products (user_id, session_id, product_id) VALUES (?, ?, ?)')
        ->execute([isLoggedIn() ? (int)$_SESSION['user_id'] : null, session_id(), $id]);
} catch (Throwable $e) {
    // ignore
}

// Gallery images
$stmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC');
$stmt->execute([$id]);
$images = $stmt->fetchAll();
if (empty($images)) {
    $images = [[
        'image' => productImage($product),
        'is_primary' => 1,
    ]];
}

// Reviews
$stmt = $pdo->prepare(
    "SELECT r.*, u.full_name FROM reviews r LEFT JOIN users u ON u.id = r.user_id WHERE r.product_id = ? AND r.status = 1 ORDER BY r.created_at DESC LIMIT 20"
);
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

// Related products (same category)
$stmt = $pdo->prepare(
    "SELECT p.*, pi.image FROM products p
     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
     WHERE p.category_id = ? AND p.id <> ? AND p.status = 1
     ORDER BY p.sold_count DESC LIMIT 8"
);
$stmt->execute([$product['category_id'], $id]);
$related = $stmt->fetchAll();

// Recommended products (same brand or popular)
$stmt = $pdo->prepare(
    "SELECT p.*, pi.image FROM products p
     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
     WHERE (p.brand_id = ? OR p.is_featured = 1) AND p.id <> ? AND p.status = 1
     ORDER BY p.sold_count DESC, p.rating_avg DESC LIMIT 8"
);
$stmt->execute([$product['brand_id'] ?? 0, $id]);
$recommended = $stmt->fetchAll();

// Data for page
$price = productPrice($product);
$orig  = productOriginalPrice($product);
$disc  = productDiscountPercent($product);
$rating = (float)$product['rating_avg'];
$reviewsCount = (int)$product['rating_count'];
$inStock = isInStock($product);
$wished = inWishlist($id);

$pageTitle = $product['name'];
$metaDescription = $product['short_description'] ?: mb_substr(strip_tags((string)$product['description']), 0, 155);

// JSON-LD structured data
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['name'],
    'image' => productImage($product),
    'description' => $metaDescription,
    'sku' => $product['sku'],
    'brand' => $product['brand_name'] ? ['@type' => 'Brand', 'name' => $product['brand_name']] : null,
    'offers' => [
        '@type' => 'Offer',
        'url' => currentUrl(),
        'priceCurrency' => getSetting('currency_code', 'BDT'),
        'price' => number_format($price, 2, '.', ''),
        'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'itemCondition' => 'https://schema.org/NewCondition',
    ],
    'aggregateRating' => $reviewsCount > 0 ? [
        '@type' => 'AggregateRating',
        'ratingValue' => number_format($rating, 1, '.', ''),
        'reviewCount' => $reviewsCount,
    ] : null,
];
$specs = $product['specifications'] ? json_decode((string)$product['specifications'], true) : null;
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<script type="application/ld+json"><?php echo json_encode($jsonLd, JSON_UNESCAPED_SLASHES); ?></script>

<main id="main-content">
  <div class="page-head">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo e(url('index.php')); ?>">Home</a>
        <span class="sep">/</span>
        <a href="<?php echo e(url('categories.php')); ?>">Categories</a>
        <span class="sep">/</span>
        <a href="<?php echo e(url('category.php?id=' . (int)$product['category_id'])); ?>"><?php echo e($product['category_name']); ?></a>
        <span class="sep">/</span>
        <span aria-current="page"><?php echo e(mb_substr($product['name'], 0, 40)); ?></span>
      </nav>
    </div>
  </div>

  <div class="container">
    <div class="pd-layout">

      <!-- Gallery -->
      <div class="pd-gallery">
        <div class="pd-main">
          <img id="pdMainImage" src="<?php echo e($images[0]['image'] ? BASE_URL . '/' . $images[0]['image'] : productImage($product)); ?>"
               alt="<?php echo e($product['name']); ?>" itemprop="image" width="600" height="600">
          <span class="product-badges">
            <?php if ($disc > 0): ?><span class="badge badge-discount">-<?php echo (int)$disc; ?>%</span><?php endif; ?>
            <?php if (!empty($product['is_flash_sale'])): ?><span class="badge badge-flash">Flash</span><?php endif; ?>
          </span>
        </div>
        <?php if (count($images) > 1): ?>
        <div class="pd-thumbs" role="tablist" aria-label="Product images">
          <?php foreach ($images as $i => $img):
            $src = $img['image'] ? BASE_URL . '/' . $img['image'] : productImage($product);
          ?>
          <button type="button" class="pd-thumb<?php echo $i === 0 ? ' active' : ''; ?>" data-full="<?php echo e($src); ?>" aria-label="View image <?php echo $i + 1; ?>">
            <img src="<?php echo e($src); ?>" alt="Thumbnail <?php echo $i + 1; ?>" loading="lazy" width="74" height="74">
          </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Info -->
      <div class="pd-info" itemscope itemtype="https://schema.org/Product">
        <h1 class="pd-title" itemprop="name"><?php echo e($product['name']); ?></h1>

        <div class="pd-rating-row">
          <?php echo starsHtml($rating); ?>
          <span><?php echo e(number_format($rating, 1)); ?></span>
          <span class="muted">(<?php echo (int)$reviewsCount; ?> reviews)</span>
          <?php if ($product['sku']): ?><span class="muted" style="margin-left:auto;">SKU: <?php echo e($product['sku']); ?></span><?php endif; ?>
        </div>

        <div class="pd-price-box" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
          <span class="pd-price" itemprop="price" content="<?php echo e(number_format($price, 2, '.', '')); ?>"><?php echo money($price); ?></span>
          <?php if ($disc > 0): ?>
            <span class="pd-price-orig"><?php echo money($orig); ?></span>
            <span class="pd-discount">-<?php echo (int)$disc; ?>%</span>
          <?php endif; ?>
        </div>
        <?php if ($disc > 0): ?>
        <p class="pd-save">You save <?php echo money($orig - $price); ?> on this purchase</p>
        <?php endif; ?>

        <div class="pd-meta">
          <div class="meta-row"><span class="meta-key">Availability</span>
            <span class="meta-val">
              <?php if ($inStock && stockLevel($product) <= (int)$product['low_stock_threshold']): ?>
                <span class="stock-low">Only <?php echo (int)$product['stock']; ?> left in stock</span>
              <?php elseif ($inStock): ?>
                <span class="stock-in">In stock (<?php echo (int)$product['stock']; ?> available)</span>
              <?php else: ?>
                <span class="stock-out">Out of stock</span>
              <?php endif; ?>
            </span>
          </div>
          <?php if ($product['brand_name']): ?>
          <div class="meta-row"><span class="meta-key">Brand</span><span class="meta-val" itemprop="brand"><?php echo e($product['brand_name']); ?></span></div>
          <?php endif; ?>
          <?php if ($product['weight']): ?>
          <div class="meta-row"><span class="meta-key">Weight</span><span class="meta-val"><?php echo e(number_format((float)$product['weight'], 2)); ?> kg</span></div>
          <?php endif; ?>
          <div class="meta-row"><span class="meta-key">Category</span><span class="meta-val"><?php echo e($product['category_name']); ?></span></div>
        </div>

        <?php if ($inStock): ?>
        <div class="qty-row">
          <span class="qty-label">Quantity</span>
          <div class="qty-box">
            <button type="button" data-qty-step="dec" aria-label="Decrease quantity">&minus;</button>
            <input type="number" name="qty" value="1" min="1" max="<?php echo (int)$product['stock']; ?>" aria-label="Quantity">
            <button type="button" data-qty-step="inc" aria-label="Increase quantity">+</button>
          </div>
        </div>
        <?php endif; ?>

        <div class="pd-actions">
          <?php if ($inStock): ?>
            <button type="button" class="btn btn-primary btn-lg" data-add-cart-main>
              <span data-icon="cart"></span> Add to Cart
            </button>
            <button type="button" class="btn btn-dark btn-lg" data-buy-now>
              Buy Now
            </button>
          <?php else: ?>
            <button type="button" class="btn btn-light btn-lg" disabled>Out of Stock</button>
            <button type="button" class="btn btn-secondary btn-lg" data-notify-me>Notify Me</button>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary btn-lg wish-btn-lg <?php echo $wished ? 'active' : ''; ?>" data-wishlist-toggle="<?php echo (int)$id; ?>">
            <span data-icon="heart"></span> <?php echo $wished ? 'Wishlisted' : 'Wishlist'; ?>
          </button>
        </div>

        <div class="flex gap-3 wrap muted" style="font-size:12.5px;border-top:1px solid #eee;padding-top:12px;">
          <span style="display:inline-flex;gap:6px;align-items:center;"><?php echo bzIcon('shield-check'); ?> Secure payment</span>
          <span style="display:inline-flex;gap:6px;align-items:center;"><?php echo bzIcon('truck'); ?> Fast delivery</span>
          <span style="display:inline-flex;gap:6px;align-items:center;"><?php echo bzIcon('refresh'); ?> Easy returns</span>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="pd-tabs">
      <div class="tab-buttons" role="tablist">
        <button class="tab-btn active" data-tab="tab-description" role="tab" aria-selected="true">Description</button>
        <?php if ($specs): ?><button class="tab-btn" data-tab="tab-specs" role="tab" aria-selected="false">Specifications</button><?php endif; ?>
        <button class="tab-btn" data-tab="tab-reviews" role="tab" aria-selected="false">Reviews (<?php echo (int)$reviewsCount; ?>)</button>
        <button class="tab-btn" data-tab="tab-shipping" role="tab" aria-selected="false">Shipping &amp; Returns</button>
      </div>

      <div class="tab-panel active" id="tab-description" role="tabpanel">
        <h3>Product Description</h3>
        <div><?php echo $product['description'] ? nl2br(e($product['description'])) : '<p class="muted">No description provided for this product yet.</p>'; ?></div>
      </div>

      <?php if ($specs): ?>
      <div class="tab-panel" id="tab-specs" role="tabpanel">
        <h3>Specifications</h3>
        <table class="spec-table">
          <?php if (is_array($specs)): foreach ($specs as $k => $v): ?>
            <tr><td><?php echo e(is_string($k) ? $k : 'Spec'); ?></td><td><?php echo e(is_array($v) ? json_encode($v) : (string)$v); ?></td></tr>
          <?php endforeach; endif; ?>
        </table>
      </div>
      <?php endif; ?>

      <div class="tab-panel" id="tab-reviews" role="tabpanel">
        <h3>Customer Reviews</h3>
        <?php if ($reviewsCount > 0): ?>
        <div class="review-summary">
          <div class="review-avg">
            <div class="big"><?php echo e(number_format($rating, 1)); ?></div>
            <?php echo starsHtml($rating); ?>
            <div class="muted" style="font-size:12.5px;"><?php echo (int)$reviewsCount; ?> reviews</div>
          </div>
          <div>
            <p class="muted mb-0">Verified buyers share their experience with this product.</p>
            <?php if (isLoggedIn()): ?>
            <button type="button" class="btn btn-secondary btn-sm mt-2" data-open-review>Write a review</button>
            <?php else: ?>
            <a href="<?php echo e(url('login.php?redirect=' . rawurlencode('product.php?id=' . $id))); ?>" class="btn btn-secondary btn-sm mt-2">Log in to review</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="review-list">
          <?php foreach ($reviews as $r): ?>
          <article class="review-item">
            <div class="review-head">
              <?php echo starsHtml((float)$r['rating']); ?>
              <span class="rv-name"><?php echo e($r['full_name'] ?: 'Verified Buyer'); ?></span>
              <span class="rv-date"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
            </div>
            <?php if ($r['title']): ?><div class="rv-title"><?php echo e($r['title']); ?></div><?php endif; ?>
            <?php if ($r['review']): ?><div class="rv-text"><?php echo e($r['review']); ?></div><?php endif; ?>
          </article>
          <?php endforeach; ?>
        </div>

        <?php else: ?>
        <p class="muted">No reviews yet. Be the first to review this product!</p>
        <?php if (isLoggedIn()): ?>
        <button type="button" class="btn btn-secondary btn-sm" data-open-review>Write a review</button>
        <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="tab-panel" id="tab-shipping" role="tabpanel">
        <h3>Shipping Information</h3>
        <ul>
          <li>Delivery nationwide within 3-7 business days.</li>
          <li>Free shipping on orders over <?php echo money((float)getSetting('free_shipping_threshold', 499)); ?>.</li>
          <li>Cash on delivery and online payment accepted.</li>
          <li>Each order is tracked via your order number.</li>
        </ul>
        <h3>Returns &amp; Refunds</h3>
        <ul>
          <li>7-day return window on most items.</li>
          <li>Items must be unused and in original packaging.</li>
          <li>Refunds are processed within 3-5 business days.</li>
        </ul>
      </div>
    </div>
  </div>

  <?php if ($related): ?>
  <section class="section-block" aria-label="Related products">
    <div class="container">
      <div class="section-head">
        <h2 class="section-title"><span data-icon="grid" aria-hidden="true"></span> Related Products</h2>
      </div>
      <div class="product-scroll">
        <?php foreach ($related as $p): echo bazaar_product_card($p); endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($recommended): ?>
  <section class="section-block" aria-label="You may also like">
    <div class="container">
      <div class="section-head">
        <h2 class="section-title"><span data-icon="heart" aria-hidden="true"></span> You May Also Like</h2>
      </div>
      <div class="product-scroll">
        <?php foreach ($recommended as $p): echo bazaar_product_card($p); endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>
</main>

<!-- Review modal -->
<div class="modal-backdrop" id="reviewModal">
  <div class="modal-box">
    <button type="button" class="modal-close" aria-label="Close">&times;</button>
    <h2 style="font-size:18px;margin-bottom:14px;">Write a Review</h2>
    <form method="post" action="<?php echo e(url('ajax/review-actions.php')); ?>" data-review-form>
      <?php echo csrfField(); ?>
      <input type="hidden" name="product_id" value="<?php echo (int)$id; ?>">
      <div class="form-group mb-2">
        <label for="reviewRatingModal">Your rating</label>
        <select name="rating" id="reviewRatingModal" required>
          <option value="5">5 - Excellent</option>
          <option value="4">4 - Good</option>
          <option value="3">3 - Average</option>
          <option value="2">2 - Poor</option>
          <option value="1">1 - Terrible</option>
        </select>
      </div>
      <div class="form-group mb-2">
        <label for="reviewTitleModal">Title (optional)</label>
        <input type="text" name="title" id="reviewTitleModal" maxlength="200">
      </div>
      <div class="form-group mb-2">
        <label for="reviewTextModal">Your review</label>
        <textarea name="review" id="reviewTextModal" rows="4" required></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Submit Review</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>