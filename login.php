<?php
/**
 * Customer login.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . url('account.php'));
    exit;
}

$redirect = get('redirect') ?: ($_SESSION['redirect_after_login'] ?? '');
unset($_SESSION['redirect_after_login']);

$errors = [];
$email = '';

if (isPost()) {
    requireCsrf();
    $email = post('email');
    $password = post('password');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors['password'] = 'Please enter your password.';
    }

    if (empty($errors)) {
        if (tooManyAttempts($email)) {
            $errors['form'] = 'Too many login attempts. Please wait a few minutes and try again.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ((int)$user['status'] !== 1) {
                    $errors['form'] = 'Your account has been deactivated. Please contact support.';
                } else {
                    loginCustomer((int)$user['id']);
                    clearAttempts($email);
                    $target = $redirect !== '' && strpos($redirect, 'http') === false ? $redirect : url('account.php');
                    // Only allow local redirects
                    $target = preg_replace('/[\r\n]/', '', $target);
                    flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                    header('Location: ' . e($target));
                    exit;
                }
            } else {
                recordAttempt($email, clientIp());
                $errors['form'] = 'Email or password is incorrect.';
            }
        }
    }
}

$pageTitle = 'Login';
$metaDescription = 'Log in to your ' . getSetting('site_name', '') . ' account.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container auth-wrap">
    <div class="auth-box">
      <h1>Welcome Back</h1>
      <p class="auth-sub">Log in to continue shopping.</p>

      <?php if (!empty($errors['form'])): ?>
        <div class="flash flash-error" role="alert"><span><?php echo e($errors['form']); ?></span></div>
      <?php endif; ?>

      <form method="post" action="<?php echo e(url('login.php')); ?>" novalidate>
        <?php echo csrfField(); ?>
        <?php if ($redirect !== ''): ?><input type="hidden" name="redirect" value="<?php echo e($redirect); ?>"><?php endif; ?>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required autocomplete="email" autofocus>
          <span class="field-error"><?php echo e($errors['email'] ?? ''); ?></span>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
          <span class="field-error"><?php echo e($errors['password'] ?? ''); ?></span>
        </div>

        <div class="auth-links">
          <a href="<?php echo e(url('forgot-password.php')); ?>">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Log In</button>
      </form>

      <p class="auth-alt">New to <?php echo e(getSetting('site_name', 'us')); ?>? <a href="<?php echo e(url('register.php')); ?>">Create an account</a></p>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>