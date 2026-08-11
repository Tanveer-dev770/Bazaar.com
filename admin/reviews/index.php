<?php
/**
 * Admin - Reviews management: list, approve/unapprove, delete.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();

if (adminIsPost()) {
    adminRequireCsrf();
    $action = adminPost('action');
    $id = (int)adminPost('id', 0);

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE reviews SET status = 1 - status WHERE id = ?')->execute([$id]);
        adminFlash('success', 'Review updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        adminFlash('success', 'Review deleted.');
    }
    header('Location: index.php');
    exit;
}

$page = max(1, (int)adminGet('page', 1));
$perPage = 20;

$stmt = $pdo->query('SELECT COUNT(*) FROM reviews');
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$reviews = $pdo->query(
    "SELECT r.*, p.name AS product_name, u.full_name AS user_name, u.email AS user_email
     FROM reviews r
     LEFT JOIN products p ON p.id = r.product_id
     LEFT JOIN users u ON u.id = r.user_id
     ORDER BY r.created_at DESC
     LIMIT $perPage OFFSET $offset"
)->fetchAll();

$adminTitle = 'Reviews';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Product Reviews <span class="sub"><?php echo $total; ?> total</span></h3></div>
  <div class="card-body">
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Product</th><th>Author</th><th>Rating</th><th>Review</th><th>Date</th><th>Status</th><th class="text-right">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($reviews as $r): ?>
          <tr>
            <td>
              <?php if ($r['product_id']): ?>
              <a href="<?php echo e(BASE_URL . '/product.php?id=' . (int)$r['product_id']); ?>" target="_blank" rel="noopener" class="prod-name"><?php echo e($r['product_name']); ?></a>
              <?php else: ?>
              <span class="muted">(deleted)</span>
              <?php endif; ?>
            </td>
            <td>
              <?php echo e($r['user_name'] ?: 'Guest'); ?>
              <?php if ($r['user_email']): ?><br><small class="muted"><?php echo e($r['user_email']); ?></small><?php endif; ?>
            </td>
            <td><span class="pill active"><?php echo (int)$r['rating']; ?> / 5</span></td>
            <td>
              <?php if ($r['title']): ?><strong><?php echo e($r['title']); ?></strong><br><?php endif; ?>
              <?php echo e(mb_substr($r['review'] ?? '', 0, 120)); ?><?php echo mb_strlen($r['review'] ?? '') > 120 ? '&hellip;' : ''; ?>
            </td>
            <td><?php echo date('M d, Y', strtotime($r['created_at'])); ?></td>
            <td><span class="pill <?php echo (int)$r['status'] ? 'active' : 'inactive'; ?>"><?php echo (int)$r['status'] ? 'Approved' : 'Pending'; ?></span></td>
            <td>
              <div style="display:flex;gap:6px;justify-content:flex-end;">
                <form method="post" action="index.php">
                  <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                  <button type="submit" class="act-btn <?php echo (int)$r['status'] ? 'danger' : 'green'; ?>" title="<?php echo (int)$r['status'] ? 'Unapprove' : 'Approve'; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                  </button>
                </form>
                <form method="post" action="index.php" data-confirm="Delete this review?">
                  <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                  <button type="submit" class="act-btn danger" title="Delete">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($reviews)): ?>
          <tr><td colspan="7" class="text-center muted">No reviews yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo adminPagination($page, $pages); ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>