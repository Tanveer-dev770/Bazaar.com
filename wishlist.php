<?php
/**
 * Wishlist page.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product-card.php';

requireLogin();

$user = currentUser();
$pdo = getDB();

$stmt = $pdo->prepare(
    "SELECT p.*, pi.image FROM wishlist w
     JOIN products p ON p.id = w.product_id
     LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
     WHERE w.user_id = ? AND p.status = 1
     ORDER BY w.created_at DESC"
);
$stmt->execute([$user['id']]);
$products = $stmt->fetchAll();

$pageTitle = 'My Wishlist';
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
        <li><a href="<?php echo e(url('orders.php')); ?>"><span data-icon="doc"></span> My Orders</a></li>
        <li><a class="active" href="<?php echo e(url('wishlist.php')); ?>"><span data-icon="heart"></span> My Wishlist</a></li>
        <li class="logout-row"><a href="<?php echo e(url('logout.php')); ?>"><span data-icon="logout"></span> Logout</a></li>
      </ul>
    </aside>

    <div class="account-content">
      <h1>My Wishlist (<?php echo count($products); ?>)</h1>

      <?php if ($products): ?>
      <div class="product-grid">
        <?php foreach ($products as $p): echo bazaar_product_card($p); endforeach; ?>
      </div>
      <?php else: ?>
      <div class="cart-empty">
        <span data-icon="heart" aria-hidden="true"></span>
        <h3>Your wishlist is empty</h3>
        <p class="muted">Tap the heart on any product to save it here.</p>
        <a href="<?php echo e(url('index.php')); ?>" class="btn btn-primary">Explore Products</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>