<?php
/**
 * Admin - Order detail: items, customer, status updates.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    adminFlash('error', 'Order not found.');
    header('Location: index.php');
    exit;
}

if (adminIsPost()) {
    adminRequireCsrf();
    $action = adminPost('action');

    if ($action === 'status') {
        $newStatus = adminPost('order_status');
        $allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];
        if (in_array($newStatus, $allowed, true)) {
            $pdo->prepare('UPDATE orders SET order_status = ? WHERE id = ?')->execute([$newStatus, $id]);
            adminFlash('success', 'Order status updated to ' . ucfirst($newStatus) . '.');
        }
        header('Location: view.php?id=' . $id);
        exit;
    }

    if ($action === 'payment') {
        $newStatus = adminPost('payment_status');
        $allowed = ['pending', 'paid', 'failed', 'refunded'];
        if (in_array($newStatus, $allowed, true)) {
            $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?')->execute([$newStatus, $id]);
            adminFlash('success', 'Payment status updated to ' . ucfirst($newStatus) . '.');
        }
        header('Location: view.php?id=' . $id);
        exit;
    }
}

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$items->execute([$id]);
$orderItems = $items->fetchAll();

$customer = null;
if ($order['user_id']) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$order['user_id']]);
    $customer = $stmt->fetch();
}

$adminTitle = 'Order ' . $order['order_no'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h3>Order <?php echo e($order['order_no']); ?></h3>
    <a class="abtn abtn-secondary" href="index.php">Back to Orders</a>
  </div>
  <div class="card-body">

    <div class="order-meta-grid">
      <div class="order-meta-box"><div class="k">Order #</div><div class="v"><?php echo e($order['order_no']); ?></div></div>
      <div class="order-meta-box"><div class="k">Placed</div><div class="v"><?php echo adminFormatDate($order['created_at']); ?></div></div>
      <div class="order-meta-box"><div class="k">Order Status</div><div class="v"><?php echo adminStatusBadge($order['order_status']); ?></div></div>
      <div class="order-meta-box"><div class="k">Payment</div><div class="v"><?php echo adminStatusBadge($order['payment_status']); ?></div></div>
      <div class="order-meta-box"><div class="k">Payment Method</div><div class="v"><?php echo e(strtoupper($order['payment_method'])); ?></div></div>
      <div class="order-meta-box"><div class="k">Total</div><div class="v"><?php echo adminMoney($order['total']); ?></div></div>
    </div>

    <div class="chart-row" style="margin-top:18px;">
      <div class="card">
        <div class="card-header"><h3>Items (<?php echo count($orderItems); ?>)</h3></div>
        <div class="card-body flush">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="text-right">Subtotal</th></tr></thead>
              <tbody>
                <?php foreach ($orderItems as $it): ?>
                <tr>
                  <td>
                    <?php if ($it['product_id']): ?>
                    <a href="<?php echo e(BASE_URL . '/product.php?id=' . (int)$it['product_id']); ?>" target="_blank" rel="noopener"><?php echo e($it['product_name']); ?></a>
                    <?php else: ?>
                    <?php echo e($it['product_name']); ?>
                    <?php endif; ?>
                  </td>
                  <td><?php echo adminMoney($it['unit_price']); ?></td>
                  <td><?php echo (int)$it['quantity']; ?></td>
                  <td class="text-right"><strong><?php echo adminMoney($it['subtotal']); ?></strong></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr><td colspan="3" class="text-right">Subtotal</td><td class="text-right"><?php echo adminMoney($order['subtotal']); ?></td></tr>
                <?php if ($order['discount'] > 0): ?>
                <tr><td colspan="3" class="text-right">Discount<?php echo $order['coupon_code'] ? ' (' . e($order['coupon_code']) . ')' : ''; ?></td><td class="text-right">-<?php echo adminMoney($order['discount']); ?></td></tr>
                <?php endif; ?>
                <tr><td colspan="3" class="text-right">Shipping</td><td class="text-right"><?php echo $order['shipping_cost'] ? adminMoney($order['shipping_cost']) : 'Free'; ?></td></tr>
                <tr><td colspan="3" class="text-right"><strong>Grand Total</strong></td><td class="text-right"><strong><?php echo adminMoney($order['total']); ?></strong></td></tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>

      <div>
        <div class="card">
          <div class="card-header"><h3>Customer</h3></div>
          <div class="card-body">
            <p class="muted mb-1"><?php echo e($order['customer_name']); ?></p>
            <p class="muted mb-1"><?php echo e($order['customer_email']); ?></p>
            <p class="muted mb-1"><?php echo e($order['customer_phone']); ?></p>
            <?php if ($customer): ?>
            <a class="abtn abtn-secondary abtn-sm mt-3" href="<?php echo e(BASE_URL . '/admin/customers/view.php?id=' . (int)$customer['id']); ?>">View customer account</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="card" style="margin-top:16px;">
          <div class="card-header"><h3>Shipping Address</h3></div>
          <div class="card-body">
            <p class="muted mb-1"><?php echo e($order['shipping_address']); ?></p>
            <p class="muted mb-1"><?php echo e($order['shipping_city']); ?><?php echo $order['shipping_state'] ? ', ' . e($order['shipping_state']) : ''; ?> <?php echo e($order['shipping_postal']); ?></p>
            <p class="muted mb-1"><?php echo e($order['shipping_country']); ?></p>
          </div>
        </div>

        <?php if ($order['note']): ?>
        <div class="card" style="margin-top:16px;">
          <div class="card-header"><h3>Customer Note</h3></div>
          <div class="card-body"><p class="muted"><?php echo nl2br(e($order['note'])); ?></p></div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card" style="margin-top:16px;">
      <div class="card-header"><h3>Update Status</h3></div>
      <div class="card-body">
        <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-end;">
          <form method="post" action="view.php?id=<?php echo (int)$id; ?>" style="display:flex;gap:8px;align-items:flex-end;">
            <div>
              <label class="muted" style="font-size:12px;display:block;margin-bottom:4px;">Order status</label>
              <select name="order_status"><?php echo adminOrderStatusOptions($order['order_status']); ?></select>
            </div>
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
            <button type="submit" class="abtn abtn-primary">Update</button>
          </form>

          <form method="post" action="view.php?id=<?php echo (int)$id; ?>" style="display:flex;gap:8px;align-items:flex-end;">
            <div>
              <label class="muted" style="font-size:12px;display:block;margin-bottom:4px;">Payment status</label>
              <select name="payment_status">
                <?php foreach (['pending', 'paid', 'failed', 'refunded'] as $ps): ?>
                <option value="<?php echo e($ps); ?>" <?php echo $order['payment_status'] === $ps ? 'selected' : ''; ?>><?php echo ucfirst($ps); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <input type="hidden" name="action" value="payment">
            <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
            <button type="submit" class="abtn abtn-secondary">Update</button>
          </form>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>