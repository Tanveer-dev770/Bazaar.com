<?php
/**
 * Admin login.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$error = '';

if (isPost()) {
    if (!adminVerifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $stmt = getDB()->prepare('SELECT * FROM admins WHERE (username = ? OR email = ?) LIMIT 1');
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            if ((int)$admin['status'] !== 1) {
                $error = 'This admin account has been disabled.';
            } else {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                getDB()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
                header('Location: ' . BASE_URL . '/admin/index.php');
                exit;
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

// Generate fresh CSRF
$_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
$token = $_SESSION['admin_csrf'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login - <?php echo e(getSetting('site_name', 'Bazaar')); ?></title>
<link rel="stylesheet" href="<?php echo e(BASE_URL . '/assets/css/admin.css'); ?>">
</head>
<body class="admin-login-body">
  <div class="admin-login-box">
    <div class="login-logo">
      <div class="mark">B</div>
      <div style="font-size:26px;font-weight:800;color:#1c2430;"><?php echo e(getSetting('site_name', 'Bazaar')); ?></div>
    </div>
    <h1>Admin Panel</h1>
    <p class="sub">Sign in to manage your store</p>

    <?php if ($error): ?><div class="admin-alert error"><?php echo e($error); ?></div><?php endif; ?>

    <form method="post" action="<?php echo e(BASE_URL . '/admin/login.php'); ?>" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
      <div class="form-field">
        <label for="username">Username or Email</label>
        <input type="text" id="username" name="username" required autofocus autocomplete="username">
      </div>
      <div class="form-field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="abtn abtn-primary">Sign In</button>
    </form>

    <p class="login-info">
      Demo credentials: <strong>admin</strong> / <strong>admin123</strong><br>
      See README.md for details.
    </p>
  </div>
</body>
</html>