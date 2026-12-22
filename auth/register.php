<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();

if ($u = current_user($pdo)) {
    redirect_to_dashboard($u['role']);
}

$errors = [];
$form = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => '', 'city' => '', 'postal_code' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['email'] = strtolower(trim($_POST['email'] ?? ''));
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $form['city'] = trim($_POST['city'] ?? '');
    $form['postal_code'] = trim($_POST['postal_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (mb_strlen($form['full_name']) < 2) $errors[] = 'Full name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($form['phone']) < 7) $errors[] = 'Please enter a valid phone number.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$form['email']]);
        if ($chk->fetchColumn()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insUser = $pdo->prepare(
                'INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, "customer", "active")'
            );
            $insUser->execute([$form['full_name'], $form['email'], $form['phone'], $hash]);
            $userId = (int)$pdo->lastInsertId();

            $insProf = $pdo->prepare(
                'INSERT INTO customer_profiles (user_id, address, city, postal_code) VALUES (?, ?, ?, ?)'
            );
            $insProf->execute([$userId, $form['address'], $form['city'], $form['postal_code']]);

            add_notification($pdo, $userId, 'Welcome to TrueCare!', 'Your customer account is ready. Browse cleaning categories and book your first appointment.', 'system', 'customer/services/index.php');
            log_activity($pdo, $userId, 'customer', 'Customer Registered', $form['full_name'] . ' created a customer account.');
            $pdo->commit();

            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            login_user($stmt->fetch());
            set_flash('success', 'Welcome to TrueCare, ' . $form['full_name'] . '! Your account has been created.');
            redirect('customer/dashboard.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

$pageTitle = 'Customer Registration – TRUECARE';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
  <div class="auth-card" style="max-width:560px;">
    <span class="section-eyebrow">Customer Account</span>
    <h2>Create Your TrueCare Account</h2>
    <p class="small text-muted">Register to schedule cleanings, track booking status, and access invoices.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <ul style="margin:0;padding-left:1.2rem;">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" data-loading>
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="rName">Full Name *</label>
          <input type="text" id="rName" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="rPhone">Phone Number *</label>
          <input type="tel" id="rPhone" name="phone" class="form-control" value="<?= e($form['phone']) ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="rEmail">Email Address *</label>
        <input type="email" id="rEmail" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="rAddress">Service Address</label>
        <input type="text" id="rAddress" name="address" class="form-control" value="<?= e($form['address']) ?>" placeholder="Street, Apt / House No.">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="rCity">City</label>
          <input type="text" id="rCity" name="city" class="form-control" value="<?= e($form['city']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="rZip">Postal Code</label>
          <input type="text" id="rZip" name="postal_code" class="form-control" value="<?= e($form['postal_code']) ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="rPass">Password *</label>
          <input type="password" id="rPass" name="password" class="form-control" minlength="6" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="rPass2">Confirm Password *</label>
          <input type="password" id="rPass2" name="confirm_password" class="form-control" minlength="6" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Register Customer Account</button>
    </form>

    <p class="small text-center text-muted" style="margin-top:1.25rem;margin-bottom:0;">
      Already registered? <a href="<?= e(url('auth/login.php')) ?>" class="text-primary fw-600">Sign in here</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
