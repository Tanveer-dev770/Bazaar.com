<?php
/**
 * Admin - Customers list with search + pagination.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();

$search = trim(adminGet('q', ''));
$page = max(1, (int)adminGet('page', 1));

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 20;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users u $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT u.*,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
            (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.user_id = u.id AND o.order_status NOT IN ('cancelled','returned')) AS total_spent
     FROM users u
     $whereSql
     ORDER BY u.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$adminTitle = 'Customers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h3>All Customers <span class="sub"><?php echo $total; ?></span></h3>
  </div>
  <div class="card-body">
    <form class="admin-toolbar" method="get" action="index.php">
      <input type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search name, email or phone...">
      <button type="submit" class="abtn abtn-primary">Search</button>
      <?php if ($search !== ''): ?>
      <a class="abtn abtn-secondary" href="index.php">Reset</a>
      <?php endif; ?>
    </form>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Customer</th><th>Contact</th><th>Orders</th><th>Total Spent</th><th>Joined</th><th>Status</th><th class="text-right">Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
          <tr>
            <td>
              <span style="display:inline-flex;align-items:center;gap:10px;">
                <span class="side-user" style="padding:0;"><span class="av" style="width:34px;height:34px;font-size:14px;"><?php echo e(mb_substr($c['full_name'], 0, 1)); ?></span></span>
                <span class="prod-name"><?php echo e($c['full_name']); ?></span>
              </span>
            </td>
            <td><?php echo e($c['email']); ?><?php if ($c['phone']): ?><br><small class="muted"><?php echo e($c['phone']); ?></small><?php endif; ?></td>
            <td><?php echo (int)$c['order_count']; ?></td>
            <td><strong><?php echo adminMoney($c['total_spent']); ?></strong></td>
            <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
            <td><span class="pill <?php echo (int)$c['status'] ? 'active' : 'inactive'; ?>"><?php echo (int)$c['status'] ? 'Active' : 'Blocked'; ?></span></td>
            <td style="text-align:right;">
              <a class="act-btn green" href="view.php?id=<?php echo (int)$c['id']; ?>" title="View customer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($customers)): ?>
          <tr><td colspan="7" class="text-center muted">No customers found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php echo adminPagination($page, $pages, array_filter(['q' => $search], fn($v) => $v !== '')); ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>