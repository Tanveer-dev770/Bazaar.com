<?php
/**
 * Bazaar - Homepage
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/banner.php';
require_once __DIR__ . '/includes/product-card.php';
require_once __DIR__ . '/includes/category-card.php';

$pageTitle = '';
$metaDescription = getSetting('meta_description', '');

$pdo = getDB();

// Newsletter subscription
if (isPost() && isset($_POST['newsletter_submit'])) {
    requireCsrf();
    $email = filter_var(post('newsletter_email'), FILTER_VALIDATE_EMAIL);
    if ($email) {
        flash('success', 'Thanks for subscribing to our newsletter!');
    } else {
        flash('error', 'Please enter a valid email address.');
    }
    header('Location: ' . url('index.php'));
    exit;
}

// ---------- Data ----------
function homeQuery(string $where, string $order, int $limit, array $params = []): array
{
    $sql = "SELECT p.*, pi.image
            FROM products p
            LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
            WHERE p.status = 1 $where
            ORDER BY $order
            LIMIT " . (int)$limit;
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$flashProducts  = homeQuery('AND p.is_flash_sale = 1', 'p.sold_count DESC, p.id DESC', 10);
$featured       = homeQuery('AND p.is_featured = 1', 'p.sold_count DESC', 10);
$bestSellers    = homeQuery('AND p.is_best_seller = 1', 'p.sold_count DESC', 10);
$newArrivals    = homeQuery('AND p.is_new = 1', 'p.created_at DESC', 10);
$deals          = homeQuery('AND p.sale_price IS NOT NULL AND p.sale_price < p.price', 'p.sale_price DESC', 10);
$recommended    = homeQuery('', 'p.rating_avg DESC, p.sold_count DESC', 10);

// Categories with product counts (top-level)
$stmt = $pdo->query(
    "SELECT c.*, c.id AS cat_id,
            (SELECT COUNT(*) FROM products p LEFT JOIN categories sub ON p.category_id = sub.id
             WHERE (p.category_id = c.id OR sub.parent_id = c.id) AND p.status = 1) AS prod_count
     FROM categories c
     WHERE c.parent_id IS NULL AND c.status = 1
     ORDER BY c.sort_order, c.name
     LIMIT 12"
);
$categories = $stmt->fetchAll();

$flashEnd = flashSaleEndsAt();
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <?php echo bzHeroSlider(); ?>
  <?php echo bzPromoStrip(); ?>

  <div class="container">

    <!-- Flash Sale -->
    <section class="section-block" aria-labelledby="flash-title">
      <div class="section-head">
        <h2 class="section-title" id="flash-title">
          <span data-icon="zap" aria-hidden="true"></span>
          Flash Sale
          <span data-countdown="<?php echo (int)$flashEnd; ?>" class="countdown" aria-label="Flash sale countdown">
            <span class="countdown-box"><span class="num cd-days">00</span><span class="lbl">Days</span></span>
            <span class="countdown-sep">:</span>
            <span class="countdown-box"><span class="num cd-hours">00</span><span class="lbl">Hrs</span></span>
            <span class="countdown-sep">:</span>
            <span class="countdown-box"><span class="num cd-mins">00</span><span class="lbl">Min</span></span>
            <span class="countdown-sep">:</span>
            <span class="countdown-box"><span class="num cd-secs">00</span><span class="lbl">Sec</span></span>
          </span>
        </h2>
        <a href="<?php echo e(url('flash-sale.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_product_grid($flashProducts); ?>
    </section>

    <!-- Categories -->
    <section class="section-block" aria-labelledby="categories-title">
      <div class="section-head">
        <h2 class="section-title" id="categories-title">
          <span data-icon="grid" aria-hidden="true"></span>
          Shop by Category
        </h2>
        <a href="<?php echo e(url('categories.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_category_grid($categories); ?>
    </section>

    <?php if (!empty($featured)): ?>
    <!-- Featured -->
    <section class="section-block" aria-labelledby="featured-title">
      <div class="section-head">
        <h2 class="section-title" id="featured-title">
          <span data-icon="star" aria-hidden="true"></span>
          Featured Products
        </h2>
        <a href="<?php echo e(url('recommended.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_product_grid($featured); ?>
    </section>
    <?php endif; ?>

    <?php echo bzDealBanner(); ?>

    <!-- Deals -->
    <?php if (!empty($deals)): ?>
    <section class="section-block" aria-labelledby="deals-title">
      <div class="section-head">
        <h2 class="section-title" id="deals-title">
          <span data-icon="gift" aria-hidden="true"></span>
          Hot Deals
          <span class="sub">Best discounts of the week</span>
        </h2>
        <a href="<?php echo e(url('deals.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_product_grid($deals); ?>
    </section>
    <?php endif; ?>

    <!-- Recommended -->
    <?php if (!empty($recommended)): ?>
    <section class="section-block" aria-labelledby="rec-title">
      <div class="section-head">
        <h2 class="section-title" id="rec-title">
          <span data-icon="heart" aria-hidden="true"></span>
          Recommended for You
          <span class="sub">Top rated picks</span>
        </h2>
        <a href="<?php echo e(url('recommended.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_product_grid($recommended); ?>
    </section>
    <?php endif; ?>

    <!-- Best Sellers -->
    <?php if (!empty($bestSellers)): ?>
    <section class="section-block" aria-labelledby="best-title">
      <div class="section-head">
        <h2 class="section-title" id="best-title">
          <span data-icon="truck" aria-hidden="true"></span>
          Best Sellers
          <span class="sub">Most loved this month</span>
        </h2>
        <a href="<?php echo e(url('best-selling.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_product_grid($bestSellers); ?>
    </section>
    <?php endif; ?>

    <!-- New Arrivals -->
    <?php if (!empty($newArrivals)): ?>
    <section class="section-block" aria-labelledby="new-title">
      <div class="section-head">
        <h2 class="section-title" id="new-title">
          <span data-icon="zap" aria-hidden="true"></span>
          New Arrivals
          <span class="sub">Fresh finds</span>
        </h2>
        <a href="<?php echo e(url('new-arrivals.php')); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
      </div>
      <?php echo bazaar_product_grid($newArrivals); ?>
    </section>
    <?php endif; ?>

  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>