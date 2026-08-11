<?php
/**
 * Customer profile management.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$user = currentUser();
$pdo = getDB();
$errors = [];

if (isPost()) {
    requireCsrf();
    $action = post('action', 'profile');

    if ($action === 'profile') {
        $fullName = mb_substr(trim(post('full_name')), 0, 120);
        $phone = trim(post('phone'));

        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Please enter your full name.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }

        if (empty($errors)) {
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
                ->execute([$fullName, $phone !== '' ? $phone : null, $user['id']]);
            flash('success', 'Profile updated successfully.');
            header('Location: ' . url('profile.php'));
            exit;
        }
    } elseif ($action === 'password') {
        $current = post('current_password');
        $new = post('new_password');
        $confirm = post('confirm_password');

        if (!password_verify($current, $user['password'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        if ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash('success', 'Password updated successfully.');
            header('Location: ' . url('profile.php'));
            exit;
        }
    } elseif ($action === 'address') {
        $label = mb_substr(trim(post('address_label')), 0, 50) ?: 'Home';
        $addressLine = trim(post('address_line'));
        $city = trim(post('city'));
        $state = trim(post('state'));
        $postal = trim(post('postal_code'));
        $country = trim(post('country')) ?: 'Bangladesh';
        $addressId = (int)post('address_id', 0);

        if (mb_strlen($addressLine) < 5) {
            $errors[] = 'Please enter a valid address.';
        }
        if (mb_strlen($city) < 2) {
            $errors[] = 'Please enter your city.';
        }

        if (empty($errors)) {
            if ($addressId > 0) {
                $pdo->prepare('UPDATE addresses SET label = ?, address_line = ?, city = ?, state = ?, postal_code = ?, country = ? WHERE id = ? AND user_id = ?')
                    ->execute([$label, $addressLine, $city, $state, $postal, $country, $addressId, $user['id']]);
            } else {
                $pdo->prepare('INSERT INTO addresses (user_id, label, recipient_name, phone, address_line, city, state, postal_code, country, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)')
                    ->execute([$user['id'], $label, $user['full_name'], $user['phone'], $addressLine, $city, $state, $postal, $country]);
            }
            flash('success', 'Address saved successfully.');
            header('Location: ' . url('profile.php'));
            exit;
        }
    } elseif ($action === 'delete_address') {
        $addressId = (int)post('address_id', 0);
        $pdo->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?')->execute([$addressId, $user['id']]);
        flash('success', 'Address removed.');
        header('Location: ' . url('profile.php'));
        exit;
    }
}

// Load addresses
$stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC');
$stmt->execute([$user['id']]);
$addresses = $stmt->fetchAll();

$pageTitle = 'My Profile';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container account-layout">
    <aside class="account-nav">
      <div class="acct-user">
        <div class="acct-avatar"><?php echo e(mb_substr($user['full_name'], 0, 1)); ?></div>
        <div>
          <div class="name"><?php echo e($user['full_name']); ?></div>
          <div class="email"><?php echo e($user['email']); ?></div>
        </div>
      </div>
      <button type="button" class="acct-menu-toggle" data-acct-toggle>Account Menu <span data-icon="chevronDown" aria-hidden="true"></span></button>
      <ul data-acct-menu>
        <li><a href="<?php echo e(url('account.php')); ?>"><span data-icon="home"></span> Dashboard</a></li>
        <li><a class="active" href="<?php echo e(url('profile.php')); ?>"><span data-icon="user"></span> My Profile</a></li>
        <li><a href="<?php echo e(url('orders.php')); ?>"><span data-icon="doc"></span> My Orders</a></li>
        <li><a href="<?php echo e(url('wishlist.php')); ?>"><span data-icon="heart"></span> My Wishlist</a></li>
        <li class="logout-row"><a href="<?php echo e(url('logout.php')); ?>"><span data-icon="logout"></span> Logout</a></li>
      </ul>
    </aside>

    <div class="account-content">
      <h1>My Profile</h1>

      <?php foreach ($errors as $err): ?>
        <div class="flash flash-error" role="alert"><span><?php echo e($err); ?></span></div>
      <?php endforeach; ?>

      <!-- Personal info -->
      <section class="checkout-panel card-flat mb-3">
        <h2 style="font-size:16px;">Personal Information</h2>
        <form method="post" action="<?php echo e(url('profile.php')); ?>">
          <?php echo csrfField(); ?>
          <input type="hidden" name="action" value="profile">
          <div class="form-grid">
            <div class="form-group">
              <label for="full_name">Full Name</label>
              <input type="text" id="full_name" name="full_name" value="<?php echo e($user['full_name']); ?>" required>
            </div>
            <div class="form-group">
              <label for="phone">Phone</label>
              <input type="tel" id="phone" name="phone" value="<?php echo e($user['phone']); ?>">
            </div>
            <div class="form-group">
              <label for="email">Email</label>
              <input type="email" id="email" value="<?php echo e($user['email']); ?>" disabled readonly>
              <span class="form-hint">Email cannot be changed.</span>
            </div>
          </div>
          <button type="submit" class="btn btn-primary mt-2">Save Changes</button>
        </form>
      </section>

      <!-- Password -->
      <section class="checkout-panel card-flat mb-3">
        <h2 style="font-size:16px;">Change Password</h2>
        <form method="post" action="<?php echo e(url('profile.php')); ?>">
          <?php echo csrfField(); ?>
          <input type="hidden" name="action" value="password">
          <div class="form-grid">
            <div class="form-group">
              <label for="current_password">Current Password</label>
              <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-group">
              <label for="new_password">New Password</label>
              <input type="password" id="new_password" name="new_password" required autocomplete="new-password" minlength="8">
              <span class="form-hint">At least 8 characters.</span>
            </div>
            <div class="form-group">
              <label for="confirm_password">Confirm New Password</label>
              <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
            </div>
          </div>
          <button type="submit" class="btn btn-dark mt-2">Update Password</button>
        </form>
      </section>

      <!-- Addresses -->
      <section class="checkout-panel card-flat mb-3">
        <h2 style="font-size:16px;">Saved Addresses</h2>

        <div class="form-grid" style="margin-bottom:16px;">
          <?php foreach ($addresses as $a): ?>
          <div style="border:1px solid #eee;border-radius:8px;padding:12px;">
            <div style="display:flex;justify-content:space-between;">
              <strong><?php echo e($a['label']); ?></strong>
              <form method="post" action="<?php echo e(url('profile.php')); ?>" data-confirm="Remove this address?">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="delete_address">
                <input type="hidden" name="address_id" value="<?php echo (int)$a['id']; ?>">
                <button type="submit" class="btn btn-sm btn-light" style="color:#d32f2f;">Remove</button>
              </form>
            </div>
            <p class="mb-1 muted" style="font-size:13px;"><?php echo e($a['address_line']); ?></p>
            <p class="muted" style="font-size:13px;"><?php echo e($a['city']); ?>, <?php echo e($a['state']); ?> <?php echo e($a['postal_code']); ?>, <?php echo e($a['country']); ?></p>
          </div>
          <?php endforeach; ?>
        </div>

        <h3 style="font-size:14px;">Add New Address</h3>
        <form method="post" action="<?php echo e(url('profile.php')); ?>">
          <?php echo csrfField(); ?>
          <input type="hidden" name="action" value="address">
          <div class="form-grid">
            <div class="form-group">
              <label for="address_label">Label</label>
              <input type="text" id="address_label" name="address_label" value="Home" maxlength="50">
            </div>
            <div class="form-group full">
              <label for="address_line">Address</label>
              <input type="text" id="address_line" name="address_line" required>
            </div>
            <div class="form-group">
              <label for="city">City</label>
              <input type="text" id="city" name="city" required>
            </div>
            <div class="form-group">
              <label for="state">State / Division</label>
              <input type="text" id="state" name="state">
            </div>
            <div class="form-group">
              <label for="postal_code">Postal Code</label>
              <input type="text" id="postal_code" name="postal_code">
            </div>
            <div class="form-group">
              <label for="country">Country</label>
              <input type="text" id="country" name="country" value="Bangladesh">
            </div>
          </div>
          <button type="submit" class="btn btn-primary mt-2">Save Address</button>
        </form>
      </section>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>