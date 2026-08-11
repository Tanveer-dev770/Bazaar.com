<?php
/**
 * Order success page.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$orderNo = $_SESSION['last_order'] ?? null;
if (!$orderNo) {
    header('Location: ' . url('index.php'));
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_no = ?');
$stmt->execute([$orderNo]);
$order = $stmt->fetch();

if (!$order) {
    unset($_SESSION['last_order']);
    header('Location: ' . url('index.php'));
    exit;
}

// Only the purchaser or a guest with matching email can view
if ($order['user_id'] && isLoggedIn() && (int)$_SESSION['user_id'] !== (int)$order['user_id']) {
    http_response_code(403);
    require_once __DIR__ . '/403.php';
    exit;
}

// Items
$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$order['id']]);
$orderItems = $stmt->fetchAll();

$pageTitle = 'Order Confirmed';
$metaDescription = 'Your order has been placed successfully.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container">
    <div class="success-box">
      <div class="big-check"><?php echo bzIcon('check'); ?></div>
      <h1>Order Placed Successfully!</h1>
      <p class="muted">Thank you for shopping with <?php echo e(getSetting('site_name', 'us')); ?>. Your order has been received.</p>
      <div class="order-no">Order Number: <strong><?php echo e($order['order_no']); ?></strong></div>

      <a href="<?php echo e(url('index.php')); ?>" class="btn btn-secondary">Continue Shopping</a>
      <?php if (isLoggedIn()): ?>
        <a href="<?php echo e(url('order-details.php?id=' . (int)$order['id'])); ?>" class="btn btn-primary">View Order Details</a>
      <?php endif; ?>

      <div class="success-details">
        <h3 style="font-size:16px;">Order Summary</h3>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr><th>Product</th><th>Qty</th><th class="text-right">Price</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $it): ?>
              <tr>
                <td><?php echo e($it['product_name']); ?></td>
                <td><?php echo (int)$it['quantity']; ?></td>
                <td class="text-right"><?php echo money($it['unit_price']); ?></td>
                <td class="text-right"><?php echo money($it['subtotal']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr><td colspan="3" class="text-right">Subtotal</td><td class="text-right"><?php echo money($order['subtotal']); ?></td></tr>
              <?php if ($order['discount'] > 0): ?>
              <tr><td colspan="3" class="text-right">Discount</td><td class="text-right">-<?php echo money($order['discount']); ?></td></tr>
              <?php endif; ?>
              <tr><td colspan="3" class="text-right">Shipping</td><td class="text-right"><?php echo $order['shipping_cost'] ? money($order['shipping_cost']) : 'Free'; ?></td></tr>
              <tr><td colspan="3" class="text-right"><strong>Total</strong></td><td class="text-right"><strong><?php echo money($order['total']); ?></strong></td></tr>
            </tfoot>
          </table>
        </div>

        <div class="mt-3" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div>
            <h4 style="font-size:14px;">Shipping To</h4>
            <p class="muted mb-1" style="font-size:13px;"><?php echo e($order['customer_name']); ?></p>
            <p class="muted mb-1" style="font-size:13px;"><?php echo e($order['shipping_address']); ?></p>
            <p class="muted mb-1" style="font-size:13px;"><?php echo e($order['shipping_city']); ?>, <?php echo e($order['shipping_state']); ?> <?php echo e($order['shipping_postal']); ?>, <?php echo e($order['shipping_country']); ?></p>
            <p class="muted mb-1" style="font-size:13px;"><?php echo e($order['customer_phone']); ?></p>
          </div>
          <div>
            <h4 style="font-size:14px;">Payment</h4>
            <p class="muted mb-1" style="font-size:13px;">
              Method: <strong><?php
                $pm = ['cod' => 'Cash on Delivery', 'bank' => 'Bank Transfer', 'online' => 'Online Payment'];
                echo e($pm[$order['payment_method']] ?? $order['payment_method']);
              ?></strong>
            </p>
            <p class="muted mb-1" style="font-size:13px;">Status: <span class="status-pill <?php echo e($order['payment_status']); ?>"><?php echo ucfirst($order['payment_status']); ?></span></p>
            <p class="muted mb-1" style="font-size:13px;">
              Order status: <span class="status-pill <?php echo e($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></span>
            </p>
          </div>
        </div>

        <p class="muted" style="font-size:12.5px;margin-top:18px;">
          A confirmation email has been sent to <strong><?php echo e($order['customer_email']); ?></strong>.
          Track your order status from your account or with this order number.
        </p>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>