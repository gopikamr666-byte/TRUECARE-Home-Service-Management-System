<?php

require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$wid = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT u.*, wp.address, wp.city, wp.skills, wp.experience_years, wp.hourly_rate, wp.availability_status, wp.bio
     FROM users u
     LEFT JOIN worker_profiles wp ON wp.user_id = u.id
     WHERE u.id = ? AND u.role = 'worker' LIMIT 1"
);
$stmt->execute([$wid]);
$worker = $stmt->fetch();
if (!$worker) {
    set_flash('error', 'Worker not found.');
    redirect('admin/workers/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
    $availability = $_POST['availability_status'] ?? 'available';
    $skills = trim($_POST['skills'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $rate = (float)($_POST['hourly_rate'] ?? 25);

    $pdo->beginTransaction();
    $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, status = ? WHERE id = ?')->execute([$name, $phone, $status, $wid]);
    $pdo->prepare(
        'INSERT INTO worker_profiles (user_id, address, city, skills, hourly_rate, availability_status)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE address=VALUES(address), city=VALUES(city), skills=VALUES(skills), hourly_rate=VALUES(hourly_rate), availability_status=VALUES(availability_status)'
    )->execute([$wid, $address, $city, $skills, $rate, $availability]);
    $pdo->commit();

    set_flash('success', 'Worker details updated.');
    redirect('admin/workers/view.php?id=' . $wid);
}

$jobsStmt = $pdo->prepare(
    "SELECT wa.assignment_status, b.*, s.name AS subcategory_name
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     WHERE wa.worker_id = ?
     ORDER BY b.booking_date DESC"
);
$jobsStmt->execute([$wid]);
$jobs = $jobsStmt->fetchAll();

$portalTitle = 'Worker: ' . $worker['full_name'] . ' – TRUECARE Admin';
$portalHeading = 'Worker Performance & Details';
$portalSection = 'workers';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div style="margin-bottom:1rem;"><a href="<?= e(url('admin/workers/index.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Workers</a></div>

<div class="grid-2" style="align-items:start;">
  <div class="card card-body">
    <h3>Edit Worker Details</h3>
    <form method="post" data-loading>
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" value="<?= e($worker['full_name']) ?>" required></div>
        <div class="form-group"><label class="form-label">Phone *</label><input type="tel" name="phone" class="form-control" value="<?= e($worker['phone']) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Account Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $worker['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $worker['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Availability</label>
          <select name="availability_status" class="form-select">
            <option value="available" <?= $worker['availability_status'] === 'available' ? 'selected' : '' ?>>Available</option>
            <option value="busy" <?= $worker['availability_status'] === 'busy' ? 'selected' : '' ?>>Busy</option>
            <option value="unavailable" <?= $worker['availability_status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Skills</label><input type="text" name="skills" class="form-control" value="<?= e($worker['skills']) ?>"></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= e($worker['city']) ?>"></div>
        <div class="form-group"><label class="form-label">Hourly Rate (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" name="hourly_rate" class="form-control" value="<?= e($worker['hourly_rate']) ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= e($worker['address']) ?>"></div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Assigned &amp; Completed Jobs (<?= count($jobs) ?>)</h3></div>
    <?php if (empty($jobs)): ?>
      <div class="card-body"><p class="small text-muted">No assignments recorded yet.</p></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>Booking</th><th>Service</th><th>Assignment</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($jobs as $j): ?>
              <tr>
                <td class="small"><a href="<?= e(url('admin/bookings/view.php?id=' . (int)$j['id'])) ?>" class="text-primary fw-600"><?= e($j['booking_code']) ?></a><br><span class="xs text-muted"><?= e(format_date($j['booking_date'])) ?></span></td>
                <td class="small"><?= e($j['subcategory_name']) ?></td>
                <td><span class="badge <?= e(status_badge_class($j['assignment_status'])) ?>"><?= e($j['assignment_status']) ?></span></td>
                <td><span class="badge <?= e(status_badge_class($j['status'])) ?>"><?= e($j['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
