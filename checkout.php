<?php
/**
 * Checkout page + order placement (COD, Bank, placeholder online payment).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$user = currentUser();

$errors = [];
$form = [
    'customer_name'    => $user['full_name'] ?? '',
    'customer_email'   => $user['email'] ?? '',
    'customer_phone'   => $user['phone'] ?? '',
    'shipping_address' => '',
    'shipping_city'    => '',
    'shipping_state'   => '',
    'shipping_postal'  => '',
    'shipping_country' => 'Bangladesh',
    'payment_method'   => 'cod',
    'note'             => '',
];

// Load default address for logged-in users
if ($user) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC LIMIT 1');
        $stmt->execute([$user['id']]);
        $addr = $stmt->fetch();
        if ($addr) {
            $form = array_merge($form, [
                'customer_name'    => $addr['recipient_name'] ?: $user['full_name'],
                'customer_phone'   => $addr['phone'] ?: $user['phone'],
                'shipping_address' => $addr['address_line'],
                'shipping_city'    => $addr['city'],
                'shipping_state'   => $addr['state'],
                'shipping_postal'  => $addr['postal_code'],
                'shipping_country' => $addr['country'],
            ]);
        }
    } catch (Throwable $e) {
        // ignore
    }
}

// Buy now: build a single-product cart snapshot
$buyNow = false;
if (isset($_GET['buynow']) && !empty($_SESSION['buy_now'])) {
    $bn = $_SESSION['buy_now'];
    $stmt = $pdo->prepare('SELECT p.*, pi.image FROM products p LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id WHERE p.id = ? AND p.status = 1');
    $stmt->execute([(int)$bn['product_id']]);
    $prod = $stmt->fetch();
    if ($prod) {
        $items = [[
            'key' => (int)$prod['id'],
            'qty' => min((int)$bn['qty'], (int)$prod['stock']),
            'price' => productPrice($prod),
            'product' => $prod,
        ]];
        $buyNow = true;
    } else {
        unset($_SESSION['buy_now']);
    }
}

// Normal cart
if (!$buyNow) {
    $items = cartItems();
    unset($_SESSION['buy_now']);
}

$subtotal = 0;
foreach ($items as $it) {
    $subtotal += $it['line_total'];
}

$threshold = (float)getSetting('free_shipping_threshold', 499);
$shipping = 0;
if ($subtotal > 0 && $subtotal < $threshold) {
    $shipping = (float)getSetting('flat_shipping_cost', 49);
}

$coupon = $_SESSION['coupon'] ?? null;
$discount = 0;
if ($coupon) {
    $discount = min((float)$coupon['value'], $subtotal);
}
$grand = max(0, $subtotal - $discount) + $shipping;

// Payment gateways enabled
$codEnabled = getSetting('cod_enabled', '1') === '1';
$bankEnabled = getSetting('bank_enabled', '1') === '1';
$onlineEnabled = getSetting('online_enabled', '0') === '1';

// ---------- Order placement ----------
if (isPost() && isset($_POST['place_order'])) {
    requireCsrf();

    if (empty($items)) {
        flash('error', 'Your cart is empty.');
        header('Location: ' . url('cart.php'));
        exit;
    }

    foreach (['customer_name', 'customer_email', 'customer_phone', 'shipping_address', 'shipping_city', 'shipping_country'] as $f) {
        $form[$f] = post($f);
    }
    foreach (['shipping_state', 'shipping_postal', 'note', 'payment_method'] as $f) {
        $form[$f] = post($f);
    }

    // Validation
    if (mb_strlen($form['customer_name']) < 3) {
        $errors['customer_name'] = 'Please enter your full name.';
    }
    if (!filter_var($form['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['customer_email'] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $form['customer_phone'])) {
        $errors['customer_phone'] = 'Enter a valid phone number.';
    }
    if (mb_strlen($form['shipping_address']) < 5) {
        $errors['shipping_address'] = 'Enter your full delivery address.';
    }
    if (mb_strlen($form['shipping_city']) < 2) {
        $errors['shipping_city'] = 'Enter your city.';
    }
    if (mb_strlen($form['shipping_country']) < 2) {
        $errors['shipping_country'] = 'Enter your country.';
    }

    if (!in_array($form['payment_method'], ['cod', 'bank', 'online'], true)) {
        $errors['payment_method'] = 'Invalid payment method.';
    }
    if ($form['payment_method'] === 'cod' && !$codEnabled) {
        $errors['payment_method'] = 'Cash on delivery is not available.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Generate unique order number
            do {
                $orderNo = 'BZ-' . date('Y') . '-' . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
                $exists = $pdo->prepare('SELECT id FROM orders WHERE order_no = ?');
                $exists->execute([$orderNo]);
            } while ($exists->fetch());

            $orderStatus = 'pending';
            // Free shipping threshold check done already

            $stmt = $pdo->prepare(
                "INSERT INTO orders
                 (order_no, user_id, guest_email, customer_name, customer_email, customer_phone,
                  shipping_address, shipping_city, shipping_state, shipping_postal, shipping_country,
                  subtotal, discount, coupon_code, shipping_cost, total, payment_method, payment_status, order_status, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $orderNo,
                isLoggedIn() ? (int)$_SESSION['user_id'] : null,
                isLoggedIn() ? null : $form['customer_email'],
                $form['customer_name'],
                $form['customer_email'],
                $form['customer_phone'],
                $form['shipping_address'],
                $form['shipping_city'],
                $form['shipping_state'],
                $form['shipping_postal'],
                $form['shipping_country'],
                $subtotal,
                $discount,
                $coupon['code'] ?? null,
                $shipping,
                $grand,
                $form['payment_method'],
                $form['payment_method'] === 'bank' || $form['payment_method'] === 'online' ? 'pending' : 'pending',
                $orderStatus,
                $form['note'] !== '' ? $form['note'] : null,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            // Order items + stock decrease + sold count
            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, product_image, unit_price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($items as $it) {
                $p = $it['product'];
                $qty = (int)$it['qty'];
                $itemStmt->execute([
                    $orderId,
                    (int)$p['id'],
                    $p['name'],
                    $p['image'] ?? null,
                    $it['price'],
                    $qty,
                    $it['price'] * $qty,
                ]);
                $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - ?), sold_count = sold_count + ? WHERE id = ?')
                    ->execute([$qty, $qty, (int)$p['id']]);
            }

            // Record coupon usage
            if ($coupon && $discount > 0) {
                if (isLoggedIn()) {
                    $pdo->prepare('INSERT IGNORE INTO coupon_usage (coupon_id, user_id, order_id, discounted_amount) VALUES (?, ?, ?, ?)')
                        ->execute([(int)$coupon['id'], (int)$_SESSION['user_id'], $orderId, $discount]);
                }
                $pdo->prepare('UPDATE coupons SET usage_count = usage_count + 1 WHERE id = ?')->execute([(int)$coupon['id']]);
            }

            // Save address for logged-in users
            if (isLoggedIn()) {
                $pdo->prepare(
                    'INSERT INTO addresses (user_id, label, recipient_name, phone, address_line, city, state, postal_code, country, is_default)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    (int)$_SESSION['user_id'],
                    'Checkout ' . date('M Y'),
                    $form['customer_name'],
                    $form['customer_phone'],
                    $form['shipping_address'],
                    $form['shipping_city'],
                    $form['shipping_state'],
                    $form['shipping_postal'],
                    $form['shipping_country'],
                    0,
                ]);
            }

            // Clear cart for logged-in users, or buy-now snapshot for guests
            if (!$buyNow) {
                if (isLoggedIn()) {
                    $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$_SESSION['user_id']]);
                } else {
                    $_SESSION['cart'] = [];
                }
            }
            unset($_SESSION['coupon'], $_SESSION['buy_now']);

            $pdo->commit();

            $_SESSION['last_order'] = $orderNo;
            header('Location: ' . url('order-success.php'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Checkout error: ' . $e->getMessage());
            flash('error', 'There was a problem placing your order. Please try again.');
        }
    }
}

if (empty($items) && !isset($_POST['place_order'])) {
    flash('info', 'Your cart is empty. Add some products before checkout.');
}

$pageTitle = 'Checkout';
$metaDescription = 'Checkout securely at ' . getSetting('site_name', '');
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container page-title-bar">
    <h1>Checkout</h1>
  </div>

  <div class="container">
    <?php if ($items): ?>
    <div class="checkout-layout">
      <div>
        <?php if ($errors): ?>
        <div class="flash flash-error" role="alert">
          <span>Please fix the highlighted fields and try again.</span>
        </div>
        <?php endif; ?>

        <form method="post" action="<?php echo e(currentUrl()); ?>" id="checkoutForm" novalidate>
          <?php echo csrfField(); ?>

          <!-- Customer -->
          <section class="checkout-panel">
            <h2><span class="step-num">1</span> Customer Information</h2>
            <div class="form-grid">
              <div class="form-group">
                <label for="customer_name">Full Name <span class="req">*</span></label>
                <input type="text" id="customer_name" name="customer_name" value="<?php echo e($form['customer_name']); ?>" required autocomplete="name">
                <span class="field-error"><?php echo e($errors['customer_name'] ?? ''); ?></span>
              </div>
              <div class="form-group">
                <label for="customer_email">Email <span class="req">*</span></label>
                <input type="email" id="customer_email" name="customer_email" value="<?php echo e($form['customer_email']); ?>" required autocomplete="email">
                <span class="field-error"><?php echo e($errors['customer_email'] ?? ''); ?></span>
              </div>
              <div class="form-group full">
                <label for="customer_phone">Phone Number <span class="req">*</span></label>
                <input type="tel" id="customer_phone" name="customer_phone" value="<?php echo e($form['customer_phone']); ?>" required autocomplete="tel" placeholder="+880 1XXX-XXXXXX">
                <span class="field-error"><?php echo e($errors['customer_phone'] ?? ''); ?></span>
              </div>
            </div>
          </section>

          <!-- Shipping -->
          <section class="checkout-panel">
            <h2><span class="step-num">2</span> Shipping Address</h2>
            <div class="form-grid">
              <div class="form-group full">
                <label for="shipping_address">Address <span class="req">*</span></label>
                <textarea id="shipping_address" name="shipping_address" rows="2" required><?php echo e($form['shipping_address']); ?></textarea>
                <span class="field-error"><?php echo e($errors['shipping_address'] ?? ''); ?></span>
              </div>
              <div class="form-group">
                <label for="shipping_city">City <span class="req">*</span></label>
                <input type="text" id="shipping_city" name="shipping_city" value="<?php echo e($form['shipping_city']); ?>" required>
                <span class="field-error"><?php echo e($errors['shipping_city'] ?? ''); ?></span>
              </div>
              <div class="form-group">
                <label for="shipping_state">State / Division</label>
                <input type="text" id="shipping_state" name="shipping_state" value="<?php echo e($form['shipping_state']); ?>">
              </div>
              <div class="form-group">
                <label for="shipping_postal">Postal Code</label>
                <input type="text" id="shipping_postal" name="shipping_postal" value="<?php echo e($form['shipping_postal']); ?>">
              </div>
              <div class="form-group">
                <label for="shipping_country">Country <span class="req">*</span></label>
                <select id="shipping_country" name="shipping_country" required>
                  <?php foreach (['Bangladesh', 'India', 'Pakistan', 'Nepal', 'Sri Lanka', 'Other'] as $c): ?>
                    <option value="<?php echo e($c); ?>" <?php echo $form['shipping_country'] === $c ? 'selected' : ''; ?>><?php echo e($c); ?></option>
                  <?php endforeach; ?>
                </select>
                <span class="field-error"><?php echo e($errors['shipping_country'] ?? ''); ?></span>
              </div>
            </div>
          </section>

          <!-- Payment -->
          <section class="checkout-panel">
            <h2><span class="step-num">3</span> Payment Method</h2>

            <?php if ($codEnabled): ?>
            <label class="pay-option">
              <input type="radio" name="payment_method" value="cod" <?php echo $form['payment_method'] === 'cod' ? 'checked' : ''; ?>>
              <span class="pay-ico"><?php echo bzIcon('wallet'); ?></span>
              <span>
                <span class="pay-name">Cash on Delivery</span>
                <span class="pay-desc">Pay with cash when your order arrives.</span>
              </span>
            </label>
            <?php endif; ?>

            <?php if ($bankEnabled): ?>
            <label class="pay-option">
              <input type="radio" name="payment_method" value="bank" <?php echo $form['payment_method'] === 'bank' ? 'checked' : ''; ?>>
              <span class="pay-ico"><?php echo bzIcon('wallet'); ?></span>
              <span>
                <span class="pay-name">Bank / Manual Payment</span>
                <span class="pay-desc">Transfer to our bank account, then we confirm your order.</span>
              </span>
            </label>
            <div id="bankInfo" style="display:none;" class="form-hint mb-2" style="margin-bottom:12px;padding:10px;background:#f8fafb;border-radius:6px;">
              <strong>Bank Details:</strong><br>
              <?php echo nl2br(e(getSetting('bank_details', ''))); ?>
            </div>
            <?php endif; ?>

            <?php if ($onlineEnabled): ?>
            <label class="pay-option">
              <input type="radio" name="payment_method" value="online">
              <span class="pay-ico"><?php echo bzIcon('shield'); ?></span>
              <span>
                <span class="pay-name">Online Payment</span>
                <span class="pay-desc">Card / mobile wallet payment (coming soon).</span>
              </span>
            </label>
            <?php endif; ?>

            <?php if (!$codEnabled && !$bankEnabled && !$onlineEnabled): ?>
            <p class="muted">No payment methods are currently enabled by the store admin.</p>
            <?php endif; ?>
            <span class="field-error"><?php echo e($errors['payment_method'] ?? ''); ?></span>

            <div class="form-group full" style="margin-top:14px;">
              <label for="note">Order Note (optional)</label>
              <textarea id="note" name="note" rows="2" placeholder="Delivery instructions, landmark, etc."><?php echo e($form['note']); ?></textarea>
            </div>
          </section>
        </form>
      </div>

      <!-- Summary -->
      <aside class="cart-summary" aria-label="Order summary">
        <h3>Your Order</h3>
        <div class="summary-product-list">
          <?php foreach ($items as $it): $p = $it['product']; ?>
          <div class="summary-row" style="gap:8px;">
            <span style="display:inline-flex;align-items:center;gap:8px;min-width:0;">
              <img src="<?php echo e(productImage($p)); ?>" alt="" style="width:34px;height:34px;object-fit:cover;border-radius:4px;border:1px solid #eee;" loading="lazy" width="34" height="34">
              <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:190px;"><?php echo e($p['name']); ?> &times; <?php echo (int)$it['qty']; ?></span>
            </span>
            <span><?php echo money($it['line_total']); ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="summary-row"><span>Subtotal</span><span data-cart-subtotal><?php echo money($subtotal); ?></span></div>
        <?php if ($discount > 0): ?>
        <div class="summary-row discount" data-cart-discount><span>Discount (<?php echo e($coupon['code'] ?? ''); ?>)</span><span>-<?php echo money($discount); ?></span></div>
        <?php else: ?>
        <div class="summary-row discount" data-cart-discount style="display:none;"><span>Discount</span><span>--</span></div>
        <?php endif; ?>
        <div class="summary-row"><span>Shipping</span><span data-cart-shipping><?php echo $shipping > 0 ? money($shipping) : 'Free'; ?></span></div>
        <div class="summary-row grand"><span>Total</span><span data-cart-grand><?php echo money($grand); ?></span></div>

        <button type="submit" form="checkoutForm" class="btn btn-primary btn-block btn-lg mt-2" <?php echo ($codEnabled || $bankEnabled || $onlineEnabled) ? '' : 'disabled'; ?>>
          <?php echo $form['payment_method'] === 'bank' ? 'Place Order (Bank)' : 'Place Order'; ?>
        </button>
        <p class="muted text-center" style="font-size:12px;margin-top:10px;"><?php echo bzIcon('shield-check'); ?> Your information is safe with us</p>
      </aside>
    </div>
    <?php else: ?>
    <div class="cart-empty">
      <span data-icon="cart" aria-hidden="true"></span>
      <h3>Your cart is empty</h3>
      <p class="muted">Add some products before checking out.</p>
      <a href="<?php echo e(url('index.php')); ?>" class="btn btn-primary">Start Shopping</a>
    </div>
    <?php endif; ?>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>