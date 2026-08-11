<?php
/**
 * Product listing page for a category (with subcategories, filters, sort, pagination).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product-card.php';
require_once __DIR__ . '/includes/category-card.php';
require_once __DIR__ . '/includes/catalog.php';
require_once __DIR__ . '/includes/pagination.php';

$id = (int)get('id', 0);
$pdo = getDB();

$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? AND status = 1');
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// Subcategories
$stmt = $pdo->prepare('SELECT * FROM categories WHERE parent_id = ? AND status = 1 ORDER BY sort_order, name');
$stmt->execute([$id]);
$subcategories = $stmt->fetchAll();

// Breadcrumb - parent if subcategory
$parent = null;
if ($category['parent_id']) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$category['parent_id']]);
    $parent = $stmt->fetch();
}

// Determine which categories to include in the product query
$includeCats = [$id];
foreach ($subcategories as $sub) {
    $includeCats[] = (int)$sub['id'];
}
// Include siblings when browsing a subcategory page
if ($parent) {
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE parent_id = ?');
    $stmt->execute([$parent['id']]);
    foreach ($stmt->fetchAll() as $sib) {
        $includeCats[] = (int)$sib['id'];
    }
}
$includeCats = array_values(array_unique($includeCats));

// Build filter set
$filters = [];
$filters['brands']      = isset($_GET['brands']) ? (array)$_GET['brands'] : [];
$filters['cats']        = isset($_GET['cats']) ? (array)$_GET['cats'] : [];
$filters['min_price']   = get('min_price');
$filters['max_price']   = get('max_price');
$filters['rating']      = get('rating');
$filters['availability']= get('availability');
$filters['discount']    = isset($_GET['discount']);

$sortKey = get('sort', 'discount');
if (!in_array($sortKey, ['discount','price_asc','price_desc','name_asc','newest','rated','popular'], true)) {
    $sortKey = 'discount';
}

$catIn = 'p.category_id IN (' . implode(',', $includeCats) . ')';
[$where, $params] = catalogBuildWhere($filters, $catIn);
[$products, $total, $totalPages, $page] = catalogQuery([$where, $params], catalogSort($sortKey), $filters);

// Brand list for this category
$stmt = $pdo->query(
    "SELECT DISTINCT b.id, b.name
     FROM brands b JOIN products p ON p.brand_id = b.id
     WHERE p.status = 1 AND p.category_id IN (" . implode(',', $includeCats) . ")
     ORDER BY b.name"
);
$categoryBrands = $stmt->fetchAll();

$pageTitle = $category['name'];
$metaDescription = $category['description'] ?: 'Shop ' . $category['name'] . ' at ' . getSetting('site_name', 'the marketplace') . '.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="page-head">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo e(url('index.php')); ?>">Home</a>
        <span class="sep">/</span>
        <a href="<?php echo e(url('categories.php')); ?>">Categories</a>
        <?php if ($parent): ?>
          <span class="sep">/</span>
          <a href="<?php echo e(url('category.php?id=' . (int)$parent['id'])); ?>"><?php echo e($parent['name']); ?></a>
        <?php endif; ?>
        <span class="sep">/</span>
        <span aria-current="page"><?php echo e($category['name']); ?></span>
      </nav>
    </div>
  </div>

  <div class="container page-title-bar">
    <h1><?php echo e($category['name']); ?></h1>
    <?php if ($category['description']): ?>
      <p class="muted mb-0"><?php echo e($category['description']); ?></p>
    <?php endif; ?>
  </div>

  <?php if ($subcategories): ?>
  <div class="container">
    <section class="section-block" aria-label="Subcategories">
      <div class="cat-scroll">
        <?php foreach ($subcategories as $sub): echo bazaar_category_card($sub); endforeach; ?>
      </div>
    </section>
  </div>
  <?php endif; ?>

  <div class="container">
    <div class="toolbar">
      <button type="button" class="filter-toggle" data-filter-open aria-expanded="false">
        <span data-icon="list"></span> Filters
      </button>
      <span class="result-count"><?php echo (int)$total; ?> product<?php echo $total === 1 ? '' : 's'; ?> found</span>
      <form method="get" action="<?php echo e($_SERVER['PHP_SELF']); ?>">
        <?php foreach ($_GET as $k => $v): ?>
          <?php if ($k === 'sort') { continue; } ?>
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
        <?php if ($products):
            echo bazaar_product_grid($products);
          else: ?>
          <div class="cart-empty">
            <span data-icon="search" aria-hidden="true"></span>
            <h3>No products found</h3>
            <p class="muted">Try adjusting your filters or explore other categories.</p>
            <?php if ($total > 0): ?>
            <a class="btn btn-primary" href="<?php echo e(catalogClearUrl()); ?>">Clear filters</a>
            <?php else: ?>
            <a class="btn btn-primary" href="<?php echo e(url('categories.php')); ?>">Browse categories</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php echo $products ? bz_pagination($page, $totalPages, catalogPageUrl('{page}')) : ''; ?>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>