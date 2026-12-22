<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

$wpStmt = $pdo->prepare('SELECT * FROM worker_profiles WHERE user_id = ? LIMIT 1');
$wpStmt->execute([$wid]);
$wp = $wpStmt->fetch() ?: ['availability_status' => 'available', 'hourly_rate' => 25.00, 'skills' => ''];

$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_assigned,
        SUM(wa.assignment_status = 'Pending') AS pending_assignments,
        SUM(b.booking_date >= CURDATE() AND b.status IN ('Worker Assigned','In Progress')) AS upcoming_services,
        SUM(b.status = 'Completed') AS completed_services,
        SUM(b.status = 'Cancelled') AS cancelled_services,
        COALESCE(SUM(CASE WHEN b.status = 'Completed' THEN b.total_amount ELSE 0 END), 0) AS completed_value
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     WHERE wa.worker_id = ? AND wa.is_current = 1"
);
$statsStmt->execute([$wid]);
$stats = $statsStmt->fetch();

// Pending Assignments
$pendingStmt = $pdo->prepare(
    "SELECT wa.id AS assignment_id, b.*, c.name AS category_name, s.name AS subcategory_name
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     WHERE wa.worker_id = ? AND wa.is_current = 1 AND wa.assignment_status = 'Pending' AND b.status != 'Cancelled'
     ORDER BY b.booking_date ASC"
);
$pendingStmt->execute([$wid]);
$pendingJobs = $pendingStmt->fetchAll();

// Upcoming & Active Jobs
$activeStmt = $pdo->prepare(
    "SELECT wa.assignment_status, b.*, c.name AS category_name, s.name AS subcategory_name
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     WHERE wa.worker_id = ? AND wa.is_current = 1 AND b.status IN ('Worker Assigned','In Progress')
     ORDER BY b.booking_date ASC, b.time_slot_id ASC
     LIMIT 6"
);
$activeStmt->execute([$wid]);
$activeJobs = $activeStmt->fetchAll();

$portalTitle = 'Worker Dashboard – TRUECARE';
$portalHeading = 'Worker Dashboard';
$portalSection = 'dashboard';
require_once __DIR__ . '/../includes/portal_header.php';
?>

<div class="card card-body" style="background:linear-gradient(135deg,#0f172a 0%,#0f766e 100%);color:#fff;margin-bottom:1.5rem;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
    <div>
      <h2 style="color:#fff;margin-bottom:0.25rem;">Hello, <?= e($portalUser['full_name']) ?></h2>
      <p style="color:#ccfbf1;margin:0;">
        Availability: <strong style="text-transform:capitalize;"><?= e($wp['availability_status']) ?></strong> &bull;
        Skills: <?= e($wp['skills']) ?>
      </p>
    </div>
    <a href="<?= e(url('worker/profile.php')) ?>" class="btn btn-warning btn-sm">Update Availability</a>
  </div>
</div>

<div class="grid-3" style="margin-bottom:1.5rem;">
  <div class="stat-card">
    <div class="stat-label">Total Assigned Bookings</div>
    <div class="stat-value"><?= (int)$stats['total_assigned'] ?></div>
    <div class="stat-sub"><?= (int)$stats['upcoming_services'] ?> upcoming active</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Assignments</div>
    <div class="stat-value" style="color:var(--warning);"><?= (int)$stats['pending_assignments'] ?></div>
    <div class="stat-sub">Awaiting your acceptance</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Completed Services</div>
    <div class="stat-value" style="color:var(--success);"><?= (int)$stats['completed_services'] ?></div>
    <div class="stat-sub"><?= (int)$stats['cancelled_services'] ?> cancelled &bull; <?= e(format_currency($stats['completed_value'])) ?> billed</div>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Pending Assignment Requests</h3>
      <a href="<?= e(url('worker/assignments/index.php')) ?>" class="small text-primary fw-600">Manage All</a>
    </div>
    <?php if (empty($pendingJobs)): ?>
      <div class="card-body text-center">
        <p class="small text-muted" style="margin:0;">No pending job assignments right now.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>Job</th><th>Schedule</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($pendingJobs as $pj): ?>
              <tr>
                <td>
                  <strong><?= e($pj['subcategory_name']) ?></strong><br>
                  <span class="xs text-muted"><?= e($pj['booking_code']) ?> &bull; <?= e($pj['city']) ?></span>
                </td>
                <td class="small"><?= e(format_date($pj['booking_date'])) ?><br><span class="xs text-muted"><?= e($pj['booking_time']) ?></span></td>
                <td><a href="<?= e(url('worker/assignments/index.php')) ?>" class="btn btn-primary btn-sm">Respond</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Active &amp; Upcoming Jobs</h3>
      <a href="<?= e(url('worker/bookings/index.php')) ?>" class="small text-primary fw-600">Work History</a>
    </div>
    <?php if (empty($activeJobs)): ?>
      <div class="card-body text-center">
        <p class="small text-muted" style="margin:0;">No active jobs scheduled.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead><tr><th>Service</th><th>Date</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($activeJobs as $aj): ?>
              <tr>
                <td>
                  <strong><?= e($aj['subcategory_name']) ?></strong><br>
                  <span class="xs text-muted"><?= e($aj['contact_name']) ?> &bull; <?= e($aj['city']) ?></span>
                </td>
                <td class="small"><?= e(format_date($aj['booking_date'])) ?><br><span class="xs text-muted"><?= e($aj['booking_time']) ?></span></td>
                <td><span class="badge <?= e(status_badge_class($aj['status'])) ?>"><?= e($aj['status']) ?></span></td>
                <td><a href="<?= e(url('worker/bookings/view.php?id=' . (int)$aj['id'])) ?>" class="btn btn-secondary btn-sm">Open</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/portal_footer.php'; ?>
