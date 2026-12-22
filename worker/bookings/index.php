<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

$status = trim($_GET['status'] ?? '');
$where = ['wa.worker_id = ?', 'wa.is_current = 1'];
$params = [$wid];
if ($status !== '') {
    $where[] = 'b.status = ?';
    $params[] = $status;
}

$sql = "SELECT wa.assignment_status, b.*, c.name AS category_name, s.name AS subcategory_name
        FROM worker_assignments wa
        INNER JOIN bookings b ON b.id = wa.booking_id
        INNER JOIN service_categories c ON c.id = b.category_id
        INNER JOIN service_subcategories s ON s.id = b.subcategory_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY b.booking_date DESC, b.time_slot_id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$portalTitle = 'My Jobs & History – TRUECARE';
$portalHeading = 'Assigned Bookings & Work History';
$portalSection = 'bookings';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="min-width:220px;">
    <label class="form-label">Filter by Booking Status</label>
    <select name="status" class="form-select">
      <option value="">All Assigned Jobs</option>
      <?php foreach (['Worker Assigned','In Progress','Completed','Cancelled'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="<?= e(url('worker/bookings/index.php')) ?>" class="btn btn-secondary">Reset</a>
</form>

<?php if (empty($jobs)): ?>
  <div class="empty-state">
    <h3>No assigned jobs found</h3>
    <p class="text-muted">Accepted and completed bookings assigned to you appear here.</p>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Booking ID</th>
            <th>Service</th>
            <th>Customer &amp; City</th>
            <th>Schedule</th>
            <th>Assignment</th>
            <th>Booking Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($jobs as $j): ?>
            <tr>
              <td><strong><?= e($j['booking_code']) ?></strong></td>
              <td><strong><?= e($j['subcategory_name']) ?></strong><br><span class="xs text-muted"><?= e($j['category_name']) ?></span></td>
              <td class="small"><?= e($j['contact_name']) ?><br><span class="xs text-muted"><?= e($j['city']) ?></span></td>
              <td class="small"><?= e(format_date($j['booking_date'])) ?><br><span class="xs text-muted"><?= e($j['booking_time']) ?></span></td>
              <td><span class="badge <?= e(status_badge_class($j['assignment_status'])) ?>"><?= e($j['assignment_status']) ?></span></td>
              <td><span class="badge <?= e(status_badge_class($j['status'])) ?>"><?= e($j['status']) ?></span></td>
              <td><a href="<?= e(url('worker/bookings/view.php?id=' . (int)$j['id'])) ?>" class="btn btn-primary btn-sm">Manage</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
