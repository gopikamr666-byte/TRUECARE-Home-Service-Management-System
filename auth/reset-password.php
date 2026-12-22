<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$validUser = null;

if ($token !== '') {
    $tokenHash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role FROM users WHERE reset_token = ? AND reset_token_expires_at > NOW() AND status = "active" LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $validUser = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$validUser) {
        $error = 'This password reset link is invalid or has expired.';
    } elseif (strlen($pass) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires_at = NULL WHERE id = ?');
        $upd->execute([$hash, $validUser['id']]);
        log_activity($pdo, (int)$validUser['id'], $validUser['role'], 'Password Reset', 'Password updated via reset link.');
        set_flash('success', 'Your password has been reset successfully. You may now sign in.');
        redirect('auth/login.php');
    }
}

$pageTitle = 'Reset Password – TRUECARE';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
  <div class="auth-card">
    <span class="section-eyebrow">Account Recovery</span>
    <h2>Reset Password</h2>

    <?php if (!$validUser): ?>
      <div class="alert alert-error"><span>This reset link is invalid or has expired. Please request a new password reset.</span></div>
      <a href="<?= e(url('auth/forgot-password.php')) ?>" class="btn btn-primary" style="width:100%;">Request New Link</a>
    <?php else: ?>
      <p class="small text-muted">Setting a new password for <strong><?= e($validUser['email']) ?></strong>.</p>
      <?php if ($error): ?>
        <div class="alert alert-error"><span><?= e($error) ?></span></div>
      <?php endif; ?>
      <form method="post" data-loading>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-group">
          <label class="form-label" for="rpPass">New Password</label>
          <input type="password" id="rpPass" name="password" class="form-control" minlength="6" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label" for="rpPass2">Confirm New Password</label>
          <input type="password" id="rpPass2" name="confirm_password" class="form-control" minlength="6" required>
        </div>
        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Update Password</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
