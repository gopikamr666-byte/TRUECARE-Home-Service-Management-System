<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

$stmt = $pdo->prepare(
    "SELECT b.id, b.booking_code, b.booking_date, b.total_amount, s.name AS subcategory_name,
            p.payment_status, p.payment_method, wa.completed_at
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE wa.worker_id = ? AND b.status = 'Completed'
     ORDER BY b.booking_date DESC"
);
$stmt->execute([$wid]);
$completed = $stmt->fetchAll();

$totalGross = 0.0;
$paidGross = 0.0;
foreach ($completed as $c) {
    $totalGross += (float)$c['total_amount'];
    if ($c['payment_status'] === 'Paid') {
        $paidGross += (float)$c['total_amount'];
    }
}

$portalTitle = 'Earnings Overview – TRUECARE';
$portalHeading = 'Earnings Overview';
$portalSection = 'earnings';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div class="grid-3" style="margin-bottom:1.5rem;">
  <div class="stat-card">
    <div class="stat-label">Completed Jobs</div>
    <div class="stat-value"><?= count($completed) ?></div>
    <div class="stat-sub">Total fulfilled bookings</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Service Value</div>
    <div class="stat-value text-primary"><?= e(format_currency($totalGross)) ?></div>
    <div class="stat-sub">Combined completed jobs</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Settled / Paid Jobs</div>
    <div class="stat-value text-success"><?= e(format_currency($paidGross)) ?></div>
    <div class="stat-sub">Confirmed by payment status</div>
  </div>
</div>

<?php if (empty($completed)): ?>
  <div class="empty-state">
    <h3>No completed jobs yet</h3>
    <p class="text-muted">Completed bookings and payment statuses will be summarized here.</p>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr><th>Booking ID</th><th>Service</th><th>Service Date</th><th>Amount</th><th>Payment Method</th><th>Payment Status</th></tr>
        </thead>
        <tbody>
          <?php foreach ($completed as $row): ?>
            <tr>
              <td><a href="<?= e(url('worker/bookings/view.php?id=' . (int)$row['id'])) ?>" class="text-primary fw-600"><?= e($row['booking_code']) ?></a></td>
              <td class="small"><?= e($row['subcategory_name']) ?></td>
              <td class="small"><?= e(format_date($row['booking_date'])) ?></td>
              <td><strong><?= e(format_currency($row['total_amount'])) ?></strong></td>
              <td class="small"><?= e($row['payment_method']) ?></td>
              <td><span class="badge <?= e(status_badge_class($row['payment_status'] ?? 'Pending')) ?>"><?= e($row['payment_status'] ?? 'Pending') ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
