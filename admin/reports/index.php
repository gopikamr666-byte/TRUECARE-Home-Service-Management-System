<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$period = $_GET['period'] ?? 'monthly';
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

if ($startDate === '' && $endDate === '') {
    if ($period === 'daily') {
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d');
    } elseif ($period === 'weekly') {
        $startDate = date('Y-m-d', strtotime('-7 days'));
        $endDate = date('Y-m-d');
    } elseif ($period === 'monthly') {
        $startDate = date('Y-m-01');
        $endDate = date('Y-m-t', strtotime('+30 days'));
    } else {
        $startDate = '2020-01-01';
        $endDate = '2099-12-31';
    }
}
if ($startDate === '') $startDate = '2020-01-01';
if ($endDate === '') $endDate = '2099-12-31';

// 1. Summary totals
$sumStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total_bookings,
            SUM(b.status = 'Completed') AS completed_bookings,
            SUM(b.status = 'Cancelled') AS cancelled_bookings,
            COALESCE(SUM(CASE WHEN p.payment_status = 'Paid' THEN p.amount ELSE 0 END), 0) AS paid_revenue,
            COALESCE(SUM(CASE WHEN p.payment_status = 'Pending' AND b.status != 'Cancelled' THEN p.amount ELSE 0 END), 0) AS pending_revenue
     FROM bookings b
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.booking_date BETWEEN ? AND ?"
);
$sumStmt->execute([$startDate, $endDate]);
$summary = $sumStmt->fetch();

// 2. Category-wise Report
$catStmt = $pdo->prepare(
    "SELECT c.name, COUNT(b.id) AS bookings_count,
            SUM(b.status = 'Completed') AS completed_count,
            COALESCE(SUM(CASE WHEN p.payment_status = 'Paid' THEN p.amount ELSE 0 END), 0) AS revenue
     FROM service_categories c
     LEFT JOIN bookings b ON b.category_id = c.id AND b.booking_date BETWEEN ? AND ?
     LEFT JOIN payments p ON p.booking_id = b.id
     GROUP BY c.id
     ORDER BY bookings_count DESC, c.sort_order ASC"
);
$catStmt->execute([$startDate, $endDate]);
$categoryReport = $catStmt->fetchAll();

// 3. Subcategory-wise Report
$subStmt = $pdo->prepare(
    "SELECT s.name AS subcategory_name, c.name AS category_name, COUNT(b.id) AS bookings_count,
            COALESCE(SUM(CASE WHEN p.payment_status = 'Paid' THEN p.amount ELSE 0 END), 0) AS revenue
     FROM service_subcategories s
     INNER JOIN service_categories c ON c.id = s.category_id
     INNER JOIN bookings b ON b.subcategory_id = s.id AND b.booking_date BETWEEN ? AND ?
     LEFT JOIN payments p ON p.booking_id = b.id
     GROUP BY s.id
     ORDER BY bookings_count DESC"
);
$subStmt->execute([$startDate, $endDate]);
$subcategoryReport = $subStmt->fetchAll();

// 4. Worker Performance Report
$wrkStmt = $pdo->prepare(
    "SELECT u.full_name, wp.availability_status,
            COUNT(wa.id) AS total_assigned,
            SUM(b.status = 'Completed') AS completed_count,
            COALESCE(AVG(r.rating), 0) AS avg_rating
     FROM users u
     INNER JOIN worker_profiles wp ON wp.user_id = u.id
     LEFT JOIN worker_assignments wa ON wa.worker_id = u.id AND wa.is_current = 1
     LEFT JOIN bookings b ON b.id = wa.booking_id AND b.booking_date BETWEEN ? AND ?
     LEFT JOIN reviews r ON r.worker_id = u.id AND r.status = 'approved'
     WHERE u.role = 'worker'
     GROUP BY u.id
     ORDER BY completed_count DESC"
);
$wrkStmt->execute([$startDate, $endDate]);
$workerReport = $wrkStmt->fetchAll();

// 5. Payment Report
$payStmt = $pdo->prepare(
    "SELECT p.payment_method, p.payment_status, COUNT(*) AS tx_count, COALESCE(SUM(p.amount), 0) AS total_amount
     FROM payments p
     INNER JOIN bookings b ON b.id = p.booking_id
     WHERE b.booking_date BETWEEN ? AND ?
     GROUP BY p.payment_method, p.payment_status"
);
$payStmt->execute([$startDate, $endDate]);
$paymentReport = $payStmt->fetchAll();

