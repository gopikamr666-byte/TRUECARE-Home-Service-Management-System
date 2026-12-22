<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

$bookingId = (int)($_GET['id'] ?? 0);
if ($bookingId <= 0) redirect('worker/bookings/index.php');

$stmt = $pdo->prepare(
    "SELECT b.*, wa.id AS assignment_id, wa.assignment_status, wa.notes AS admin_notes,
            c.name AS category_name, s.name AS subcategory_name, s.estimated_duration, s.inclusions,
            p.payment_method, p.payment_status
     FROM bookings b
     INNER JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1 AND wa.worker_id = ?
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.id = ?
     LIMIT 1"
);
$stmt->execute([$wid, $bookingId]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('error', 'Assigned booking not found or access denied.');
    redirect('worker/bookings/index.php');
}

// Worker permitted workflow updates: Worker Assigned -> In Progress -> Completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    require_csrf();
    $newStatus = $_POST['new_status'];

    if ($job['assignment_status'] === 'Pending') {
        set_flash('error', 'Please accept the assignment before updating job status.');
        redirect('worker/assignments/index.php');
    }

    $validTransition =
        ($job['status'] === 'Worker Assigned' && $newStatus === 'In Progress') ||
        ($job['status'] === 'In Progress' && $newStatus === 'Completed');

    if (!$validTransition) {
        set_flash('error', 'Invalid status transition from ' . $job['status'] . ' to ' . $newStatus . '.');
        redirect('worker/bookings/view.php?id=' . $bookingId);
    }

    $pdo->beginTransaction();
    $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$newStatus, $bookingId]);
    if ($newStatus === 'Completed') {
        $pdo->prepare("UPDATE worker_assignments SET assignment_status = 'Completed', completed_at = NOW() WHERE id = ?")
            ->execute([$job['assignment_id']]);
        ensure_invoice_for_booking($pdo, $bookingId);
    }

    add_notification(
        $pdo,
        (int)$job['customer_id'],
        'Service ' . $newStatus . ': ' . $job['booking_code'],
        'Your booking for ' . $job['subcategory_name'] . ' is now ' . $newStatus . '.',
        'booking',
        'customer/bookings/view.php?id=' . $bookingId
    );
    log_activity($pdo, $wid, 'worker', 'Job Status Updated', $portalUser['full_name'] . ' updated ' . $job['booking_code'] . ' to ' . $newStatus);
    $pdo->commit();

    set_flash('success', 'Booking status updated to ' . $newStatus . '.');
    redirect('worker/bookings/view.php?id=' . $bookingId);
}

$portalTitle = 'Job ' . $job['booking_code'] . ' – TRUECARE';
$portalHeading = 'Job Details: ' . $job['booking_code'];
$portalSection = 'bookings';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
  <span class="badge <?= e(status_badge_class($job['status'])) ?>"><?= e($job['status']) ?></span>
  <a href="<?= e(url('worker/bookings/index.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to My Jobs</a>
</div>

<div class="grid-2" style="align-items:start;">
  <div class="card card-body">
    <h3>Customer &amp; Service Details</h3>
    <div style="display:grid;gap:0.7rem;" class="small">
      <div><span class="text-muted">Category:</span> <strong><?= e($job['category_name']) ?></strong></div>
      <div><span class="text-muted">Subcategory:</span> <strong><?= e($job['subcategory_name']) ?></strong></div>
      <div><span class="text-muted">Date &amp; Slot:</span> <strong><?= e(format_date($job['booking_date'])) ?> (<?= e($job['booking_time']) ?>)</strong></div>
      <div><span class="text-muted">Estimated Duration:</span> <strong><?= e($job['estimated_duration']) ?></strong></div>
      <div><span class="text-muted">Customer:</span> <strong><?= e($job['contact_name']) ?> &bull; <?= e($job['contact_phone']) ?></strong></div>
      <div><span class="text-muted">Service Address:</span><br><strong><?= e($job['service_address']) ?>, <?= e($job['city']) ?> – <?= e($job['postal_code']) ?></strong></div>
      <?php if ($job['additional_instructions']): ?>
        <div><span class="text-muted">Customer Instructions:</span><br><?= nl2br(e($job['additional_instructions'])) ?></div>
      <?php endif; ?>
      <?php if ($job['admin_notes']): ?>
        <div><span class="text-muted">Admin Notes:</span><br><?= e($job['admin_notes']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:grid;gap:1.25rem;">
    <div class="card card-body">
      <h3>Workflow Actions</h3>
      <?php if ($job['assignment_status'] === 'Pending'): ?>
        <p class="small text-muted">Accept this assignment first before starting work.</p>
        <a href="<?= e(url('worker/assignments/index.php')) ?>" class="btn btn-primary btn-sm">Go to Pending Assignments</a>
      <?php elseif ($job['status'] === 'Worker Assigned'): ?>
        <p class="small text-muted">Arrived at customer location? Mark this service as In Progress.</p>
        <form method="post">
          <?= csrf_field() ?>
          <button type="submit" name="new_status" value="In Progress" class="btn btn-primary">Start Service (Mark In Progress)</button>
        </form>
      <?php elseif ($job['status'] === 'In Progress'): ?>
        <p class="small text-muted">Finished cleaning checklist? Mark the job Completed to generate the customer's invoice.</p>
        <form method="post">
          <?= csrf_field() ?>
          <button type="submit" name="new_status" value="Completed" class="btn btn-success"
                  data-confirm="Confirm all cleaning tasks are finished and mark <?= e($job['booking_code']) ?> Completed?">
            Complete Service
          </button>
        </form>
      <?php else: ?>
        <p class="small text-muted">This booking is currently <strong><?= e($job['status']) ?></strong>. No further worker status updates are needed.</p>
      <?php endif; ?>

      <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--border);" class="small">
        <div><span class="text-muted">Service Amount:</span> <strong><?= e(format_currency($job['total_amount'])) ?></strong></div>
        <div><span class="text-muted">Payment:</span> <?= e($job['payment_method']) ?> (<span class="badge <?= e(status_badge_class($job['payment_status'])) ?>"><?= e($job['payment_status']) ?></span>)</div>
      </div>
    </div>

    <div class="card card-body">
      <h4>Service Checklist (Inclusions)</h4>
      <ul style="padding-left:1.2rem;margin:0;color:var(--slate-600);" class="small">
        <?php foreach (parse_lines($job['inclusions']) as $inc): ?>
          <li style="margin-bottom:0.35rem;"><?= e($inc) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
