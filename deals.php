<?php
/**
 * Deals page - products with special discounts.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/banner.php';
require_once __DIR__ . '/includes/listing-page.php';

$pageTitle = 'Deals';
$metaDescription = 'Great deals and discounts across all categories.';
require_once __DIR__ . '/includes/header.php';
?>
<main id="main-content">
  <div class="page-head">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo e(url('index.php')); ?>">Home</a>
        <span class="sep">/</span>
        <span aria-current="page">Deals</span>
      </nav>
    </div>
  </div>

  <div class="container page-title-bar">
    <h1><span data-icon="tag" aria-hidden="true" style="color:#ff6b00;vertical-align:-2px;"></span> Deals &amp; Discounts</h1>
    <p class="muted mb-0">Save big across tech, fashion, home and more.</p>
  </div>

  <div class="container" style="margin-top:16px;">
    <?php echo bzDealBanner(); ?>
  </div>

  <?php
  [$products, $total, $totalPages, $page] = listingProducts(
      "p.sale_price IS NOT NULL AND p.sale_price < p.price",
      '((p.price - p.sale_price) / p.price) DESC, p.sold_count DESC'
  );
  ?>

  <div class="container" style="margin-top:16px;">
    <div class="toolbar">
      <span class="result-count"><?php echo (int)$total; ?> deal<?php echo $total === 1 ? '' : 's'; ?> found</span>
      <form method="get" action="<?php echo e($_SERVER['PHP_SELF']); ?>">
        <label class="sr-only" for="sortSelect">Sort products</label>
        <select name="sort" id="sortSelect" onchange="this.form.submit()" aria-label="Sort products">
          <?php
          $currentSort = get('sort', 'default');
          $sorts = ['default' => 'Best Discount', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low', 'newest' => 'Newest First', 'rated' => 'Best Rated', 'popular' => 'Most Popular'];
          foreach ($sorts as $k => $label):
            $sel = ($currentSort === $k) ? ' selected' : '';
          ?>
          <option value="<?php echo e($k); ?>"<?php echo $sel; ?>><?php echo e($label); ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-sm btn-primary">Go</button></noscript>
      </form>
    </div>

    <?php if ($products): echo bazaar_product_grid($products);
      else: ?>
      <div class="cart-empty">
        <span data-icon="tag" aria-hidden="true"></span>
        <h3>No deals right now</h3>
        <p class="muted">Check back soon for new promotions.</p>
      </div>
    <?php endif; ?>

    <?php echo $products ? bz_pagination($page, $totalPages, catalogPageUrl('{page}')) : ''; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>