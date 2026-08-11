<?php
/**
 * 404 Not Found page (also served directly).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

$pageTitle = 'Page Not Found';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container">
    <div class="error-page">
      <div class="error-code">404</div>
      <h1>Page Not Found</h1>
      <p>The page you are looking for might have been moved, renamed, or never existed.</p>
      <a class="btn btn-primary btn-lg" href="<?php echo e(url('index.php')); ?>">Back to Homepage</a>
      <div style="margin-top:16px;"><a href="<?php echo e(url('categories.php')); ?>">Browse Categories</a> &middot; <a href="<?php echo e(url('search.php')); ?>">Search Products</a></div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>