// 6. Top Customers Report
$custStmt = $pdo->prepare(
    "SELECT u.full_name, u.email, COUNT(b.id) AS bookings_count,
            COALESCE(SUM(CASE WHEN p.payment_status = 'Paid' THEN p.amount ELSE 0 END), 0) AS total_paid
     FROM users u
     INNER JOIN bookings b ON b.customer_id = u.id AND b.booking_date BETWEEN ? AND ?
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE u.role = 'customer'
     GROUP BY u.id
     ORDER BY bookings_count DESC"
);
$custStmt->execute([$startDate, $endDate]);
$customerReport = $custStmt->fetchAll();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="truecare-report-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['TrueCare Analytics Report', $startDate . ' to ' . $endDate]);
    fputcsv($out, []);
    fputcsv($out, ['Category Report']);
    fputcsv($out, ['Category', 'Total Bookings', 'Completed', 'Paid Revenue']);
    foreach ($categoryReport as $row) {
        fputcsv($out, [$row['name'], $row['bookings_count'], $row['completed_count'], $row['revenue']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Worker Performance']);
    fputcsv($out, ['Worker', 'Availability', 'Assigned', 'Completed', 'Avg Rating']);
    foreach ($workerReport as $row) {
        fputcsv($out, [$row['full_name'], $row['availability_status'], $row['total_assigned'], $row['completed_count'], round((float)$row['avg_rating'], 2)]);
    }
    fclose($out);
    exit;
}

$portalTitle = 'Reports & Analytics – TRUECARE Admin';
$portalHeading = 'Reports & Analytics';
$portalSection = 'reports';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="min-width:160px;">
    <label class="form-label">Preset Period</label>
    <select name="period" class="form-select">
      <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Daily (Today)</option>
      <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>Weekly (Last 7 Days)</option>
      <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly / Current</option>
      <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All Time</option>
    </select>
  </div>
  <div>
    <label class="form-label">From Date</label>
    <input type="date" name="start_date" value="<?= e($startDate === '2020-01-01' ? '' : $startDate) ?>" class="form-control">
  </div>
  <div>
    <label class="form-label">To Date</label>
    <input type="date" name="end_date" value="<?= e($endDate === '2099-12-31' ? '' : $endDate) ?>" class="form-control">
  </div>
  <button type="submit" class="btn btn-primary">Apply Filter</button>
  <a href="<?= e(url('admin/reports/index.php?period=' . urlencode($period) . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '&export=csv')) ?>" class="btn btn-outline">Export CSV</a>
</form>

<div class="grid-4" style="margin-bottom:1.5rem;">
  <div class="stat-card"><div class="stat-label">Bookings in Range</div><div class="stat-value"><?= (int)$summary['total_bookings'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value text-success"><?= (int)$summary['completed_bookings'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Paid Revenue</div><div class="stat-value text-primary"><?= e(format_currency($summary['paid_revenue'])) ?></div></div>
  <div class="stat-card"><div class="stat-label">Pending Receivables</div><div class="stat-value" style="color:var(--warning);"><?= e(format_currency($summary['pending_revenue'])) ?></div></div>
</div>

<div class="grid-2" style="align-items:start;margin-bottom:1.5rem;">
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Category-Wise Bookings &amp; Revenue</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Category</th><th>Bookings</th><th>Completed</th><th>Paid Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($categoryReport as $cr): ?>
            <tr>
              <td class="fw-600"><?= e($cr['name']) ?></td>
              <td><?= (int)$cr['bookings_count'] ?></td>
              <td><?= (int)$cr['completed_count'] ?></td>
              <td class="fw-700"><?= e(format_currency($cr['revenue'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Worker Performance Report</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Worker</th><th>Status</th><th>Assigned</th><th>Completed</th><th>Rating</th></tr></thead>
        <tbody>
          <?php foreach ($workerReport as $wr): ?>
            <tr>
              <td class="fw-600"><?= e($wr['full_name']) ?></td>
              <td><span class="badge <?= e(status_badge_class($wr['availability_status'])) ?>"><?= e($wr['availability_status']) ?></span></td>
              <td><?= (int)$wr['total_assigned'] ?></td>
              <td><?= (int)$wr['completed_count'] ?></td>
              <td><?= $wr['avg_rating'] > 0 ? number_format((float)$wr['avg_rating'], 1) . ' ★' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Subcategory-Wise Bookings</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Subcategory</th><th>Category</th><th>Count</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php if (empty($subcategoryReport)): ?>
            <tr><td colspan="4" class="text-center text-muted small">No bookings in selected range.</td></tr>
          <?php else: ?>
            <?php foreach ($subcategoryReport as $sr): ?>
              <tr>
                <td class="fw-600"><?= e($sr['subcategory_name']) ?></td>
                <td class="small"><?= e($sr['category_name']) ?></td>
                <td><?= (int)$sr['bookings_count'] ?></td>
                <td class="fw-700"><?= e(format_currency($sr['revenue'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Payment &amp; Customer Summary</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Payment Method</th><th>Status</th><th>Count</th><th>Amount</th></tr></thead>
        <tbody>
          <?php foreach ($paymentReport as $pr): ?>
            <tr>
              <td class="small"><?= e($pr['payment_method']) ?></td>
              <td><span class="badge <?= e(status_badge_class($pr['payment_status'])) ?>"><?= e($pr['payment_status']) ?></span></td>
              <td><?= (int)$pr['tx_count'] ?></td>
              <td class="fw-700"><?= e(format_currency($pr['total_amount'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
