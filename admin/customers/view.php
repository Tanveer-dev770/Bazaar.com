<?php
/**
 * Admin - Customer detail: profile + order history + block/unblock.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) {
    adminFlash('error', 'Customer not found.');
    header('Location: index.php');
    exit;
}

if (adminIsPost()) {
    adminRequireCsrf();
    $action = adminPost('action');

    if ($action === 'toggle_status') {
        $new = (int)$customer['status'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$new, $id]);
        adminFlash('success', 'Customer ' . ($new ? 'activated' : 'blocked') . '.');
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$orders = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$orders->execute([$id]);
$customerOrders = $orders->fetchAll();

$addr = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC');
$addr->execute([$id]);
$addresses = $addr->fetchAll();

$wish = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
$wish->execute([$id]);
$wishCount = (int)$wish->fetchColumn();

$adminTitle = 'Customer: ' . $customer['full_name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h3><?php echo e($customer['full_name']); ?></h3>
    <div style="display:flex;gap:8px;">
      <a class="abtn abtn-secondary" href="index.php">Back</a>
      <form method="post" action="view.php?id=<?php echo (int)$id; ?>" data-confirm="<?php echo (int)$customer['status'] ? 'Block this customer?' : 'Activate this customer?'; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
        <input type="hidden" name="action" value="toggle_status">
        <button type="submit" class="abtn <?php echo (int)$customer['status'] ? 'abtn-danger' : 'abtn-success'; ?>">
          <?php echo (int)$customer['status'] ? 'Block Customer' : 'Activate Customer'; ?>
        </button>
      </form>
    </div>
  </div>
  <div class="card-body">

    <div class="order-meta-grid">
      <div class="order-meta-box"><div class="k">Email</div><div class="v"><?php echo e($customer['email']); ?></div></div>
      <div class="order-meta-box"><div class="k">Phone</div><div class="v"><?php echo e($customer['phone'] ?: '-'); ?></div></div>
      <div class="order-meta-box"><div class="k">Status</div><div class="v"><?php echo adminStatusBadge((int)$customer['status'] ? 'active' : 'blocked'); ?></div></div>
      <div class="order-meta-box"><div class="k">Joined</div><div class="v"><?php echo adminFormatDate($customer['created_at']); ?></div></div>
      <div class="order-meta-box"><div class="k">Last Login</div><div class="v"><?php echo $customer['last_login_at'] ? adminFormatDate($customer['last_login_at']) : 'Never'; ?></div></div>
      <div class="order-meta-box"><div class="k">Orders</div><div class="v"><?php echo count($customerOrders); ?></div></div>
      <div class="order-meta-box"><div class="k">Wishlist Items</div><div class="v"><?php echo (int)$wishCount; ?></div></div>
    </div>

    <h3 class="mt-4" style="margin:24px 0 12px;">Order History</h3>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Order</th><th>Placed</th><th>Total</th><th>Payment</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        <tbody>
          <?php if ($customerOrders): foreach ($customerOrders as $o): ?>
          <tr>
            <td><strong><?php echo e($o['order_no']); ?></strong></td>
            <td><?php echo adminFormatDate($o['created_at']); ?></td>
            <td><strong><?php echo adminMoney($o['total']); ?></strong></td>
            <td><span class="pill <?php echo e($o['payment_status']); ?>"><?php echo ucfirst($o['payment_status']); ?></span></td>
            <td><span class="pill <?php echo e($o['order_status']); ?>"><?php echo ucfirst($o['order_status']); ?></span></td>
            <td style="text-align:right;">
              <a class="act-btn green" href="<?php echo e(BASE_URL . '/admin/orders/view.php?id=' . (int)$o['id']); ?>" title="View order">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </a>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center muted">This customer has no orders yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h3 style="margin:24px 0 12px;">Saved Addresses</h3>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Label</th><th>Recipient</th><th>Address</th><th>City</th><th>Phone</th><th>Default</th></tr></thead>
        <tbody>
          <?php if ($addresses): foreach ($addresses as $a): ?>
          <tr>
            <td><?php echo e($a['label']); ?></td>
            <td><?php echo e($a['recipient_name']); ?></td>
            <td><?php echo e($a['address_line']); ?></td>
            <td><?php echo e($a['city']); ?></td>
            <td><?php echo e($a['phone']); ?></td>
            <td><?php echo (int)$a['is_default'] ? '<span class="pill active">Default</span>' : '&mdash;'; ?></td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center muted">No addresses saved.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>