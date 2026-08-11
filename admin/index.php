<?php
/**
 * Admin dashboard.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$pdo = getDB();

// ---------- Stats ----------
$stats = [];
$stats['total_sales']        = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE order_status NOT IN ('cancelled','returned')")->fetchColumn();
$stats['total_orders']       = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$stats['pending_orders']     = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
$stats['processing_orders']  = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('confirmed','processing')")->fetchColumn();
$stats['completed_orders']   = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'delivered'")->fetchColumn();
$stats['cancelled_orders']   = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('cancelled','returned')")->fetchColumn();
$stats['total_customers']    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$stats['total_products']     = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$stats['active_products']    = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE status = 1')->fetchColumn();
$stats['low_stock']          = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock <= low_stock_threshold AND status = 1')->fetchColumn();
$stats['out_of_stock']       = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0')->fetchColumn();

// Recent orders
$recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();

// Top selling products
$topProducts = $pdo->query(
    "SELECT p.id, p.name, COALESCE(SUM(oi.quantity),0) AS qty, p.sale_price, p.price, pi.image, p.stock
     FROM products p
     LEFT JOIN order_items oi ON oi.product_id = p.id
     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
     GROUP BY p.id
     ORDER BY qty DESC
     LIMIT 5"
)->fetchAll();

// Sales last 7 days
$sales7d = $pdo->query(
    "SELECT DATE(created_at) AS day, COALESCE(SUM(total),0) AS sales
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND order_status NOT IN ('cancelled','returned')
     GROUP BY DATE(created_at)"
)->fetchAll();
$salesMap = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $salesMap[$d] = 0;
}
foreach ($sales7d as $row) {
    $salesMap[$row['day']] = (float)$row['sales'];
}

// Order status distribution
$orderDist = $pdo->query(
    "SELECT order_status, COUNT(*) AS n FROM orders GROUP BY order_status"
)->fetchAll();
$distTotal = max(1, array_sum(array_column($orderDist, 'n')));

$adminTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-ico ico-orange"><?php echo bzIcon('wallet'); ?></div>
    <div>
      <div class="stat-num"><?php echo adminMoney($stats['total_sales']); ?></div>
      <div class="stat-lbl">Total Sales</div>
      <div class="stat-sub"><?php echo (int)$stats['total_orders']; ?> orders</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico ico-blue"><?php echo bzIcon('doc'); ?></div>
    <div>
      <div class="stat-num"><?php echo (int)$stats['pending_orders']; ?></div>
      <div class="stat-lbl">Pending Orders</div>
      <div class="stat-sub"><?php echo (int)$stats['processing_orders']; ?> processing</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico ico-green"><?php echo bzIcon('check'); ?></div>
    <div>
      <div class="stat-num"><?php echo (int)$stats['completed_orders']; ?></div>
      <div class="stat-lbl">Completed Orders</div>
      <div class="stat-sub"><?php echo (int)$stats['cancelled_orders']; ?> cancelled</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico ico-purple"><?php echo bzIcon('users'); ?></div>
    <div>
      <div class="stat-num"><?php echo (int)$stats['total_customers']; ?></div>
      <div class="stat-lbl">Customers</div>
      <div class="stat-sub"><?php echo (int)$stats['total_products']; ?> products</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico ico-red"><?php echo bzIcon('alert'); ?></div>
    <div>
      <div class="stat-num"><?php echo (int)$stats['low_stock']; ?></div>
      <div class="stat-lbl">Low Stock Products</div>
      <div class="stat-sub"><?php echo (int)$stats['out_of_stock']; ?> out of stock</div>
    </div>
  </div>
</div>

<div class="chart-row">
  <div class="card">
    <div class="card-header"><h3>Sales - Last 7 Days</h3><span class="sub"><?php echo getSetting('currency_symbol', '৳'); ?></span></div>
    <div class="card-body">
      <div class="chart-bars" id="salesBarChart">
        <?php foreach ($salesMap as $day => $sales): ?>
        <div class="chart-bar-col">
          <div class="chart-bar" data-value="<?php echo e($sales); ?>" title="<?php echo e($sales); ?>"><span class="bar-val"><?php echo round($sales); ?></span></div>
          <div class="bar-lbl"><?php echo date('D', strtotime($day)); ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3>Order Status</h3></div>
    <div class="card-body" style="text-align:center;">
      <div class="doughnut" id="orderDoughnut">
        <div class="doughnut-center"><span class="dnum">0</span><small>Shipped %</small></div>
      </div>
      <div class="chart-legend" style="justify-content:center;margin-top:14px;">
        <?php
        $colors = ['#ff6b00','#2e7d32','#1a73e8','#d32f2f','#7b1fa2','#00838f'];
        foreach ($orderDist as $i => $d):
          $pct = round(($d['n'] / $distTotal) * 100);
        ?>
        <span><span class="dot" style="background:<?php echo $colors[$i % count($colors)]; ?>;"></span><?php echo ucfirst($d['order_status']); ?> (<?php echo $pct; ?>%)</span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="chart-row">
  <div class="card">
    <div class="card-header"><h3>Recent Orders</h3><a class="abtn abtn-secondary abtn-sm" href="<?php echo e(BASE_URL . '/admin/orders/'); ?>">View all</a></div>
    <div class="card-body flush">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($recentOrders as $o):
              $pm = ['cod'=>'COD','bank'=>'Bank','online'=>'Online'];
            ?>
            <tr>
              <td><a href="<?php echo e(BASE_URL . '/admin/orders/view.php?id=' . (int)$o['id']); ?>"><?php echo e($o['order_no']); ?></a></td>
              <td><?php echo e($o['customer_name']); ?></td>
              <td><?php echo date('M d', strtotime($o['created_at'])); ?></td>
              <td><strong><?php echo adminMoney($o['total']); ?></strong></td>
              <td><span class="pill <?php echo e($o['payment_status']); ?>"><?php echo $pm[$o['payment_method']] ?? $o['payment_method']; ?></span></td>
              <td><span class="pill <?php echo e($o['order_status']); ?>"><?php echo ucfirst($o['order_status']); ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3>Top Selling Products</h3><a class="abtn abtn-secondary abtn-sm" href="<?php echo e(BASE_URL . '/admin/products/'); ?>">View all</a></div>
    <div class="card-body flush">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Product</th><th>Qty Sold</th><th>Stock</th></tr></thead>
          <tbody>
            <?php foreach ($topProducts as $p): ?>
            <tr>
              <td>
                <span style="display:inline-flex;align-items:center;gap:10px;">
                  <?php if ($p['image']): ?>
                    <img src="<?php echo e(preg_match('/^uploads\//', $p['image']) ? BASE_URL . '/' . $p['image'] : $p['image']); ?>" alt="" class="thumb">
                  <?php endif; ?>
                  <span class="prod-name"><?php echo e($p['name']); ?></span>
                </span>
              </td>
              <td><strong><?php echo (int)$p['qty']; ?></strong></td>
              <td><span class="pill <?php echo (int)$p['stock'] > 0 ? 'active' : 'inactive'; ?>"><?php echo (int)$p['stock']; ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (window.bzBarChart) window.bzBarChart('salesBarChart');
    if (window.bzDoughnut) {
      window.bzDoughnut('orderDoughnut', <?php echo json_encode(array_map(function ($d) { $pct = round((int)$d['n'] / 100, 4); return ['label' => $d['order_status'], 'value' => (int)$d['n']]; }, $orderDist)); ?>);
    }
  });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>