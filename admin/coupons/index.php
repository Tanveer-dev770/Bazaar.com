<?php
/**
 * Admin - Coupons list + inline create.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$errors = [];

if (adminIsPost()) {
    adminRequireCsrf();
    $action = adminPost('action', 'create');

    if ($action === 'create') {
        $code = strtoupper(trim(adminPost('code')));
        $discountType = adminPost('discount_type', 'percentage');
        $discountValue = (float)adminPost('discount_value', 0);
        $minOrder = (float)adminPost('min_order', 0);
        $maxDiscount = adminPost('max_discount') !== '' ? (float)adminPost('max_discount') : null;
        $startDate = adminPost('start_date');
        $endDate = adminPost('end_date');
        $usageLimit = adminPost('usage_limit') !== '' ? (int)adminPost('usage_limit') : null;
        $status = isset($_POST['status']) ? 1 : 0;

        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
            $errors[] = 'Code must be 3-40 characters (letters, numbers, dash, underscore).';
        }
        if (!in_array($discountType, ['percentage', 'fixed'], true)) {
            $discountType = 'percentage';
        }
        if ($discountValue <= 0) {
            $errors[] = 'Discount value must be greater than 0.';
        }
        if ($discountType === 'percentage' && $discountValue > 100) {
            $errors[] = 'Percentage discount cannot exceed 100.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM coupons WHERE code = ?');
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                $errors[] = 'This coupon code already exists.';
            }
        }

        if (empty($errors)) {
            $pdo->prepare('INSERT INTO coupons (code, discount_type, discount_value, min_order, max_discount, start_date, end_date, usage_limit, status) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$code, $discountType, $discountValue, $minOrder, $maxDiscount, $startDate ?: null, $endDate ?: null, $usageLimit, $status]);
            adminFlash('success', 'Coupon "' . $code . '" created.');
            header('Location: index.php');
            exit;
        }
    }
}

$coupons = $pdo->query('SELECT * FROM coupons ORDER BY status DESC, id DESC')->fetchAll();

$adminTitle = 'Coupons';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>All Coupons <span class="sub"><?php echo count($coupons); ?></span></h3></div>
  <div class="card-body flush">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Max Discount</th><th>Used</th><th>Expires</th><th>Status</th><th class="text-right">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($coupons as $c): ?>
          <?php
            $expired = $c['end_date'] && strtotime($c['end_date']) < time();
            $statusCls = (int)$c['status'] ? 'active' : 'inactive';
            if ((int)$c['status'] && $expired) {
                $statusCls = 'inactive';
            }
          ?>
          <tr>
            <td><strong><?php echo e($c['code']); ?></strong></td>
            <td><?php echo $c['discount_type'] === 'percentage' ? 'Percentage' : 'Fixed'; ?></td>
            <td>
              <?php if ($c['discount_type'] === 'percentage'): ?>
                <?php echo rtrim(rtrim(number_format((float)$c['discount_value'], 2), '0'), '.'); ?>%
              <?php else: ?>
                <?php echo adminMoney($c['discount_value']); ?>
              <?php endif; ?>
            </td>
            <td><?php echo adminMoney($c['min_order']); ?></td>
            <td><?php echo $c['max_discount'] ? adminMoney($c['max_discount']) : '&mdash;'; ?></td>
            <td><?php echo (int)$c['usage_count'] . ($c['usage_limit'] ? '/' . (int)$c['usage_limit'] : ''); ?></td>
            <td><?php echo $c['end_date'] ? date('M d, Y', strtotime($c['end_date'])) : 'No expiry'; ?></td>
            <td><span class="pill <?php echo $statusCls; ?>"><?php echo (int)$c['status'] ? ($expired ? 'Expired' : 'Active') : 'Inactive'; ?></span></td>
            <td>
              <div style="display:flex;gap:6px;justify-content:flex-end;">
                <a class="act-btn" href="edit.php?id=<?php echo (int)$c['id']; ?>" title="Edit">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="delete.php" data-confirm="Delete this coupon?">
                  <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                  <button type="submit" class="act-btn danger" title="Delete">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($coupons)): ?>
          <tr><td colspan="9" class="text-center muted">No coupons yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card" style="margin-top:18px;">
  <div class="card-header"><h3>Add Coupon</h3></div>
  <div class="card-body">
    <form method="post">
      <?php echo adminCsrfField(); ?>
      <input type="hidden" name="action" value="create">
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Code <span class="req">*</span></label>
          <input type="text" name="code" value="<?php echo e(strtoupper(adminPost('code', ''))); ?>" placeholder="e.g. SAVE10" required>
        </div>
        <div class="form-field">
          <label>Discount Type</label>
          <select name="discount_type">
            <option value="percentage">Percentage (%)</option>
            <option value="fixed">Fixed Amount</option>
          </select>
        </div>
        <div class="form-field">
          <label>Discount Value <span class="req">*</span></label>
          <input type="number" step="0.01" min="0.01" name="discount_value" value="<?php echo e(adminPost('discount_value', '')); ?>" required>
        </div>
        <div class="form-field">
          <label>Minimum Order</label>
          <input type="number" step="0.01" min="0" name="min_order" value="0">
        </div>
        <div class="form-field">
          <label>Maximum Discount <span class="help">(for % only)</span></label>
          <input type="number" step="0.01" min="0" name="max_discount">
        </div>
        <div class="form-field">
          <label>Start Date</label>
          <input type="datetime-local" name="start_date">
        </div>
        <div class="form-field">
          <label>End Date</label>
          <input type="datetime-local" name="end_date">
        </div>
        <div class="form-field">
          <label>Usage Limit <span class="help">(total uses)</span></label>
          <input type="number" min="1" name="usage_limit">
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" checked> Active</label>
        </div>
      </div>
      <div class="mt-3"><button type="submit" class="abtn abtn-primary">Create Coupon</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>