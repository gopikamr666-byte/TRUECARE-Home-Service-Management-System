<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_worker') {
        $name = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $skills = trim($_POST['skills'] ?? 'General Home Cleaning');
        $availability = $_POST['availability_status'] ?? 'available';

        if (mb_strlen($name) < 2) $errors[] = 'Worker name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

        $imgPath = 'assets/images/default-avatar.svg';
        if (!empty($_FILES['profile_image']['name'])) {
            $up = upload_image($_FILES['profile_image'], 'profiles', 'wrk');
            if (!$up['ok']) $errors[] = $up['error'];
            elseif ($up['path']) $imgPath = $up['path'];
        }

        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                $errors[] = 'Email is already registered.';
            } else {
                $pdo->beginTransaction();
                $insU = $pdo->prepare(
                    'INSERT INTO users (full_name, email, phone, password_hash, role, status, profile_image) VALUES (?, ?, ?, ?, "worker", "active", ?)'
                );
                $insU->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $imgPath]);
                $newWid = (int)$pdo->lastInsertId();

                $pdo->prepare(
                    'INSERT INTO worker_profiles (user_id, address, city, skills, availability_status) VALUES (?, ?, ?, ?, ?)'
                )->execute([$newWid, $address, $city, $skills, $availability]);

                log_activity($pdo, (int)$portalUser['id'], 'admin', 'Worker Added', 'Added worker: ' . $name);
                $pdo->commit();
                set_flash('success', 'Worker "' . $name . '" created successfully.');
                redirect('admin/workers/index.php');
            }
        }
    } elseif ($action === 'toggle_status') {
        $wid = (int)($_POST['worker_id'] ?? 0);
        $newStatus = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND role = "worker"')->execute([$newStatus, $wid]);
        set_flash('success', 'Worker status updated.');
        redirect('admin/workers/index.php');
    } elseif ($action === 'delete_worker') {
        $wid = (int)($_POST['worker_id'] ?? 0);
        $chkAsgn = $pdo->prepare('SELECT COUNT(*) FROM worker_assignments WHERE worker_id = ?');
        $chkAsgn->execute([$wid]);
        if ((int)$chkAsgn->fetchColumn() > 0) {
            set_flash('error', 'Worker has assignment history and cannot be deleted. Deactivate the account instead.');
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "worker"')->execute([$wid]);
            set_flash('success', 'Worker removed.');
        }
        redirect('admin/workers/index.php');
    }
}

$workers = $pdo->query(
    "SELECT u.*, wp.skills, wp.availability_status, wp.city,
            COUNT(CASE WHEN wa.is_current = 1 AND b.status IN ('Worker Assigned','In Progress') THEN 1 END) AS active_jobs,
            COUNT(CASE WHEN b.status = 'Completed' THEN 1 END) AS completed_jobs,
            COALESCE(AVG(r.rating), 0) AS avg_rating
     FROM users u
     LEFT JOIN worker_profiles wp ON wp.user_id = u.id
     LEFT JOIN worker_assignments wa ON wa.worker_id = u.id
     LEFT JOIN bookings b ON b.id = wa.booking_id
     LEFT JOIN reviews r ON r.worker_id = u.id AND r.status = 'approved'
     WHERE u.role = 'worker'
     GROUP BY u.id
     ORDER BY u.created_at DESC"
)->fetchAll();

$portalTitle = 'Worker Management – TRUECARE Admin';
$portalHeading = 'Worker Management';
$portalSection = 'workers';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><ul style="margin:0;padding-left:1.2rem;"><?php foreach ($errors as $eMsg): ?><li><?= e($eMsg) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card card-body" style="margin-bottom:1.5rem;">
  <h3>Add New Worker</h3>
  <form method="post" enctype="multipart/form-data" data-loading>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_worker">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Phone *</label><input type="tel" name="phone" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Initial Password *</label><input type="password" name="password" class="form-control" minlength="6" required></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Skills *</label><input type="text" name="skills" class="form-control" placeholder="e.g. Deep Cleaning, Kitchen, Sofa" required></div>
      <div class="form-group">
        <label class="form-label">Availability</label>
        <select name="availability_status" class="form-select">
          <option value="available">Available</option>
          <option value="busy">Busy</option>
          <option value="unavailable">Unavailable</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" class="form-control"></div>
      <div class="form-group"><label class="form-label">City</label><input type="text" name="city" class="form-control"></div>
    </div>
    <div class="form-group" style="max-width:340px;"><label class="form-label">Profile Image</label><input type="file" name="profile_image" accept="image/*" class="form-control" style="padding:0.45rem;"></div>
    <button type="submit" class="btn btn-primary">Create Worker Account</button>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr><th>Worker</th><th>Skills</th><th>Availability</th><th>Active / Completed</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($workers as $w): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:0.65rem;">
                <img src="<?= e(url($w['profile_image'] ?: 'assets/images/default-avatar.svg')) ?>" alt="<?= e($w['full_name']) ?>" style="width:38px;height:38px;border-radius:50%;object-fit:cover;">
                <div><strong><?= e($w['full_name']) ?></strong><br><span class="xs text-muted"><?= e($w['email']) ?> &bull; <?= e($w['phone']) ?></span></div>
              </div>
            </td>
            <td class="small"><?= e($w['skills']) ?></td>
            <td><span class="badge <?= e(status_badge_class($w['availability_status'] ?? 'available')) ?>"><?= e($w['availability_status'] ?? 'available') ?></span></td>
            <td class="small"><?= (int)$w['active_jobs'] ?> active / <?= (int)$w['completed_jobs'] ?> done</td>
            <td><?= $w['avg_rating'] > 0 ? number_format((float)$w['avg_rating'], 1) . ' ★' : '—' ?></td>
            <td><span class="badge <?= e(status_badge_class($w['status'])) ?>"><?= e($w['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                <a href="<?= e(url('admin/workers/view.php?id=' . (int)$w['id'])) ?>" class="btn btn-secondary btn-sm">Manage</a>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                  <input type="hidden" name="new_status" value="<?= $w['status'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= $w['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                </form>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_worker">
                  <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete worker <?= e($w['full_name']) ?>?">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
