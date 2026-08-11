<?php
/**
 * 403 Forbidden page.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

http_response_code(403);

$pageTitle = 'Access Denied';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container">
    <div class="error-page">
      <div class="error-code">403</div>
      <h1>Access Denied</h1>
      <p>You do not have permission to view this page.</p>
      <?php if (isLoggedIn()): ?>
      <a class="btn btn-primary btn-lg" href="<?php echo e(url('account.php')); ?>">Go to My Account</a>
      <?php else: ?>
      <a class="btn btn-primary btn-lg" href="<?php echo e(url('login.php')); ?>">Log In</a>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>