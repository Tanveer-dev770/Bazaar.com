<?php
/**
 * Search page - full-text-ish search across products.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product-card.php';
require_once __DIR__ . '/includes/catalog.php';
require_once __DIR__ . '/includes/pagination.php';

$q = trim(get('q'));
if (mb_strlen($q) > 80) {
    $q = mb_substr($q, 0, 80);
}

$pageTitle = $q !== '' ? 'Search results for "' . $q . '"' : 'Search';
$metaDescription = 'Search ' . getSetting('site_name', '') . ' for products, brands and more.';

// Record the search term
if ($q !== '' && strlen($q) >= 1) {
    // Match the full phrase against name, short description, brand and slug
    $withIn = '(p.name LIKE ? OR p.short_description LIKE ? OR p.slug LIKE ? OR EXISTS (SELECT 1 FROM brands b WHERE b.id = p.brand_id AND b.name LIKE ?))';
    $searchParams = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
} else {
    $withIn = '1=1';
    $searchParams = [];
}

$filters = [];
$filters['brands']    = isset($_GET['brands']) ? (array)$_GET['brands'] : [];
$filters['cats']      = isset($_GET['cats']) ? (array)$_GET['cats'] : [];
$filters['min_price'] = get('min_price');
$filters['max_price'] = get('max_price');
$filters['rating']    = get('rating');
$filters['availability'] = get('availability');
$filters['discount']  = isset($_GET['discount']);

$sortKey = get('sort', 'discount');
if (!in_array($sortKey, ['discount','price_asc','price_desc','name_asc','newest','rated','popular'], true)) {
    $sortKey = 'discount';
}

[$where, $params] = catalogBuildWhere($filters, $withIn);
$allParams = array_merge($searchParams, $params);
[$products, $total, $totalPages, $page] = catalogQuery([$where, $allParams], catalogSort($sortKey), $filters);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="page-head">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo e(url('index.php')); ?>">Home</a>
        <span class="sep">/</span>
        <span aria-current="page">Search</span>
      </nav>
    </div>
  </div>

  <div class="container page-title-bar">
    <h1>Search Results</h1>
  </div>

  <div class="container">
    <div class="search-summary">
      <?php if ($q !== ''): ?>
        <strong>Showing results for:</strong> &ldquo;<?php echo e($q); ?>&rdquo;
        <span class="muted"> &mdash; <?php echo (int)$total; ?> result<?php echo $total === 1 ? '' : 's'; ?></span>
      <?php endif; ?>
    </div>

    <div class="toolbar">
      <button type="button" class="filter-toggle" data-filter-open aria-expanded="false">
        <span data-icon="list"></span> Filters
      </button>
      <span class="result-count"><?php echo (int)$total; ?> product<?php echo $total === 1 ? '' : 's'; ?> found</span>
      <form method="get" action="<?php echo e($_SERVER['PHP_SELF']); ?>">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?php echo e($q); ?>"><?php endif; ?>
        <?php foreach ($_GET as $k => $v): ?>
          <?php if ($k === 'sort' || $k === 'q') { continue; } ?>
          <?php if (is_array($v)): foreach ($v as $vv): ?>
            <input type="hidden" name="<?php echo e($k); ?>[]" value="<?php echo e($vv); ?>">
          <?php endforeach; else: ?>
            <input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>">
          <?php endif; ?>
        <?php endforeach; ?>
        <?php echo renderSortSelect($sortKey); ?>
        <noscript><button type="submit" class="btn btn-sm btn-primary">Go</button></noscript>
      </form>
    </div>

    <div class="layout-with-sidebar">
      <?php echo renderFilterPanel(false); ?>
      <div class="catalog-results">
        <?php if ($products): echo bazaar_product_grid($products);
          else: ?>
          <div class="cart-empty">
            <span data-icon="search" aria-hidden="true"></span>
            <h3>No products found</h3>
            <p class="muted">Try different keywords or browse popular categories.</p>
            <div class="flex gap-2 justify-center" style="justify-content:center;">
              <a class="btn btn-primary" href="<?php echo e(url('categories.php')); ?>">Browse categories</a>
            </div>
          </div>
        <?php endif; ?>
        <?php echo $products ? bz_pagination($page, $totalPages, catalogPageUrl('{page}')) : ''; ?>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>