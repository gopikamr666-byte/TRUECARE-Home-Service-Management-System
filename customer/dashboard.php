<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

// Booking stats from MySQL
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'Completed') AS completed,
        SUM(status = 'Cancelled') AS cancelled,
        SUM(status IN ('Confirmed','Worker Assigned','In Progress')) AS active_jobs
     FROM bookings
     WHERE customer_id = ?"
);
$statsStmt->execute([$cid]);
$stats = $statsStmt->fetch();

// Upcoming bookings
$upStmt = $pdo->prepare(
    "SELECT b.*, c.name AS category_name, s.name AS subcategory_name, u.full_name AS worker_name
     FROM bookings b
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
     LEFT JOIN users u ON u.id = wa.worker_id
     WHERE b.customer_id = ? AND b.booking_date >= CURDATE() AND b.status NOT IN ('Completed', 'Cancelled')
     ORDER BY b.booking_date ASC, b.time_slot_id ASC
     LIMIT 5"
);
$upStmt->execute([$cid]);
$upcoming = $upStmt->fetchAll();

// Recent bookings
$recStmt = $pdo->prepare(
    "SELECT b.*, c.name AS category_name, s.name AS subcategory_name, p.payment_status
     FROM bookings b
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.customer_id = ?
     ORDER BY b.created_at DESC
     LIMIT 6"
);
$recStmt->execute([$cid]);
$recent = $recStmt->fetchAll();

$portalTitle = 'Customer Dashboard – TRUECARE';
$portalHeading = 'Customer Dashboard';
$portalSection = 'dashboard';
require_once __DIR__ . '/../includes/portal_header.php';
?>

<div class="card card-body" style="background:linear-gradient(135deg,#0f766e 0%,#115e59 100%);color:#fff;margin-bottom:1.5rem;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
    <div>
      <h2 style="color:#fff;margin-bottom:0.25rem;">Welcome back, <?= e($portalUser['full_name']) ?>!</h2>
      <p style="color:#ccfbf1;margin:0;">Track your scheduled home cleanings, download invoices, or book a new service in minutes.</p>
    </div>
    <a href="<?= e(url('customer/bookings/create.php')) ?>" class="btn btn-warning">+ Book a New Service</a>
  </div>
</div>

<div class="grid-4" style="margin-bottom:1.75rem;">
  <div class="stat-card">
    <div class="stat-label">Total Bookings</div>
    <div class="stat-value"><?= (int)$stats['total'] ?></div>
    <div class="stat-sub"><?= (int)$stats['active_jobs'] ?> active in progress</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Bookings</div>
    <div class="stat-value" style="color:var(--warning);"><?= (int)$stats['pending'] ?></div>
    <div class="stat-sub">Awaiting confirmation</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Completed Services</div>
    <div class="stat-value" style="color:var(--success);"><?= (int)$stats['completed'] ?></div>
    <div class="stat-sub">Eligible for reviews &amp; invoices</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Cancelled Bookings</div>
    <div class="stat-value" style="color:var(--danger);"><?= (int)$stats['cancelled'] ?></div>
    <div class="stat-sub">Historical cancellations</div>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Upcoming Appointments</h3>
      <a href="<?= e(url('customer/bookings/index.php')) ?>" class="small text-primary fw-600">View All</a>
    </div>
    <?php if (empty($upcoming)): ?>
      <div class="card-body text-center">
        <p class="small text-muted">No upcoming bookings scheduled.</p>
        <a href="<?= e(url('customer/bookings/create.php')) ?>" class="btn btn-primary btn-sm">Schedule Cleaning</a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr><th>Service</th><th>Date &amp; Slot</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($upcoming as $b): ?>
              <tr>
                <td>
                  <strong><?= e($b['subcategory_name']) ?></strong><br>
                  <span class="xs text-muted"><?= e($b['booking_code']) ?><?= $b['worker_name'] ? ' &bull; ' . e($b['worker_name']) : '' ?></span>
                </td>
                <td class="small">
                  <?= e(format_date($b['booking_date'])) ?><br>
                  <span class="xs text-muted"><?= e($b['booking_time']) ?></span>
                </td>
                <td><span class="badge <?= e(status_badge_class($b['status'])) ?>"><?= e($b['status']) ?></span></td>
                <td class="text-right"><a href="<?= e(url('customer/bookings/view.php?id=' . (int)$b['id'])) ?>" class="btn btn-secondary btn-sm">Track</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Recent Bookings</h3>
      <a href="<?= e(url('customer/payments/index.php')) ?>" class="small text-primary fw-600">Payments &amp; Invoices</a>
    </div>
    <?php if (empty($recent)): ?>
      <div class="card-body text-center">
        <p class="small text-muted">You haven't booked any cleaning services yet.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr><th>Booking</th><th>Amount</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $b): ?>
              <tr>
                <td>
                  <strong><?= e($b['subcategory_name']) ?></strong><br>
                  <span class="xs text-muted"><?= e($b['category_name']) ?> &bull; <?= e(format_date($b['booking_date'])) ?></span>
                </td>
                <td>
                  <strong><?= e(format_currency($b['total_amount'])) ?></strong><br>
                  <span class="badge <?= e(status_badge_class($b['payment_status'] ?? 'Pending')) ?>"><?= e($b['payment_status'] ?? 'Pending') ?></span>
                </td>
                <td><span class="badge <?= e(status_badge_class($b['status'])) ?>"><?= e($b['status']) ?></span></td>
                <td><a href="<?= e(url('customer/bookings/view.php?id=' . (int)$b['id'])) ?>" class="btn btn-secondary btn-sm">Details</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/portal_footer.php'; ?>
