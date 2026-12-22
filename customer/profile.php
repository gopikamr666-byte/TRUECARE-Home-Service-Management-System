<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$profStmt = $pdo->prepare('SELECT * FROM customer_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$cid]);
$profile = $profStmt->fetch() ?: ['address' => '', 'city' => '', 'state' => '', 'postal_code' => '', 'landmark' => ''];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $postal = trim($_POST['postal_code'] ?? '');
        $landmark = trim($_POST['landmark'] ?? '');

        if (mb_strlen($fullName) < 2) $errors[] = 'Full name is required.';
        if (mb_strlen($phone) < 7) $errors[] = 'Valid phone number is required.';

        $newImage = $portalUser['profile_image'];
        if (!empty($_FILES['profile_image']['name'])) {
            $up = upload_image($_FILES['profile_image'], 'profiles', 'cust_' . $cid);
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } elseif ($up['path']) {
                $newImage = $up['path'];
            }
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            $uStmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, profile_image = ? WHERE id = ?');
            $uStmt->execute([$fullName, $phone, $newImage, $cid]);

            $pStmt = $pdo->prepare(
                'INSERT INTO customer_profiles (user_id, address, city, state, postal_code, landmark)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE address = VALUES(address), city = VALUES(city), state = VALUES(state), postal_code = VALUES(postal_code), landmark = VALUES(landmark)'
            );
            $pStmt->execute([$cid, $address, $city, $state, $postal, $landmark]);
            $pdo->commit();

            $_SESSION['user_name'] = $fullName;
            set_flash('success', 'Your profile has been updated.');
            redirect('customer/profile.php');
        }
    } elseif ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $pwStmt->execute([$cid]);
        $hash = (string)$pwStmt->fetchColumn();

        if (!password_verify($currentPass, $hash)) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'New passwords do not match.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $cid]);
            log_activity($pdo, $cid, 'customer', 'Password Changed', 'Customer updated account password.');
            set_flash('success', 'Password changed successfully.');
            redirect('customer/profile.php');
        }
    }
}

$portalTitle = 'My Profile – TRUECARE';
$portalHeading = 'My Profile & Account Security';
$portalSection = 'profile';
require_once __DIR__ . '/../includes/portal_header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <ul style="margin:0;padding-left:1.2rem;">
      <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="grid-2" style="align-items:start;">
  <div class="card card-body">
    <h3>Personal &amp; Address Details</h3>
    <form method="post" enctype="multipart/form-data" data-loading>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">

      <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem;">
        <img src="<?= e(url($portalUser['profile_image'] ?: 'assets/images/default-avatar.svg')) ?>" alt="Profile" style="width:68px;height:68px;border-radius:50%;object-fit:cover;border:2px solid var(--primary-tint);">
        <div>
          <label class="form-label" for="pImg">Profile Photo</label>
          <input type="file" id="pImg" name="profile_image" accept="image/*" class="form-control" style="padding:0.4rem;">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($portalUser['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email (read-only)</label>
          <input type="email" class="form-control" value="<?= e($portalUser['email']) ?>" disabled>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Phone Number *</label>
        <input type="tel" name="phone" class="form-control" value="<?= e($portalUser['phone']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Default Service Address</label>
        <textarea name="address" class="form-control" style="min-height:80px;"><?= e($profile['address']) ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">City</label>
          <input type="text" name="city" class="form-control" value="<?= e($profile['city']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">State</label>
          <input type="text" name="state" class="form-control" value="<?= e($profile['state']) ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Postal Code</label>
          <input type="text" name="postal_code" class="form-control" value="<?= e($profile['postal_code']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Landmark</label>
          <input type="text" name="landmark" class="form-control" value="<?= e($profile['landmark']) ?>">
        </div>
      </div>

      <button type="submit" class="btn btn-primary">Save Profile Changes</button>
    </form>
  </div>

  <div class="card card-body">
    <h3>Change Password</h3>
    <p class="small text-muted">Keep your account secure with a strong password.</p>
    <form method="post" data-loading>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" minlength="6" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
      </div>
      <button type="submit" class="btn btn-outline">Update Password</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/portal_footer.php'; ?>
