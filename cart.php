<?php
/**
 * Shopping cart page.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$items = cartItems();
$subtotal = cartSubtotal();

// Shipping
$threshold = (float)getSetting('free_shipping_threshold', 499);
$shipping = 0;
if ($subtotal > 0 && $subtotal < $threshold) {
    $shipping = (float)getSetting('flat_shipping_cost', 49);
}

// Coupon
$coupon = $_SESSION['coupon'] ?? null;
$discount = 0;
if ($coupon) {
    $discount = (float)$coupon['value'];
    $discount = min($discount, $subtotal);
}
$grand = max(0, $subtotal - $discount) + $shipping;

$pageTitle = 'Shopping Cart';
$metaDescription = 'Review the items in your shopping cart at ' . getSetting('site_name', '');
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container page-title-bar">
    <h1>My Cart <span class="muted" style="font-size:15px;font-weight:400;">(<?php echo count($items); ?> item<?php echo count($items) === 1 ? '' : 's'; ?>)</span></h1>
  </div>

  <div class="container">
    <?php if ($items): ?>
    <div class="cart-layout">
      <div class="cart-table">
        <?php foreach ($items as $it): $p = $it['product']; ?>
        <div class="cart-row" data-cart-row="<?php echo (int)$p['id']; ?>">
          <a href="<?php echo e(url('product.php?id=' . (int)$p['id'])); ?>">
            <img class="cart-img" src="<?php echo e(productImage($p)); ?>" alt="<?php echo e($p['name']); ?>" loading="lazy" width="90" height="90">
          </a>
          <div>
            <div class="cart-name"><a href="<?php echo e(url('product.php?id=' . (int)$p['id'])); ?>"><?php echo e($p['name']); ?></a></div>
            <div class="muted" style="font-size:12.5px;">
              <?php if ($p['brand_name'] ?? ''): echo e($p['brand_name']); ?><?php endif; ?>
              <?php if (productDiscountPercent($p) > 0): ?>
                <span style="color:#2e7d32;"> (Save <?php echo (int)productDiscountPercent($p); ?>%)</span>
              <?php endif; ?>
            </div>
            <div class="cart-price" data-unit-price="<?php echo e($it['price']); ?>"><?php echo money($it['price']); ?></div>
          </div>
          <div class="cart-qty-wrap">
            <div class="qty-box">
              <button type="button" data-qty-action="dec" aria-label="Decrease quantity" <?php echo $it['qty'] <= 1 ? 'disabled' : ''; ?>>&minus;</button>
              <input type="number" value="<?php echo (int)$it['qty']; ?>" min="1" max="<?php echo (int)$p['stock']; ?>" data-cart-qty aria-label="Quantity">
              <button type="button" data-qty-action="inc" aria-label="Increase quantity" <?php echo $it['qty'] >= (int)$p['stock'] ? 'disabled' : ''; ?>>+</button>
            </div>
          </div>
          <div class="cart-price" style="font-weight:700;" data-line-total><?php echo money($it['line_total']); ?></div>
          <button type="button" class="cart-remove" data-cart-remove aria-label="Remove <?php echo e($p['name']); ?> from cart">
            <span data-icon="trash"></span>
          </button>
        </div>
        <?php endforeach; ?>
        <div style="padding:14px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
          <a href="<?php echo e(url('index.php')); ?>" class="btn btn-light btn-sm">Continue Shopping</a>
          <a href="<?php echo e(url('checkout.php')); ?>" class="btn btn-primary">Proceed to Checkout</a>
        </div>
      </div>

      <aside class="cart-summary" aria-label="Order summary">
        <h3>Order Summary</h3>

        <div class="coupon-box">
          <input type="text" id="couponInput" placeholder="Coupon code" aria-label="Coupon code">
          <button type="button" class="btn btn-secondary btn-sm" id="couponApply">Apply</button>
        </div>
        <div id="couponApplied" class="mb-2" <?php echo $coupon ? '' : 'style="display:none"'; ?>>
          <?php if ($coupon): ?>
            Coupon <strong><?php echo e($coupon['code']); ?></strong> applied.
            <button type="button" class="btn-link" id="couponRemove" style="border:0;background:none;color:#d32f2f;text-decoration:underline;cursor:pointer;">Remove</button>
          <?php endif; ?>
        </div>

        <div class="summary-row"><span>Items Subtotal</span><span data-cart-subtotal><?php echo money($subtotal); ?></span></div>
        <div class="summary-row discount" <?php echo $discount > 0 ? '' : 'style="display:none"'; ?>><span>Discount</span><span data-cart-discount>-<?php echo money($discount); ?></span></div>
        <div class="summary-row"><span>Shipping</span><span data-cart-shipping><?php echo $shipping > 0 ? money($shipping) : 'Free'; ?></span></div>
        <div class="summary-row grand"><span>Grand Total</span><span data-cart-grand><?php echo money($grand); ?></span></div>

        <a href="<?php echo e(url('checkout.php')); ?>" class="btn btn-primary btn-block btn-lg mt-2">Proceed to Checkout</a>
        <p class="muted text-center" style="font-size:12px;margin-top:10px;"><?php echo bzIcon('shield-check'); ?> Secure checkout - your data is protected</p>
      </aside>
    </div>
    <?php else: ?>
    <div class="cart-empty">
      <span data-icon="cart" aria-hidden="true"></span>
      <h3>Your cart is empty</h3>
      <p class="muted">Looks like you haven&apos;t added anything yet. Explore our collections!</p>
      <a href="<?php echo e(url('index.php')); ?>" class="btn btn-primary">Start Shopping</a>
    </div>
    <?php endif; ?>
  </div>
</main>

<nav class="breadcrumb container" aria-label="Breadcrumb" style="max-width:1240px;margin:16px auto;">
  <a href="<?php echo e(url('index.php')); ?>">Home</a>
  <span class="sep">/</span>
  <span aria-current="page">Cart</span>
</nav>

<?php require_once __DIR__ . '/includes/footer.php'; ?>