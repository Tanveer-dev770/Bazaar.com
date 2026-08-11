<?php
/**
 * Admin - Edit coupon.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
$stmt->execute([$id]);
$coupon = $stmt->fetch();
if (!$coupon) {
    adminFlash('error', 'Coupon not found.');
    header('Location: index.php');
    exit;
}

$errors = [];

if (adminIsPost()) {
    adminRequireCsrf();

    $code = strtoupper(trim(adminPost('code')));
    $discountType = adminPost('discount_type', $coupon['discount_type']);
    $discountValue = (float)adminPost('discount_value', $coupon['discount_value']);
    $minOrder = (float)adminPost('min_order', $coupon['min_order']);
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
        $stmt = $pdo->prepare('SELECT id FROM coupons WHERE code = ? AND id != ?');
        $stmt->execute([$code, $id]);
        if ($stmt->fetch()) {
            $errors[] = 'This coupon code already exists.';
        }
    }

    if (empty($errors)) {
        $pdo->prepare('UPDATE coupons SET code=?, discount_type=?, discount_value=?, min_order=?, max_discount=?, start_date=?, end_date=?, usage_limit=?, status=? WHERE id=?')
            ->execute([$code, $discountType, $discountValue, $minOrder, $maxDiscount, $startDate ?: null, $endDate ?: null, $usageLimit, $status, $id]);
        adminFlash('success', 'Coupon updated.');
        header('Location: index.php');
        exit;
    }
}

$fmt = fn($d) => $d ? date('Y-m-d\TH:i', strtotime($d)) : '';

$adminTitle = 'Edit Coupon';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Edit Coupon</h3><a class="abtn abtn-secondary" href="index.php">Back to list</a></div>
  <div class="card-body">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>

    <form method="post">
      <?php echo adminCsrfField(); ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Code <span class="req">*</span></label>
          <input type="text" name="code" value="<?php echo e($coupon['code']); ?>" required>
        </div>
        <div class="form-field">
          <label>Discount Type</label>
          <select name="discount_type">
            <option value="percentage" <?php echo $coupon['discount_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage (%)</option>
            <option value="fixed" <?php echo $coupon['discount_type'] === 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
          </select>
        </div>
        <div class="form-field">
          <label>Discount Value <span class="req">*</span></label>
          <input type="number" step="0.01" min="0.01" name="discount_value" value="<?php echo e($coupon['discount_value']); ?>" required>
        </div>
        <div class="form-field">
          <label>Minimum Order</label>
          <input type="number" step="0.01" min="0" name="min_order" value="<?php echo e($coupon['min_order']); ?>">
        </div>
        <div class="form-field">
          <label>Maximum Discount</label>
          <input type="number" step="0.01" min="0" name="max_discount" value="<?php echo e($coupon['max_discount'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Start Date</label>
          <input type="datetime-local" name="start_date" value="<?php echo e($fmt($coupon['start_date'])); ?>">
        </div>
        <div class="form-field">
          <label>End Date</label>
          <input type="datetime-local" name="end_date" value="<?php echo e($fmt($coupon['end_date'])); ?>">
        </div>
        <div class="form-field">
          <label>Usage Limit</label>
          <input type="number" min="1" name="usage_limit" value="<?php echo e($coupon['usage_limit'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Used Count</label>
          <input type="text" value="<?php echo (int)$coupon['usage_count']; ?>" disabled>
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" <?php echo (int)$coupon['status'] ? 'checked' : ''; ?>> Active</label>
        </div>
      </div>
      <div class="mt-3" style="display:flex;gap:10px;">
        <button type="submit" class="abtn abtn-primary">Save Changes</button>
        <a class="abtn abtn-secondary" href="index.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>