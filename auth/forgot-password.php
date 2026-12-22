<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();

$message = '';
$error = '';
$demoResetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active') {
            $rawToken = bin2hex(random_bytes(24));
            $tokenHash = hash('sha256', $rawToken);
            $expires = date('Y-m-d H:i:s', time() + 3600);

            $upd = $pdo->prepare('UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE id = ?');
            $upd->execute([$tokenHash, $expires, $user['id']]);
            log_activity($pdo, (int)$user['id'], null, 'Password Reset Requested', 'Reset token generated for ' . $email);

            $demoResetLink = url('auth/reset-password.php?token=' . urlencode($rawToken));
        }
        $message = 'If an active account matches that email, a password reset link has been generated (valid for 1 hour).';
    }
}

$pageTitle = 'Forgot Password – TRUECARE';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
  <div class="auth-card">
    <span class="section-eyebrow">Account Recovery</span>
    <h2>Forgot Password</h2>
    <p class="small text-muted">Enter your registered email address to generate a secure password reset link.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><span><?= e($error) ?></span></div>
    <?php endif; ?>
    <?php if ($message): ?>
      <div class="alert alert-success"><span><?= e($message) ?></span></div>
    <?php endif; ?>
    <?php if ($demoResetLink): ?>
      <div class="alert alert-info" style="word-break:break-all;">
        <div>
          <strong>Local WampServer Dev Link (SMTP not configured):</strong><br>
          <a href="<?= e($demoResetLink) ?>" class="text-primary fw-600"><?= e($demoResetLink) ?></a>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" data-loading>
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label" for="fpEmail">Email Address</label>
        <input type="email" id="fpEmail" name="email" class="form-control" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Send Reset Link</button>
    </form>

    <p class="small text-center text-muted" style="margin-top:1.25rem;margin-bottom:0;">
      Remembered your password? <a href="<?= e(url('auth/login.php')) ?>" class="text-primary fw-600">Back to Login</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
