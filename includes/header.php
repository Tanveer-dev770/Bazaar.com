<?php
/**
 * Public header include.
 * Expects: $pageTitle (string), optional $metaDescription, $canonicalUrl
 */

require_once __DIR__ . '/functions.php';

$pageTitle = isset($pageTitle) ? $pageTitle : '';
$metaDescription = isset($metaDescription) ? $metaDescription : getSetting('meta_description', '');
$canonicalUrl = isset($canonicalUrl) ? $canonicalUrl : '';

$user = currentUser();
$siteName = getSetting('site_name', APP_NAME);
$announcement = getSetting('announcement', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e(pageTitle($pageTitle)); ?></title>
<meta name="description" content="<?php echo e($metaDescription); ?>">
<?php if ($canonicalUrl !== ''): ?><link rel="canonical" href="<?php echo e($canonicalUrl); ?>"><?php endif; ?>
<meta name="csrf-token" content="<?php echo e(csrfToken()); ?>">
<meta name="theme-color" content="#ff6b00">
<link rel="icon" type="image/svg+xml" href="<?php echo e(BASE_URL . '/assets/images/logos/favicon.svg'); ?>">
<link rel="stylesheet" href="<?php echo e(BASE_URL . '/assets/css/style.css'); ?>">
<link rel="stylesheet" href="<?php echo e(BASE_URL . '/assets/css/responsive.css'); ?>">
<script>document.documentElement.classList.add('js');</script>
</head>
<body data-product-id="<?php echo isset($product) && is_array($product) ? (int)($product['id'] ?? 0) : ''; ?>">
<a class="sr-only" href="#main-content">Skip to main content</a>

<?php echo flashHtml(); ?>

<!-- Announcement bar -->
<?php if ($announcement !== ''): ?>
<div class="topbar">
  <div class="container topbar-inner">
    <div class="topbar-left">
      <span><?php echo e($announcement); ?></span>
    </div>
    <div class="topbar-right">
      <a href="<?php echo e(url('help.php')); ?>" class="no-route-check">Help</a>
      <span class="divider">|</span>
      <a href="<?php echo e(url('deals.php')); ?>">Save More</a>
      <span class="divider">|</span>
      <a href="<?php echo e(url('login.php')); ?>">Language</a>
      <span class="divider">|</span>
      <?php if ($user): ?>
        <a href="<?php echo e(url('account.php')); ?>"><?php echo e($user['full_name']); ?></a>
        <span class="divider">|</span>
        <a href="<?php echo e(url('logout.php')); ?>">Logout</a>
      <?php else: ?>
        <a href="<?php echo e(url('login.php')); ?>">Login</a>
        <span class="divider">|</span>
        <a href="<?php echo e(url('register.php')); ?>">Sign Up</a>
      <?php endif; ?>
      <span class="divider">|</span>
      <a href="<?php echo e(url('orders.php')); ?>">Track Order</a>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Main header -->
<header class="header">
  <div class="container header-inner">
    <button type="button" class="hamburger" id="navToggle" aria-label="Open menu" aria-expanded="false">
      <span data-icon="menu"></span>
    </button>

    <div class="logo">
      <a href="<?php echo e(url('index.php')); ?>" aria-label="<?php echo e($siteName); ?> home">
        <span class="logo-mark">B</span>
        <span><?php echo e($siteName); ?><span class="tag">MARKETPLACE</span></span>
      </a>
    </div>

    <div class="search-wrap">
      <form class="search-form" action="<?php echo e(url('search.php')); ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Search for products, brands and more..." aria-label="Search products" value="<?php echo e(get('q')); ?>" autocomplete="off">
        <button type="submit" aria-label="Search"><span data-icon="search"></span></button>
      </form>
    </div>

    <div class="header-actions">
      <a class="header-link" href="<?php echo e(url('account.php')); ?>" aria-label="My account">
        <span data-icon="user"></span>
        <span class="h-label">
          <?php if ($user): ?>
            Hi, <?php echo e(mb_substr($user['full_name'], 0, 10)); ?>
            <small>My Account</small>
          <?php else: ?>
            Login
            <small>My Account</small>
          <?php endif; ?>
        </span>
      </a>
      <a class="header-link cart-link" href="<?php echo e(url('cart.php')); ?>" aria-label="Shopping cart, <?php echo (int)cartCount(); ?> items">
        <span data-icon="cart"></span>
        <span class="cart-count" <?php echo cartCount() > 0 ? '' : 'style="display:none"'; ?>><?php echo (int)cartCount(); ?></span>
        <span class="h-label">Cart<small>My Cart</small></span>
      </a>
    </div>
  </div>
</header>

<?php require_once __DIR__ . '/navbar.php'; ?>
