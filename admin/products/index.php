<?php
/**
 * Admin - Product list (search, filter, sort, pagination).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();

$q = trim(adminGet('q'));
$categoryFilter = (int)adminGet('category', 0);
$statusFilter = adminGet('status');
$page = max(1, (int)adminGet('page', 1));

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.slug LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($categoryFilter > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryFilter;
}
if (in_array($statusFilter, ['1', '0'], true)) {
    $where[] = 'p.status = ?';
    $params[] = (int)$statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / ADMIN_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * ADMIN_PER_PAGE;

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, pi.image
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
     $whereSql
     ORDER BY p.id DESC
     LIMIT " . ADMIN_PER_PAGE . " OFFSET $offset"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name, parent_id FROM categories ORDER BY COALESCE(parent_id,0), sort_order, name')->fetchAll();

// Build category options string
$catOptions = '';
foreach ($categories as $c) {
    $sel = $c['id'] == $categoryFilter ? ' selected' : '';
    $prefix = $c['parent_id'] ? '&nbsp;&nbsp;&nbsp;&mdash; ' : '';
    $catOptions .= '<option value="' . (int)$c['id'] . '"' . $sel . '>' . $prefix . e($c['name']) . '</option>';
}

$adminTitle = 'Products';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h3>Products <span class="sub"><?php echo (int)$total; ?> total</span></h3>
    <div class="flex gap-2" style="display:flex;gap:8px;align-items:center;">
      <a class="abtn abtn-primary" href="create.php">+ Add Product</a>
    </div>
  </div>

  <div class="card-body">
    <form class="admin-toolbar" method="get" action="index.php">
      <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search by name, SKU or slug...">
      <select name="category">
        <option value="">All Categories</option>
        <?php echo $catOptions; ?>
      </select>
      <select name="status">
        <option value="">All Status</option>
        <option value="1" <?php echo $statusFilter === '1' ? 'selected' : ''; ?>>Active</option>
        <option value="0" <?php echo $statusFilter === '0' ? 'selected' : ''; ?>>Disabled</option>
      </select>
      <button type="submit" class="abtn abtn-secondary">Filter</button>
      <?php if ($q !== '' || $categoryFilter > 0 || $statusFilter !== ''): ?>
        <a class="abtn abtn-secondary abtn-sm" href="index.php">Clear</a>
      <?php endif; ?>
    </form>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Product</th><th>Category</th><th>Price</th><th>Sale</th><th>Stock</th><th>Flags</th><th>Status</th><th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <span style="display:inline-flex;align-items:center;gap:10px;">
                <?php if ($p['image'] && is_file(ROOT_PATH . '/' . $p['image'])): ?>
                  <img src="<?php echo e(BASE_URL . '/' . $p['image']); ?>" alt="" class="thumb">
                <?php endif; ?>
                <span>
                  <span class="prod-name" style="font-weight:500;"><?php echo e($p['name']); ?></span><br>
                  <small class="muted">SKU: <?php echo e($p['sku'] ?? '-'); ?></small>
                </span>
              </span>
            </td>
            <td><?php echo e($p['category_name'] ?? '-'); ?></td>
            <td><?php echo e(getSetting('currency_symbol', '৳')); ?> <?php echo e(number_format((float)$p['price'])); ?></td>
            <td><?php echo e($p['sale_price'] ? getSetting('currency_symbol', '৳') . ' ' . number_format((float)$p['sale_price']) : '-'); ?></td>
            <td>
              <span class="pill <?php echo (int)$p['stock'] <= (int)$p['low_stock_threshold'] ? 'cancelled' : 'active'; ?>"><?php echo (int)$p['stock']; ?></span>
            </td>
            <td>
              <?php if ($p['is_featured']): ?><span class="pill featured">Feat</span><?php endif; ?>
              <?php if ($p['is_flash_sale']): ?><span class="pill flash">Flash</span><?php endif; ?>
              <?php if ($p['is_best_seller']): ?><span class="pill active">BS</span><?php endif; ?>
              <?php if ($p['is_new']): ?><span class="pill active">New</span><?php endif; ?>
            </td>
            <td><span class="pill <?php echo (int)$p['status'] ? 'active' : 'inactive'; ?>"><?php echo (int)$p['status'] ? 'Active' : 'Disabled'; ?></span></td>
            <td>
              <div class="actions" style="display:flex;gap:6px;justify-content:flex-end;">
                <a class="act-btn" href="edit.php?id=<?php echo (int)$p['id']; ?>" title="Edit" aria-label="Edit <?php echo e($p['name']); ?>">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="delete.php" data-confirm="Delete this product? This cannot be undone.">
                  <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                  <button type="submit" class="act-btn danger" title="Delete" aria-label="Delete <?php echo e($p['name']); ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; if (empty($products)): ?>
          <tr><td colspan="8" class="text-center muted">No products found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php echo adminPagination($page, $totalPages, array_filter([
        'q' => $q, 'category' => $categoryFilter ?: null, 'status' => $statusFilter,
    ], fn($v) => $v !== null && $v !== '')); ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>