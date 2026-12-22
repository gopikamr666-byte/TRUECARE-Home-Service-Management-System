<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$date = trim($_GET['date'] ?? '');

$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(b.booking_code LIKE ? OR u.full_name LIKE ? OR s.name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($status !== '') {
    $where[] = 'b.status = ?';
    $params[] = $status;
}
if ($date !== '') {
    $where[] = 'b.booking_date = ?';
    $params[] = $date;
}

$sql = "SELECT b.*, u.full_name AS customer_name, c.name AS category_name, s.name AS subcategory_name,
               p.payment_status, w.full_name AS worker_name, wa.assignment_status
        FROM bookings b
        INNER JOIN users u ON u.id = b.customer_id
        INNER JOIN service_categories c ON c.id = b.category_id
        INNER JOIN service_subcategories s ON s.id = b.subcategory_id
        LEFT JOIN payments p ON p.booking_id = b.id
        LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
        LEFT JOIN users w ON w.id = wa.worker_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$portalTitle = 'Booking Management – TRUECARE Admin';
$portalHeading = 'Booking Management & Worker Assignment';
$portalSection = 'bookings';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="flex:1;min-width:200px;">
    <label class="form-label">Search</label>
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Booking ID, customer, service...">
  </div>
  <div style="min-width:170px;">
    <label class="form-label">Status</label>
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['Pending','Confirmed','Worker Assigned','In Progress','Completed','Cancelled'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div style="min-width:160px;">
    <label class="form-label">Booking Date</label>
    <input type="date" name="date" value="<?= e($date) ?>" class="form-control">
  </div>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="<?= e(url('admin/bookings/index.php')) ?>" class="btn btn-secondary">Reset</a>
</form>

<?php if (empty($bookings)): ?>
  <div class="empty-state"><h3>No bookings match your filters</h3></div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Booking ID</th>
            <th>Customer</th>
            <th>Category &amp; Subcategory</th>
            <th>Date &amp; Time</th>
            <th>Amount</th>
            <th>Worker</th>
            <th>Payment</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td class="small"><?= e($b['customer_name']) ?><br><span class="xs text-muted"><?= e($b['city']) ?></span></td>
              <td class="small"><strong><?= e($b['subcategory_name']) ?></strong><br><span class="xs text-muted"><?= e($b['category_name']) ?></span></td>
              <td class="small"><?= e(format_date($b['booking_date'])) ?><br><span class="xs text-muted"><?= e($b['booking_time']) ?></span></td>
              <td class="fw-700"><?= e(format_currency($b['total_amount'])) ?></td>
              <td class="small">
                <?= $b['worker_name'] ? e($b['worker_name']) . '<br><span class="xs text-muted">' . e($b['assignment_status']) . '</span>' : '<span class="text-muted">Unassigned</span>' ?>
              </td>
              <td><span class="badge <?= e(status_badge_class($b['payment_status'] ?? 'Pending')) ?>"><?= e($b['payment_status'] ?? 'Pending') ?></span></td>
              <td><span class="badge <?= e(status_badge_class($b['status'])) ?>"><?= e($b['status']) ?></span></td>
              <td><a href="<?= e(url('admin/bookings/view.php?id=' . (int)$b['id'])) ?>" class="btn btn-primary btn-sm">Manage</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
