<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

// Live DB Stats
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalWorkers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'worker'")->fetchColumn();
$totalCategories = (int)$pdo->query("SELECT COUNT(*) FROM service_categories")->fetchColumn();
$totalSubcategories = (int)$pdo->query("SELECT COUNT(*) FROM service_subcategories")->fetchColumn();

$bStats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'Confirmed') AS confirmed,
        SUM(status = 'Worker Assigned') AS assigned,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Completed') AS completed,
        SUM(status = 'Cancelled') AS cancelled
     FROM bookings"
)->fetch();

$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'Paid'")->fetchColumn();

// Chart 1: Booking counts by status
$statusLabels = ['Pending', 'Confirmed', 'Worker Assigned', 'In Progress', 'Completed', 'Cancelled'];
$statusData = [
    (int)$bStats['pending'],
    (int)$bStats['confirmed'],
    (int)$bStats['assigned'],
    (int)$bStats['in_progress'],
    (int)$bStats['completed'],
    (int)$bStats['cancelled'],
];

// Chart 2: Revenue by Category
$catRevRows = $pdo->query(
    "SELECT c.name, COALESCE(SUM(CASE WHEN p.payment_status = 'Paid' THEN p.amount ELSE 0 END), 0) AS rev
     FROM service_categories c
     LEFT JOIN bookings b ON b.category_id = c.id
     LEFT JOIN payments p ON p.booking_id = b.id
     GROUP BY c.id
     ORDER BY c.sort_order ASC"
)->fetchAll();
$revLabels = array_column($catRevRows, 'name');
$revValues = array_map('floatval', array_column($catRevRows, 'rev'));

// Recent Bookings
$recentBookings = $pdo->query(
    "SELECT b.*, u.full_name AS customer_name, s.name AS subcategory_name
     FROM bookings b
     INNER JOIN users u ON u.id = b.customer_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     ORDER BY b.created_at DESC LIMIT 6"
)->fetchAll();

