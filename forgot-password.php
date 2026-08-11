<?php
/**
 * Forgot password - issues a reset token (demo: shows reset link).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$done = false;
$result = '';

if (isPost()) {
    requireCsrf();
    $action = post('action', 'send');

    if ($action === 'send') {
        $email = trim(strtolower(post('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result = ['error', 'Please enter a valid email address.'];
        } else {
            $stmt = getDB()->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 1800);
                getDB()->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?')
                    ->execute([$token, $expires, $user['id']]);
                // Demo environment: show the reset link (no mail server configured)
                $resetUrl = url('forgot-password.php?token=' . $token);
                flash('success', 'A password reset link has been generated for ' . $email . '. (Demo mode: use the reset link below)');
                $_SESSION['demo_reset_link'] = $resetUrl;
            } else {
                $result = ['error', 'No account found with that email address.'];
            }
            $done = true;
        }
    } elseif ($action === 'reset') {
        $token = post('token');
        $password = post('password');
        $password2 = post('password2');

        if (strlen($password) < 8) {
            $result = ['error', 'Password must be at least 8 characters.'];
        } elseif ($password !== $password2) {
            $result = ['error', 'Passwords do not match.'];
        } else {
            $stmt = getDB()->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()');
            $stmt->execute([$token]);
            $user = $stmt->fetch();
            if (!$user) {
                $result = ['error', 'This reset link is invalid or has expired.'];
            } else {
                getDB()->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                flash('success', 'Your password has been reset. You can now log in.');
                header('Location: ' . url('login.php'));
                exit;
            }
        }
    }
}

$token = get('token');

$pageTitle = 'Forgot Password';
$metaDescription = 'Reset your password at ' . getSetting('site_name', '');
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="main-content">
  <div class="container auth-wrap">
    <div class="auth-box">
      <h1><?php echo $token ? 'Reset Password' : 'Forgot Password'; ?></h1>
      <p class="auth-sub">
        <?php echo $token ? 'Choose a new password for your account.' : 'Enter your account email and we will send you a reset link.'; ?>
      </p>

      <?php if (is_array($result)): ?>
        <div class="flash flash-<?php echo $result[0]; ?>" role="alert"><span><?php echo e($result[1]); ?></span></div>
      <?php endif; ?>

      <?php if (!empty($_SESSION['demo_reset_link'])): ?>
        <div class="flash flash-info" role="alert" style="word-break:break-all;">
          <span>Demo reset link: <a href="<?php echo e($_SESSION['demo_reset_link']); ?>"><?php echo e($_SESSION['demo_reset_link']); ?></a></span>
        </div>
        <?php unset($_SESSION['demo_reset_link']); ?>
      <?php endif; ?>

      <?php if ($token): ?>
      <form method="post" action="<?php echo e(url('forgot-password.php')); ?>" novalidate>
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="token" value="<?php echo e($token); ?>">

        <div class="form-group">
          <label for="password">New Password</label>
          <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8">
          <span class="form-hint">At least 8 characters.</span>
        </div>

        <div class="form-group">
          <label for="password2">Confirm New Password</label>
          <input type="password" id="password2" name="password2" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Reset Password</button>
      </form>
      <?php else: ?>
      <form method="post" action="<?php echo e(url('forgot-password.php')); ?>" novalidate>
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="send">

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" required autocomplete="email">
          <?php if (is_array($result) && $result[0] === 'error'): ?>
            <span class="field-error"><?php echo e($result[1]); ?></span>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Send Reset Link</button>
      </form>
      <?php endif; ?>

      <p class="auth-alt"><a href="<?php echo e(url('login.php')); ?>">Back to login</a></p>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>