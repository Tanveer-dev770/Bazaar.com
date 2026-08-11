<?php
/**
 * Order details for a customer.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$user = currentUser();
$id = (int)get('id', 0);
$pdo = getDB();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$id]);
$orderItems = $stmt->fetchAll();

// Order timeline
$timeline = [
    'pending'    => 'Order placed',
    'confirmed'  => 'Order confirmed',
    'processing' => 'Order is being processed',
    'shipped'    => 'Order shipped',
    'delivered'  => 'Order delivered',
];
$statusOrder = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
$currentIdx = array_search($order['order_status'], $statusOrder, true);

$pageTitle = 'Order ' . $order['order_no'];
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container page-title-bar">
    <h1>Order <?php echo e($order['order_no']); ?></h1>
    <p class="muted mb-0">
      Placed on <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?>
      &middot; Status: <span class="status-pill <?php echo e($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></span>
    </p>
  </div>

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
      <div class="flex items-center justify-between wrap gap-2 mb-3">
        <h1 style="font-size:18px;margin:0;">Order Progress</h1>
        <a class="btn btn-light btn-sm" href="<?php echo e(url('orders.php')); ?>">&larr; Back to orders</a>
      </div>

      <!-- Timeline -->
      <div class="order-timeline" style="margin-bottom:24px;">
        <?php foreach ($statusOrder as $i => $st):
          $cls = $i < $currentIdx ? 'done' : ($i === $currentIdx ? 'current' : '');
        ?>
        <div class="tl-item <?php echo $cls; ?>">
          <div class="tl-title"><?php echo $timeline[$st]; ?></div>
          <div class="tl-time">
            <?php if ($i === 0 && (int)$currentIdx >= 0): echo date('M d, Y H:i', strtotime($order['created_at']));
              elseif ($st === 'delivered' && $order['order_status'] === 'delivered'): echo 'Completed';
              elseif ($i === $currentIdx): echo 'In progress';
              else: echo 'Pending';
              endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (in_array($order['order_status'], ['cancelled', 'returned'], true)): ?>
        <div class="tl-item current">
          <div class="tl-title"><?php echo $order['order_status'] === 'cancelled' ? 'Order cancelled' : 'Order returned'; ?></div>
          <div class="tl-time">Final status</div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Items -->
      <h2 style="font-size:16px;">Order Items</h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="text-right">Total</th></tr></thead>
          <tbody>
            <?php foreach ($orderItems as $it): ?>
            <tr>
              <td>
                <span style="display:inline-flex;align-items:center;gap:10px;">
                  <?php if ($it['product_image'] && is_file(ROOT_PATH . '/' . $it['product_image'])): ?>
                  <img src="<?php echo e(BASE_URL . '/' . $it['product_image']); ?>" alt="" class="thumb" style="width:40px;height:40px;object-fit:cover;border-radius:4px;">
                  <?php endif; ?>
                  <?php echo e($it['product_name']); ?>
                </span>
              </td>
              <td><?php echo money($it['unit_price']); ?></td>
              <td><?php echo (int)$it['quantity']; ?></td>
              <td class="text-right"><?php echo money($it['subtotal']); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr><td colspan="3" class="text-right"><strong>Subtotal</strong></td><td class="text-right"><?php echo money($order['subtotal']); ?></td></tr>
            <?php if ($order['discount'] > 0): ?>
            <tr><td colspan="3" class="text-right">Discount (<?php echo e($order['coupon_code']); ?>)</td><td class="text-right">-<?php echo money($order['discount']); ?></td></tr>
            <?php endif; ?>
            <tr><td colspan="3" class="text-right">Shipping</td><td class="text-right"><?php echo $order['shipping_cost'] ? money($order['shipping_cost']) : 'Free'; ?></td></tr>
            <tr><td colspan="3" class="text-right"><strong>Total</strong></td><td class="text-right"><strong><?php echo money($order['total']); ?></strong></td></tr>
          </tbody>
        </table>
      </div>

      <!-- Address & payment -->
      <div class="mt-3" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div>
          <h3 style="font-size:15px;">Shipping Address</h3>
          <p class="muted mb-1" style="font-size:13.5px;"><?php echo e($order['customer_name']); ?></p>
          <p class="muted mb-1" style="font-size:13.5px;"><?php echo e($order['shipping_address']); ?></p>
          <p class="muted mb-1" style="font-size:13.5px;"><?php echo e($order['shipping_city']); ?>, <?php echo e($order['shipping_state']); ?> <?php echo e($order['shipping_postal']); ?></p>
          <p class="muted mb-1" style="font-size:13.5px;"><?php echo e($order['shipping_country']); ?></p>
          <p class="muted" style="font-size:13.5px;">Phone: <?php echo e($order['customer_phone']); ?></p>
        </div>
        <div>
          <h3 style="font-size:15px;">Payment</h3>
          <p class="muted mb-1" style="font-size:13.5px;">Method: <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></p>
          <p class="muted mb-1" style="font-size:13.5px;">Status: <span class="status-pill <?php echo e($order['payment_status']); ?>"><?php echo ucfirst($order['payment_status']); ?></span></p>
          <?php if ($order['payment_method'] === 'bank' && $order['payment_status'] !== 'paid'): ?>
          <div class="form-hint" style="background:#f8fafb;border:1px solid #eee;border-radius:6px;padding:10px;margin-top:8px;">
            <strong>Bank details:</strong><br><?php echo nl2br(e(getSetting('bank_details', ''))); ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>