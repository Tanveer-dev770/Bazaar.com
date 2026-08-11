<?php
/**
 * Navigation bar include - desktop bar + mobile drawer.
 */

function bzCategoryNav(): array
{
    static $cats = null;
    if ($cats === null) {
        try {
            $stmt = getDB()->query(
                "SELECT c.id, c.name, c.slug, c.icon, c.image,
                        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 1) AS prod_count
                 FROM categories c
                 WHERE c.parent_id IS NULL AND c.status = 1
                 ORDER BY c.sort_order, c.name"
            );
            $cats = $stmt->fetchAll();
        } catch (Throwable $e) {
            $cats = [];
        }
    }
    return $cats;
}
$navCategories = bzCategoryNav();
?>
<nav class="nav" id="mainNav" aria-label="Main navigation">
  <div class="container nav-inner">
    <div class="nav-head">
      <span><?php echo e(getSetting('site_name', 'Bazaar')); ?></span>
      <button type="button" class="nav-close" id="navClose" aria-label="Close menu">&times;</button>
    </div>

    <div class="nav-cat" data-icon="menu" aria-hidden="true"></div>

    <ul class="nav-list">
      <li><a class="active" href="<?php echo e(url('index.php')); ?>">Home</a></li>
      <li><a href="<?php echo e(url('flash-sale.php')); ?>">Flash Sale</a></li>
      <li><a href="<?php echo e(url('deals.php')); ?>">Deals</a></li>
      <li><a href="<?php echo e(url('new-arrivals.php')); ?>">New Arrivals</a></li>
      <li><a href="<?php echo e(url('best-selling.php')); ?>">Best Sellers</a></li>
      <li><a href="<?php echo e(url('recommended.php')); ?>">Recommended</a></li>
      <?php foreach ($navCategories as $nc): ?>
        <li><a href="<?php echo e(url('category.php?id=' . (int)$nc['id'])); ?>"><?php echo e($nc['name']); ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</nav>