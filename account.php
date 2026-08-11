<?php
/**
 * Customer dashboard.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$user = currentUser();
$pdo = getDB();

// Stats
$stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$stmt->execute([$user['id']]);
$totalOrders = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND order_status NOT IN ('cancelled','returned')");
$stmt->execute([$user['id']]);
$activeOrders = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE user_id = ? AND order_status = 'delivered'");
$stmt->execute([$user['id']]);
$spent = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
$stmt->execute([$user['id']]);
$wishCount = (int)$stmt->fetchColumn();

// Recent orders
$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$stmt->execute([$user['id']]);
$recentOrders = $stmt->fetchAll();

$pageTitle = 'My Account';
$metaDescription = 'Your account dashboard';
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
        <li><a class="active" href="<?php echo e(url('account.php')); ?>"><span data-icon="home"></span> Dashboard</a></li>
        <li><a href="<?php echo e(url('profile.php')); ?>"><span data-icon="user"></span> My Profile</a></li>
        <li><a href="<?php echo e(url('orders.php')); ?>"><span data-icon="doc"></span> My Orders</a></li>
        <li><a href="<?php echo e(url('wishlist.php')); ?>"><span data-icon="heart"></span> My Wishlist</a></li>
        <li class="logout-row"><a href="<?php echo e(url('logout.php')); ?>"><span data-icon="logout"></span> Logout</a></li>
      </ul>
    </aside>

    <div class="account-content">
      <h1>Hello, <?php echo e($user['full_name']); ?></h1>
      <p class="muted mb-3">Here&apos;s what&apos;s happening with your shopping.</p>

      <div class="stat-cards">
        <div class="stat-card">
          <div class="stat-num"><?php echo (int)$totalOrders; ?></div>
          <div class="stat-lbl">Total Orders</div>
        </div>
        <div class="stat-card">
          <div class="stat-num"><?php echo (int)$activeOrders; ?></div>
          <div class="stat-lbl">Active Orders</div>
        </div>
        <div class="stat-card">
          <div class="stat-num"><?php echo money($spent); ?></div>
          <div class="stat-lbl">Total Spent</div>
        </div>
        <div class="stat-card">
          <div class="stat-num"><?php echo (int)$wishCount; ?></div>
          <div class="stat-lbl">Wishlist Items</div>
        </div>
      </div>

      <h2 style="font-size:17px;">Recent Orders</h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Order #</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr>
          </thead>
          <tbody>
            <?php if ($recentOrders): foreach ($recentOrders as $o): ?>
            <tr>
              <td><?php echo e($o['order_no']); ?></td>
              <td><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
              <td><span class="status-pill <?php echo e($o['order_status']); ?>"><?php echo ucfirst($o['order_status']); ?></span></td>
              <td><?php echo money($o['total']); ?></td>
              <td><a class="btn btn-sm btn-secondary" href="<?php echo e(url('order-details.php?id=' . (int)$o['id'])); ?>">View</a></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5" class="text-center muted">No orders yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="mt-3">
        <a href="<?php echo e(url('index.php')); ?>" class="btn btn-primary">Continue Shopping</a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>