<?php
/**
 * Customer registration.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . url('account.php'));
    exit;
}

$errors = [];
$form = ['full_name' => '', 'email' => '', 'phone' => ''];

if (isPost()) {
    requireCsrf();
    $form['full_name'] = post('full_name');
    $form['email'] = post('email');
    $form['phone'] = post('phone');
    $password = post('password');
    $password2 = post('password2');
    $agree = isset($_POST['agree']);

    if (mb_strlen($form['full_name']) < 3) {
        $errors['full_name'] = 'Please enter your full name (at least 3 characters).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $form['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($password !== $password2) {
        $errors['password2'] = 'Passwords do not match.';
    }
    if (!$agree) {
        $errors['agree'] = 'You must agree to the Terms & Conditions.';
    }

    if (empty($errors)) {
        // Check email uniqueness
        $stmt = getDB()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([strtolower($form['email'])]);
        if ($stmt->fetch()) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo = getDB();
            $pdo->prepare('INSERT INTO users (full_name, email, phone, password, status, email_verified) VALUES (?, ?, ?, ?, 1, 1)')
                ->execute([
                    $form['full_name'],
                    strtolower($form['email']),
                    $form['phone'] !== '' ? $form['phone'] : null,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
            $userId = (int)$pdo->lastInsertId();

            // Merge guest cart into user cart
            if (!empty($_SESSION['cart'])) {
                $mergeStmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)');
                foreach ($_SESSION['cart'] as $item) {
                    $mergeStmt->execute([$userId, (int)$item['product_id'], (int)$item['qty']]);
                }
                unset($_SESSION['cart']);
            }

            // Merge guest wishlist
            if (!empty($_SESSION['wishlist'])) {
                $wl = $pdo->prepare('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)');
                foreach ($_SESSION['wishlist'] as $pid) {
                    $wl->execute([$userId, (int)$pid]);
                }
                unset($_SESSION['wishlist']);
            }

            loginCustomer($userId);
            flash('success', 'Account created successfully. Welcome!');
            header('Location: ' . url('account.php'));
            exit;
        } catch (Throwable $e) {
            error_log('Register error: ' . $e->getMessage());
            $errors['form'] = 'Could not create your account. Please try again later.';
        }
    }
}

$pageTitle = 'Create Account';
$metaDescription = 'Create a new customer account at ' . getSetting('site_name', '');
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container auth-wrap">
    <div class="auth-box">
      <h1>Create Account</h1>
      <p class="auth-sub">Join <?php echo e(getSetting('site_name', 'us')); ?> to track orders, save wishlists and shop faster.</p>

      <?php if (!empty($errors['form'])): ?>
        <div class="flash flash-error" role="alert"><span><?php echo e($errors['form']); ?></span></div>
      <?php endif; ?>

      <form method="post" action="<?php echo e(url('register.php')); ?>" novalidate>
        <?php echo csrfField(); ?>

        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" value="<?php echo e($form['full_name']); ?>" required autocomplete="name">
          <span class="field-error"><?php echo e($errors['full_name'] ?? ''); ?></span>
        </div>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" value="<?php echo e($form['email']); ?>" required autocomplete="email">
          <span class="field-error"><?php echo e($errors['email'] ?? ''); ?></span>
        </div>

        <div class="form-group">
          <label for="phone">Phone Number <span class="form-hint">(optional)</span></label>
          <input type="tel" id="phone" name="phone" value="<?php echo e($form['phone']); ?>" autocomplete="tel">
          <span class="field-error"><?php echo e($errors['phone'] ?? ''); ?></span>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8">
          <span class="form-hint">At least 8 characters.</span>
          <span class="field-error"><?php echo e($errors['password'] ?? ''); ?></span>
        </div>

        <div class="form-group">
          <label for="password2">Confirm Password</label>
          <input type="password" id="password2" name="password2" required autocomplete="new-password">
          <span class="field-error"><?php echo e($errors['password2'] ?? ''); ?></span>
        </div>

        <div class="form-group" style="flex-direction:row;align-items:center;gap:8px;">
          <input type="checkbox" id="agree" name="agree" value="1" style="width:17px;height:17px;accent-color:#ff6b00;">
          <label for="agree" style="font-weight:400;font-size:13px;cursor:pointer;">I agree to the <a href="#">Terms &amp; Conditions</a> and <a href="#">Privacy Policy</a></label>
        </div>
        <span class="field-error"><?php echo e($errors['agree'] ?? ''); ?></span>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
      </form>

      <p class="auth-alt">Already have an account? <a href="<?php echo e(url('login.php')); ?>">Log in</a></p>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>