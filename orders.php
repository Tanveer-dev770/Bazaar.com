<?php
/**
 * Customer orders list.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$user = currentUser();
$pdo = getDB();

// Status filter
$statusFilter = get('status');
$allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];
if (!in_array($statusFilter, $allowed, true)) {
    $statusFilter = '';
}

$sql = 'SELECT * FROM orders WHERE user_id = ?';
$params = [$user['id']];
if ($statusFilter !== '') {
    $sql .= ' AND order_status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
$metaDescription = 'Track all your orders.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container account-layout">
    <aside class="account-nav">
      <div class="acct-user">
        <div class="acct-avatar"><?php echo e(mb_substr($user['full_name'], 0, 1)); ?></div>
        <div>
          <div class="name"><?php echo e($user['full_name']); ?></div>
          <div class="email"><?php echo e($user['email']); ?></div>
        </div>
      </div>
      <button type="button" class="acct-menu-toggle" data-acct-toggle>Account Menu <span data-icon="chevronDown" aria-hidden="true"></span></button>
      <ul data-acct-menu>
        <li><a href="<?php echo e(url('account.php')); ?>"><span data-icon="home"></span> Dashboard</a></li>
        <li><a href="<?php echo e(url('profile.php')); ?>"><span data-icon="user"></span> My Profile</a></li>
        <li><a class="active" href="<?php echo e(url('orders.php')); ?>"><span data-icon="doc"></span> My Orders</a></li>
        <li><a href="<?php echo e(url('wishlist.php')); ?>"><span data-icon="heart"></span> My Wishlist</a></li>
        <li class="logout-row"><a href="<?php echo e(url('logout.php')); ?>"><span data-icon="logout"></span> Logout</a></li>
      </ul>
    </aside>

    <div class="account-content">
      <h1>My Orders</h1>

      <nav class="toolbar" aria-label="Filter orders by status" style="justify-content:flex-start;">
        <a class="btn btn-sm <?php echo $statusFilter === '' ? 'btn-primary' : 'btn-light'; ?>" href="<?php echo e(url('orders.php')); ?>">All</a>
        <?php foreach ($allowed as $st): ?>
        <a class="btn btn-sm <?php echo $statusFilter === $st ? 'btn-primary' : 'btn-light'; ?>" href="<?php echo e(url('orders.php?status=' . $st)); ?>"><?php echo ucfirst($st); ?></a>
        <?php endforeach; ?>
      </nav>

      <?php if ($orders): ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Order #</th><th>Placed On</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o):
              $stmt = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(quantity),0) AS q FROM order_items WHERE order_id = ?');
              $stmt->execute([$o['id']]);
              $counts = $stmt->fetch();
            ?>
            <tr>
              <td><strong><?php echo e($o['order_no']); ?></strong></td>
              <td><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
              <td><?php echo (int)$counts['q']; ?></td>
              <td><?php echo money($o['total']); ?></td>
              <td><span class="status-pill <?php echo e($o['payment_status']); ?>"><?php echo ucfirst($o['payment_status']); ?></span></td>
              <td><span class="status-pill <?php echo e($o['order_status']); ?>"><?php echo ucfirst($o['order_status']); ?></span></td>
              <td><a class="btn btn-secondary btn-sm" href="<?php echo e(url('order-details.php?id=' . (int)$o['id'])); ?>">Details</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="cart-empty">
        <span data-icon="doc" aria-hidden="true"></span>
        <h3>No orders found</h3>
        <p class="muted"><?php echo $statusFilter ? 'No orders with this status yet.' : 'You haven\'t placed any orders yet.'; ?></p>
        <a href="<?php echo e(url('index.php')); ?>" class="btn btn-primary">Start Shopping</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>