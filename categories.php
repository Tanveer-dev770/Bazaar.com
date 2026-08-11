<?php
/**
 * All categories page.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/category-card.php';

$pdo = getDB();

// Fetch top-level categories with product counts
$stmt = $pdo->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM products p
             LEFT JOIN categories sub ON p.category_id = sub.id
             WHERE (p.category_id = c.id OR sub.parent_id = c.id) AND p.status = 1) AS prod_count
     FROM categories c
     WHERE c.parent_id IS NULL AND c.status = 1
     ORDER BY c.sort_order, c.name"
);
$topCategories = $stmt->fetchAll();

// Subcategories grouped by parent
$stmt = $pdo->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 1) AS prod_count
     FROM categories c
     WHERE c.parent_id IS NOT NULL AND c.status = 1
     ORDER BY c.parent_id, c.sort_order, c.name"
);
$subs = [];
foreach ($stmt->fetchAll() as $s) {
    $subs[(int)$s['parent_id']][] = $s;
}

$pageTitle = 'All Categories';
$metaDescription = 'Browse all product categories at ' . getSetting('site_name', '') . '.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="page-head">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo e(url('index.php')); ?>">Home</a>
        <span class="sep">/</span>
        <span aria-current="page">Categories</span>
      </nav>
    </div>
  </div>

  <div class="container page-title-bar">
    <h1>All Categories</h1>
    <p class="muted mb-0">Explore our full range of product categories.</p>
  </div>

  <div class="container" style="margin-top:18px;margin-bottom:18px;">
    <?php if ($topCategories): ?>
      <?php foreach ($topCategories as $top): ?>
        <section class="section-block">
          <div class="section-head">
            <h2 class="section-title">
              <span data-icon="grid" aria-hidden="true"></span>
              <?php echo e($top['name']); ?>
            </h2>
            <a href="<?php echo e(url('category.php?id=' . (int)$top['id'])); ?>" class="view-all">View All <span data-icon="chevronRight" aria-hidden="true"></span></a>
          </div>

          <div class="category-grid">
            <?php echo bazaar_category_card($top); ?>
            <?php if (!empty($subs[(int)$top['id']])): ?>
              <?php foreach ($subs[(int)$top['id']] as $sub): echo bazaar_category_card($sub); endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="cart-empty">
        <span data-icon="grid" aria-hidden="true"></span>
        <h3>No categories available</h3>
        <p class="muted">Categories will appear here once the store is set up.</p>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>