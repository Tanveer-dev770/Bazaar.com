<?php
/**
 * Help Center / contact / returns / shipping / about page.
 * Simple static service-content page backed by settings info.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$section = get('section', 'help');
$sections = [
    'help'    => ['title' => 'Help Center', 'icon' => 'shield'],
    'contact' => ['title' => 'Contact Us', 'icon' => 'mail'],
    'returns' => ['title' => 'Returns &amp; Refunds', 'icon' => 'refresh'],
    'shipping'=> ['title' => 'Shipping Information', 'icon' => 'truck'],
    'payment' => ['title' => 'Payment Options', 'icon' => 'wallet'],
    'about'   => ['title' => 'About Us', 'icon' => 'grid'],
];
if (!isset($sections[$section])) {
    $section = 'help';
}

$siteName = getSetting('site_name', 'Bazaar');
$freeThreshold = money((float)getSetting('free_shipping_threshold', 499));
$flatShipping = money((float)getSetting('flat_shipping_cost', 49));

$pageBody = '';
switch ($section) {
    case 'help':
        $pageBody = "<p>Welcome to the {$siteName} Help Center. Find answers to common questions below.</p>
        <h3>Frequently Asked Questions</h3>
        <p><strong>How do I place an order?</strong><br>Browse products, add items to your cart, then checkout. You can pay with cash on delivery, bank transfer, or online payment.</p>
        <p><strong>Can I track my order?</strong><br>Log in to your account, open My Orders and click Details on any order to see its current status.</p>
        <p><strong>How do I apply a coupon?</strong><br>On the cart or checkout page, enter your coupon code in the coupon box and click Apply.</p>
        <p><strong>I forgot my password</strong><br>Use the Forgot Password link on the login page to reset it.</p>";
        break;
    case 'contact':
        $pageBody = "<p>We're here to help. Reach us any time.</p>
        <p><strong>Email:</strong> " . e(getSetting('site_email', '')) . "<br><strong>Phone:</strong> " . e(getSetting('site_phone', '')) . "<br><strong>Hours:</strong> Sat-Thu, 9am - 9pm</p>
        <p>For order-related questions please quote your order number.</p>";
        break;
    case 'returns':
        $pageBody = "<p>We want you to love every purchase.</p>
        <h3>Return Policy</h3>
        <ul><li>7-day return window on most items from the delivery date.</li><li>Items must be unused, with original tags and packaging.</li><li>Some categories (grocery, personal care) cannot be returned once opened.</li><li>Refunds are processed within 3-5 business days.</li></ul>";
        break;
    case 'shipping':
        $pageBody = "<p>We deliver across the country.</p>
        <h3>Delivery Information</h3>
        <ul><li>Orders are processed within 24 hours.</li><li>Standard delivery takes 3-7 business days.</li><li>Free shipping on orders over {$freeThreshold}.</li><li>Flat shipping fee of {$flatShipping} applies below {$freeThreshold}.</li></ul>";
        break;
    case 'payment':
        $pageBody = "<p>Your payment options: </p>
        <h3>Payment Methods</h3>
        <ul><li><strong>Cash on Delivery (COD)</strong> - pay when your order arrives.</li><li><strong>Bank Transfer</strong> - transfer to our bank account and we confirm your order.</li><li><strong>Online Payment</strong> - card &amp; mobile wallet (coming soon).</li></ul>";
        break;
    case 'about':
        $pageBody = "<p>{$siteName} is a fictional online marketplace demonstration project built to showcase a complete e-commerce experience - catalog, cart, checkout, customer accounts and a full admin panel.</p>
        <p>All brand names, product names and descriptions on this site are original placeholders created for this demo.</p>";
        break;
}

$pageTitle = $sections[$section]['title'];
$metaDescription = strip_tags(preg_replace('/<[^>]*>/', ' ', mb_substr($pageBody, 0, 150)));
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="page-head">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo e(url('index.php')); ?>">Home</a>
        <span class="sep">/</span>
        <span aria-current="page"><?php echo e($sections[$section]['title']); ?></span>
      </nav>
    </div>
  </div>

  <div class="container" style="margin:20px auto;">
    <div class="checkout-layout">
      <div class="checkout-panel">
        <h2><span data-icon="<?php echo e($sections[$section]['icon']); ?>" style="color:#ff6b00;"></span> <?php echo $sections[$section]['title']; ?></h2>
        <?php echo $pageBody; ?>
      </div>

      <aside class="card-flat">
        <h3 style="font-size:15px;">Other Help Topics</h3>
        <ul style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($sections as $key => $info):
            $active = $key === $section ? ' style="color:#ff6b00;font-weight:600;"' : '';
          ?>
          <li><a href="<?php echo e(url('help.php?section=' . $key)); ?>"<?php echo $active; ?>><?php echo $info['title']; ?></a></li>
          <?php endforeach; ?>
        </ul>
      </aside>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>