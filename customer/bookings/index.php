<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

$where = ['b.customer_id = ?'];
$params = [$cid];

if ($statusFilter !== '') {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(b.booking_code LIKE ? OR s.name LIKE ? OR c.name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$sql = "SELECT b.*, c.name AS category_name, s.name AS subcategory_name,
               p.payment_status, p.payment_method, inv.id AS invoice_id,
               u.full_name AS worker_name
        FROM bookings b
        INNER JOIN service_categories c ON c.id = b.category_id
        INNER JOIN service_subcategories s ON s.id = b.subcategory_id
        LEFT JOIN payments p ON p.booking_id = b.id
        LEFT JOIN invoices inv ON inv.booking_id = b.id
        LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
        LEFT JOIN users u ON u.id = wa.worker_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$portalTitle = 'My Bookings – TRUECARE';
$portalHeading = 'My Bookings & History';
$portalSection = 'bookings';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="flex:1;min-width:220px;">
    <label class="form-label">Search Bookings</label>
    <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Booking ID, category, service...">
  </div>
  <div style="min-width:190px;">
    <label class="form-label">Status</label>
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['Pending','Confirmed','Worker Assigned','In Progress','Completed','Cancelled'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="<?= e(url('customer/bookings/index.php')) ?>" class="btn btn-secondary">Reset</a>
  <a href="<?= e(url('customer/bookings/create.php')) ?>" class="btn btn-warning" style="margin-left:auto;">+ New Booking</a>
</form>

<?php if (empty($bookings)): ?>
  <div class="empty-state">
    <h3>No bookings found</h3>
    <p class="text-muted">Adjust your filters or book a new home cleaning service.</p>
    <a href="<?= e(url('customer/bookings/create.php')) ?>" class="btn btn-primary">Book a Service</a>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Booking ID</th>
            <th>Service</th>
            <th>Schedule</th>
            <th>Assigned Worker</th>
            <th>Amount &amp; Payment</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td>
                <strong><?= e($b['subcategory_name']) ?></strong><br>
                <span class="xs text-muted"><?= e($b['category_name']) ?></span>
              </td>
              <td class="small">
                <?= e(format_date($b['booking_date'])) ?><br>
                <span class="xs text-muted"><?= e($b['booking_time']) ?></span>
              </td>
              <td class="small"><?= $b['worker_name'] ? e($b['worker_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
              <td class="small">
                <strong><?= e(format_currency($b['total_amount'])) ?></strong><br>
                <span class="badge <?= e(status_badge_class($b['payment_status'] ?? 'Pending')) ?>"><?= e($b['payment_status'] ?? 'Pending') ?></span>
              </td>
              <td><span class="badge <?= e(status_badge_class($b['status'])) ?>"><?= e($b['status']) ?></span></td>
              <td>
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                  <a href="<?= e(url('customer/bookings/view.php?id=' . (int)$b['id'])) ?>" class="btn btn-secondary btn-sm">View</a>
                  <?php if ($b['invoice_id']): ?>
                    <a href="<?= e(url('customer/invoices/view.php?id=' . (int)$b['invoice_id'])) ?>" class="btn btn-outline btn-sm">Invoice</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
