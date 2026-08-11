<?php
/**
 * Admin header include.
 * Expects: $adminTitle (string)
 */

require_once __DIR__ . '/auth.php';

$admin = adminUser();
$adminTitle = isset($adminTitle) ? $adminTitle : 'Admin';
$siteName = getSetting('site_name', 'Bazaar');
$currentAdminFile = $_SERVER['PHP_SELF'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?php echo e($adminTitle); ?> - <?php echo e($siteName); ?> Admin</title>
<link rel="stylesheet" href="<?php echo e(BASE_URL . '/assets/css/admin.css'); ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
</head>
<body class="admin-body">
<div class="admin-wrap">

  <!-- Sidebar -->
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="side-logo">
      <span class="mark">B</span>
      <span><?php echo e($siteName); ?><small>ADMIN PANEL</small></span>
    </div>

    <div class="side-user">
      <div class="av"><?php echo e(mb_substr($admin['full_name'] ?? $admin['username'], 0, 1)); ?></div>
      <div>
        <div class="nm"><?php echo e($admin['full_name'] ?: $admin['username']); ?></div>
        <div class="rl"><?php echo ucfirst($admin['role']); ?></div>
      </div>
    </div>

    <nav class="side-menu" aria-label="Admin navigation">
      <div class="menu-label">Main</div>
      <a class="<?php echo strpos($currentAdminFile, '/admin/index.php') !== false || $currentAdminFile === '/admin/index.php' ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/index.php'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
        Dashboard
      </a>

      <div class="menu-label">Catalog</div>
      <div class="has-sub <?php echo strpos($currentAdminFile, '/admin/products') !== false || strpos($currentAdminFile, '/admin/categories') !== false || strpos($currentAdminFile, '/admin/brands') !== false ? 'open' : ''; ?>">
        <a class="sub-toggle" href="#"><span>Catalog</span><span class="caret">&#9654;</span></a>
        <div class="side-sub">
          <a class="<?php echo strpos($currentAdminFile, '/admin/products') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/products/'); ?>">Products</a>
          <a class="<?php echo strpos($currentAdminFile, '/admin/categories') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/categories/'); ?>">Categories</a>
          <a class="<?php echo strpos($currentAdminFile, '/admin/brands') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/brands/'); ?>">Brands</a>
        </div>
      </div>

      <div class="menu-label">Orders</div>
      <div class="has-sub <?php echo strpos($currentAdminFile, '/admin/orders') !== false ? 'open' : ''; ?>">
        <a class="sub-toggle" href="#"><span>Orders</span><span class="caret">&#9654;</span></a>
        <div class="side-sub">
          <a class="<?php echo strpos($currentAdminFile, '/admin/orders') !== false || strpos($currentAdminFile, '/admin/orders/') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/orders/'); ?>">All Orders</a>
          <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
          <a href="<?php echo e(BASE_URL . '/admin/orders/?status=' . $st); ?>"><?php echo ucfirst($st); ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="menu-label">Customers</div>
      <a class="<?php echo strpos($currentAdminFile, '/admin/customers') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/customers/'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        Customers
      </a>
      <a class="<?php echo strpos($currentAdminFile, '/admin/reviews') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/reviews/'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 0 0 .95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 0 0-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 0 0-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 0 0-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 0 0 .951-.69l1.519-4.674z"/></svg>
        Reviews
      </a>

      <div class="menu-label">Marketing</div>
      <a class="<?php echo strpos($currentAdminFile, '/admin/banners') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/banners/'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        Banners
      </a>
      <a class="<?php echo strpos($currentAdminFile, '/admin/coupons') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/coupons/'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
        Coupons
      </a>

      <div class="menu-label">Settings</div>
      <a class="<?php echo strpos($currentAdminFile, '/admin/settings') !== false ? 'active' : ''; ?>" href="<?php echo e(BASE_URL . '/admin/settings/'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Settings
      </a>
    </nav>

    <div class="side-logout">
      <a href="<?php echo e(BASE_URL . '/admin/logout.php'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Logout
      </a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="page-title"><?php echo e($adminTitle); ?></div>
      <div class="top-right">
        <a href="<?php echo e(BASE_URL . '/index.php'); ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          View Store
        </a>
        <a href="<?php echo e(BASE_URL . '/admin/logout.php'); ?>">Logout</a>
      </div>
    </header>
    <div class="admin-content">
      <?php echo adminFlashHtml(); ?>