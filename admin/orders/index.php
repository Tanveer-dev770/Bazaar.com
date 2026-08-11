<?php
/**
 * Admin - Orders list with filters + pagination.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();

$status = adminGet('status', '');
$search = trim(adminGet('q', ''));
$page = max(1, (int)adminGet('page', 1));

$allowedStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'o.order_status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $where[] = '(o.order_no LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 20;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o
     $whereSql
     ORDER BY o.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$adminTitle = 'Orders';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h3>All Orders <span class="sub"><?php echo $total; ?></span></h3>
  </div>
  <div class="card-body">
    <form class="admin-toolbar" method="get" action="index.php">
      <input type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search order #, name, email, phone...">
      <select name="status">
        <option value="">All statuses</option>
        <?php foreach ($allowedStatuses as $st): ?>
        <option value="<?php echo e($st); ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="abtn abtn-primary">Filter</button>
      <?php if ($status !== '' || $search !== ''): ?>
      <a class="abtn abtn-secondary" href="index.php">Reset</a>
      <?php endif; ?>
    </form>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th class="text-right">Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?php echo e($o['order_no']); ?></strong></td>
            <td><?php echo e($o['customer_name']); ?><br><small class="muted"><?php echo e($o['customer_email']); ?></small></td>
            <td><?php echo adminFormatDate($o['created_at']); ?></td>
            <td><?php echo (int)$o['item_count']; ?></td>
            <td><strong><?php echo adminMoney($o['total']); ?></strong></td>
            <td><span class="pill <?php echo e($o['payment_status']); ?>"><?php echo ucfirst($o['payment_status']); ?></span></td>
            <td><span class="pill <?php echo e($o['order_status']); ?>"><?php echo ucfirst($o['order_status']); ?></span></td>
            <td style="text-align:right;">
              <a class="act-btn green" href="view.php?id=<?php echo (int)$o['id']; ?>" title="View order">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($orders)): ?>
          <tr><td colspan="8" class="text-center muted">No orders found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php echo adminPagination($page, $pages, array_filter(['status' => $status, 'q' => $search], fn($v) => $v !== '')); ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>