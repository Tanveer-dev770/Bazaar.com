<?php
/**
 * Admin - Settings: general, store, shipping, payment, SEO.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();

$groups = [
    'general' => ['site_name', 'site_tagline', 'site_phone', 'site_email', 'announcement', 'meta_description'],
    'store' => ['site_url', 'currency_symbol', 'currency_code'],
    'shipping' => ['free_shipping_threshold', 'flat_shipping_cost'],
    'payment' => ['cod_enabled', 'bank_enabled', 'online_enabled', 'bank_details'],
];

$tab = adminGet('tab', 'general');
if (!isset($groups[$tab])) {
    $tab = 'general';
}

// Load current values
$current = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll() as $row) {
    $current[$row['setting_key']] = $row['setting_value'];
}

if (adminIsPost()) {
    adminRequireCsrf();

    foreach ($groups[$tab] as $key) {
        if (in_array($key, ['cod_enabled', 'bank_enabled', 'online_enabled'], true)) {
            $val = isset($_POST[$key]) ? '1' : '0';
        } else {
            $val = trim(adminPost($key, ''));
        }
        $stmt = $pdo->prepare('SELECT id FROM settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        if ($stmt->fetch()) {
            $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?')->execute([$val, $key]);
        } else {
            $pdo->prepare('INSERT INTO settings (setting_key, setting_value, group_name) VALUES (?,?,?)')->execute([$key, $val, $tab]);
        }
    }

    adminFlash('success', 'Settings saved.');
    header('Location: index.php?tab=' . $tab);
    exit;
}

$tabs = [
    'general' => 'General',
    'store' => 'Store',
    'shipping' => 'Shipping',
    'payment' => 'Payment',
];

$adminTitle = 'Settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Store Settings</h3></div>
  <div class="card-body">
    <div class="admin-toolbar" style="border:none;padding:0;margin-bottom:18px;">
      <?php foreach ($tabs as $key => $label): ?>
      <a class="abtn <?php echo $tab === $key ? 'abtn-primary' : 'abtn-secondary'; ?>" href="index.php?tab=<?php echo e($key); ?>"><?php echo e($label); ?></a>
      <?php endforeach; ?>
    </div>

    <form method="post" action="index.php?tab=<?php echo e($tab); ?>">
      <?php echo adminCsrfField(); ?>

      <?php if ($tab === 'general'): ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Site Name</label>
          <input type="text" name="site_name" value="<?php echo e($current['site_name'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Site Tagline</label>
          <input type="text" name="site_tagline" value="<?php echo e($current['site_tagline'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Support Phone</label>
          <input type="text" name="site_phone" value="<?php echo e($current['site_phone'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Support Email</label>
          <input type="email" name="site_email" value="<?php echo e($current['site_email'] ?? ''); ?>">
        </div>
        <div class="form-field full">
          <label>Announcement Bar <span class="help">(shown at top of store)</span></label>
          <input type="text" name="announcement" value="<?php echo e($current['announcement'] ?? ''); ?>">
        </div>
        <div class="form-field full">
          <label>Meta Description <span class="help">(SEO)</span></label>
          <textarea name="meta_description" rows="3"><?php echo e($current['meta_description'] ?? ''); ?></textarea>
        </div>
      </div>

      <?php elseif ($tab === 'store'): ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Site URL <span class="help">(base URL, no trailing slash)</span></label>
          <input type="text" name="site_url" value="<?php echo e($current['site_url'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Currency Symbol</label>
          <input type="text" name="currency_symbol" value="<?php echo e($current['currency_symbol'] ?? ''); ?>">
        </div>
        <div class="form-field">
          <label>Currency Code</label>
          <input type="text" name="currency_code" value="<?php echo e($current['currency_code'] ?? ''); ?>">
        </div>
      </div>

      <?php elseif ($tab === 'shipping'): ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Free Shipping Threshold <span class="help">(0 disables free shipping)</span></label>
          <input type="number" step="0.01" min="0" name="free_shipping_threshold" value="<?php echo e($current['free_shipping_threshold'] ?? '0'); ?>">
        </div>
        <div class="form-field">
          <label>Flat Shipping Cost</label>
          <input type="number" step="0.01" min="0" name="flat_shipping_cost" value="<?php echo e($current['flat_shipping_cost'] ?? '0'); ?>">
        </div>
      </div>

      <?php elseif ($tab === 'payment'): ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Payment Methods</label>
          <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;padding-top:8px;">
            <label class="checkbox-field"><input type="checkbox" name="cod_enabled" value="1" <?php echo ($current['cod_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>> Cash on Delivery</label>
            <label class="checkbox-field"><input type="checkbox" name="bank_enabled" value="1" <?php echo ($current['bank_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>> Bank Transfer</label>
            <label class="checkbox-field"><input type="checkbox" name="online_enabled" value="1" <?php echo ($current['online_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>> Online Payment</label>
          </div>
        </div>
        <div class="form-field full">
          <label>Bank Details <span class="help">(shown to customers who pick bank transfer)</span></label>
          <textarea name="bank_details" rows="5"><?php echo e($current['bank_details'] ?? ''); ?></textarea>
        </div>
      </div>
      <?php endif; ?>

      <div class="mt-3"><button type="submit" class="abtn abtn-primary">Save Settings</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>