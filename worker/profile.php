<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

$wpStmt = $pdo->prepare('SELECT * FROM worker_profiles WHERE user_id = ? LIMIT 1');
$wpStmt->execute([$wid]);
$wp = $wpStmt->fetch() ?: ['address' => '', 'city' => '', 'skills' => '', 'experience_years' => 1, 'hourly_rate' => 25.00, 'availability_status' => 'available', 'bio' => ''];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $availability = $_POST['availability_status'] ?? 'available';
        $bio = trim($_POST['bio'] ?? '');

        if (mb_strlen($fullName) < 2) $errors[] = 'Full name is required.';
        if (mb_strlen($phone) < 7) $errors[] = 'Valid phone number is required.';
        if (!in_array($availability, ['available', 'busy', 'unavailable'], true)) $availability = 'available';

        $newImage = $portalUser['profile_image'];
        if (!empty($_FILES['profile_image']['name'])) {
            $up = upload_image($_FILES['profile_image'], 'profiles', 'wrk_' . $wid);
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } elseif ($up['path']) {
                $newImage = $up['path'];
            }
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, profile_image = ? WHERE id = ?')
                ->execute([$fullName, $phone, $newImage, $wid]);
            $pdo->prepare(
                'INSERT INTO worker_profiles (user_id, address, city, skills, availability_status, bio)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE address = VALUES(address), city = VALUES(city), skills = VALUES(skills), availability_status = VALUES(availability_status), bio = VALUES(bio)'
            )->execute([$wid, $address, $city, $skills, $availability, $bio]);
            $pdo->commit();

            $_SESSION['user_name'] = $fullName;
            set_flash('success', 'Worker profile and availability updated.');
            redirect('worker/profile.php');
        }
    } elseif ($action === 'change_password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        $hashStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $hashStmt->execute([$wid]);
        $hash = (string)$hashStmt->fetchColumn();

        if (!password_verify($cur, $hash)) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new !== $conf) {
            $errors[] = 'New passwords do not match.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $wid]);
            set_flash('success', 'Password updated successfully.');
            redirect('worker/profile.php');
        }
    }
}

$portalTitle = 'Worker Profile & Availability – TRUECARE';
$portalHeading = 'Profile & Availability Management';
$portalSection = 'profile';
require_once __DIR__ . '/../includes/portal_header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <ul style="margin:0;padding-left:1.2rem;"><?php foreach ($errors as $eMsg): ?><li><?= e($eMsg) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="grid-2" style="align-items:start;">
  <div class="card card-body">
    <h3>Profile &amp; Availability</h3>
    <form method="post" enctype="multipart/form-data" data-loading>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">

      <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem;">
        <img src="<?= e(url($portalUser['profile_image'] ?: 'assets/images/default-avatar.svg')) ?>" alt="Worker Avatar" style="width:68px;height:68px;border-radius:50%;object-fit:cover;border:2px solid var(--primary-tint);">
        <div>
          <label class="form-label">Profile Photo</label>
          <input type="file" name="profile_image" accept="image/*" class="form-control" style="padding:0.4rem;">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($portalUser['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone *</label>
          <input type="tel" name="phone" class="form-control" value="<?= e($portalUser['phone']) ?>" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Availability Status *</label>
          <select name="availability_status" class="form-select">
            <option value="available" <?= $wp['availability_status'] === 'available' ? 'selected' : '' ?>>Available for Assignments</option>
            <option value="busy" <?= $wp['availability_status'] === 'busy' ? 'selected' : '' ?>>Busy (Limited Capacity)</option>
            <option value="unavailable" <?= $wp['availability_status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable (Off Duty)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">City</label>
          <input type="text" name="city" class="form-control" value="<?= e($wp['city']) ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Skills</label>
        <input type="text" name="skills" class="form-control" value="<?= e($wp['skills']) ?>">
      </div>

      <div class="form-group">
        <label class="form-label">Address</label>
        <input type="text" name="address" class="form-control" value="<?= e($wp['address']) ?>">
      </div>

      <div class="form-group">
        <label class="form-label">Bio / Experience Summary</label>
        <textarea name="bio" class="form-control"><?= e($wp['bio']) ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
  </div>

  <div class="card card-body">
    <h3>Change Password</h3>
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
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
      </div>
      <button type="submit" class="btn btn-outline">Update Password</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/portal_footer.php'; ?>