// Recent Customers
$recentCustomers = $pdo->query(
    "SELECT id, full_name, email, phone, status, created_at
     FROM users WHERE role = 'customer'
     ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

// Recent Worker Assignments
$recentAssignments = $pdo->query(
    "SELECT wa.*, b.booking_code, u.full_name AS worker_name, s.name AS subcategory_name
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     INNER JOIN users u ON u.id = wa.worker_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     ORDER BY wa.assigned_at DESC LIMIT 5"
)->fetchAll();

// Recent Activities
$recentActivities = $pdo->query(
    "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 6"
)->fetchAll();

$useCharts = true;
$portalTitle = 'Admin Dashboard – TRUECARE';
$portalHeading = 'Admin Control Center';
$portalSection = 'dashboard';
require_once __DIR__ . '/../includes/portal_header.php';
?>

<div class="grid-4" style="margin-bottom:1.25rem;">
  <div class="stat-card">
    <div class="stat-label">Total Revenue (Paid)</div>
    <div class="stat-value text-primary"><?= e(format_currency($totalRevenue)) ?></div>
    <div class="stat-sub">Confirmed paid transactions</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Bookings</div>
    <div class="stat-value"><?= (int)$bStats['total'] ?></div>
    <div class="stat-sub"><?= (int)$bStats['pending'] ?> pending &bull; <?= (int)$bStats['confirmed'] ?> confirmed</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Customers &amp; Workers</div>
    <div class="stat-value"><?= $totalCustomers ?> / <?= $totalWorkers ?></div>
    <div class="stat-sub">Customers / Service Workers</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Service Catalog</div>
    <div class="stat-value"><?= $totalCategories ?> / <?= $totalSubcategories ?></div>
    <div class="stat-sub">Main Categories / Subcategories</div>
  </div>
</div>

<div class="grid-4" style="margin-bottom:1.5rem;">
  <div class="stat-card">
    <div class="stat-label">Pending</div>
    <div class="stat-value" style="color:var(--warning);"><?= (int)$bStats['pending'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Confirmed</div>
    <div class="stat-value" style="color:var(--info);"><?= (int)$bStats['confirmed'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Completed</div>
    <div class="stat-value" style="color:var(--success);"><?= (int)$bStats['completed'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Cancelled</div>
    <div class="stat-value" style="color:var(--danger);"><?= (int)$bStats['cancelled'] ?></div>
  </div>
</div>

<div class="grid-2" style="margin-bottom:1.5rem;">
  <div class="card card-body">
    <h3>Booking Status Breakdown</h3>
    <canvas id="bookingChart" height="190"></canvas>
  </div>
  <div class="card card-body">
    <h3>Paid Revenue by Category</h3>
    <canvas id="revenueChart" height="190"></canvas>
  </div>
</div>

<div class="grid-2" style="align-items:start;margin-bottom:1.5rem;">
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Recent Bookings</h3>
      <a href="<?= e(url('admin/bookings/index.php')) ?>" class="small text-primary fw-600">Manage All</a>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Code</th><th>Customer &amp; Service</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recentBookings as $b): ?>
            <tr>
              <td class="small"><strong><?= e($b['booking_code']) ?></strong><br><span class="xs text-muted"><?= e(format_date($b['booking_date'])) ?></span></td>
              <td class="small"><strong><?= e($b['customer_name']) ?></strong><br><span class="xs text-muted"><?= e($b['subcategory_name']) ?></span></td>
              <td><span class="badge <?= e(status_badge_class($b['status'])) ?>"><?= e($b['status']) ?></span></td>
              <td><a href="<?= e(url('admin/bookings/view.php?id=' . (int)$b['id'])) ?>" class="btn btn-secondary btn-sm">Open</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Recent Worker Assignments</h3>
      <a href="<?= e(url('admin/workers/index.php')) ?>" class="small text-primary fw-600">Workers</a>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Worker</th><th>Booking</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentAssignments as $wa): ?>
            <tr>
              <td class="small"><strong><?= e($wa['worker_name']) ?></strong><br><span class="xs text-muted"><?= e($wa['subcategory_name']) ?></span></td>
              <td class="small"><?= e($wa['booking_code']) ?></td>
              <td><span class="badge <?= e(status_badge_class($wa['assignment_status'])) ?>"><?= e($wa['assignment_status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Recent Customers</h3>
      <a href="<?= e(url('admin/customers/index.php')) ?>" class="small text-primary fw-600">View All</a>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Email</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentCustomers as $cu): ?>
            <tr>
              <td class="small"><strong><?= e($cu['full_name']) ?></strong><br><span class="xs text-muted"><?= e($cu['phone']) ?></span></td>
              <td class="small"><?= e($cu['email']) ?></td>
              <td><span class="badge <?= e(status_badge_class($cu['status'])) ?>"><?= e($cu['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);">
      <h3 style="margin:0;">Recent System Activity</h3>
    </div>
    <div class="card-body" style="display:grid;gap:0.75rem;">
      <?php foreach ($recentActivities as $act): ?>
        <div style="padding-bottom:0.65rem;border-bottom:1px solid var(--border);" class="small">
          <strong><?= e($act['action']) ?></strong>
          <span class="xs text-muted" style="float:right;"><?= e(format_datetime($act['created_at'])) ?></span>
          <div class="xs text-muted" style="margin-top:0.2rem;"><?= e($act['description']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;
  new Chart(document.getElementById('bookingChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($statusLabels) ?>,
      datasets: [{
        data: <?= json_encode($statusData) ?>,
        backgroundColor: ['#f59e0b','#0284c7','#0f766e','#4f46e5','#16a34a','#dc2626']
      }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
  });

  new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($revLabels) ?>,
      datasets: [{
        label: 'Paid Revenue (<?= CURRENCY_SYMBOL ?>)',
        data: <?= json_encode($revValues) ?>,
        backgroundColor: '#0f766e',
        borderRadius: 6
      }]
    },
    options: { scales: { y: { beginAtZero: true } } }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/portal_footer.php'; ?>
