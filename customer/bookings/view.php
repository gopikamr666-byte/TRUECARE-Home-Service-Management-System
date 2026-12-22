<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('customer/bookings/index.php');

$stmt = $pdo->prepare(
    "SELECT b.*, c.name AS category_name, s.name AS subcategory_name, s.estimated_duration, s.short_description,
            p.id AS payment_id, p.payment_method, p.payment_status, p.transaction_id, p.payment_date,
            inv.id AS invoice_id, inv.invoice_number,
            wa.assignment_status, u.full_name AS worker_name, u.phone AS worker_phone,
            r.id AS review_id, r.rating AS review_rating, r.review_message
     FROM bookings b
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN payments p ON p.booking_id = b.id
     LEFT JOIN invoices inv ON inv.booking_id = b.id
     LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
     LEFT JOIN users u ON u.id = wa.worker_id
     LEFT JOIN reviews r ON r.booking_id = b.id
     WHERE b.id = ? AND b.customer_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $cid]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Booking not found or access denied.');
    redirect('customer/bookings/index.php');
}

// Handle Customer Cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    require_csrf();
    $reason = trim($_POST['cancellation_reason'] ?? 'Cancelled by customer');

    if (!in_array($booking['status'], ['Pending', 'Confirmed', 'Worker Assigned'], true)) {
        set_flash('error', 'This booking can no longer be cancelled because service is already ' . $booking['status'] . '.');
        redirect('customer/bookings/view.php?id=' . $id);
    }

    $pdo->beginTransaction();
    $pdo->prepare('UPDATE bookings SET status = "Cancelled", cancellation_reason = ?, cancelled_by = "customer" WHERE id = ? AND customer_id = ?')
        ->execute([$reason, $id, $cid]);
    $pdo->prepare('UPDATE worker_assignments SET is_current = 0 WHERE booking_id = ?')->execute([$id]);
    add_notification($pdo, $cid, 'Booking Cancelled', 'Booking ' . $booking['booking_code'] . ' has been cancelled.', 'booking', 'customer/bookings/view.php?id=' . $id);
    log_activity($pdo, $cid, 'customer', 'Booking Cancelled', 'Customer cancelled booking ' . $booking['booking_code']);
    $pdo->commit();

    set_flash('success', 'Booking ' . $booking['booking_code'] . ' has been cancelled.');
    redirect('customer/bookings/view.php?id=' . $id);
}

$portalTitle = 'Booking ' . $booking['booking_code'] . ' – TRUECARE';
$portalHeading = 'Booking Details: ' . $booking['booking_code'];
$portalSection = 'bookings';
require_once __DIR__ . '/../../includes/portal_header.php';

$flow = ['Pending', 'Confirmed', 'Worker Assigned', 'In Progress', 'Completed'];
$currentIdx = array_search($booking['status'], $flow, true);
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.25rem;">
  <div>
    <span class="badge <?= e(status_badge_class($booking['status'])) ?>"><?= e($booking['status']) ?></span>
    <span class="small text-muted" style="margin-left:0.5rem;">Placed <?= e(format_datetime($booking['created_at'])) ?></span>
  </div>
  <div style="display:flex;gap:0.5rem;">
    <?php if ($booking['invoice_id']): ?>
      <a href="<?= e(url('customer/invoices/view.php?id=' . (int)$booking['invoice_id'])) ?>" class="btn btn-primary btn-sm">View / Download Invoice</a>
    <?php endif; ?>
    <a href="<?= e(url('customer/bookings/index.php')) ?>" class="btn btn-secondary btn-sm">&larr; My Bookings</a>
  </div>
</div>

<?php if ($booking['status'] !== 'Cancelled'): ?>
  <div class="card card-body" style="margin-bottom:1.25rem;">
    <h4 style="margin-bottom:0.85rem;">Live Booking Status Tracker</h4>
    <div class="stepper" style="margin-bottom:0;">
      <?php foreach ($flow as $idx => $step): ?>
        <span class="step-pill <?= ($currentIdx !== false && $idx <= $currentIdx) ? 'active' : '' ?>">
          <?= ($idx + 1) . '. ' . e($step) ?>
        </span>
      <?php endforeach; ?>
    </div>
  </div>
<?php else: ?>
  <div class="alert alert-error">
    <span><strong>Cancelled</strong><?= $booking['cancellation_reason'] ? ': ' . e($booking['cancellation_reason']) : '' ?></span>
  </div>
<?php endif; ?>

<div class="grid-2" style="align-items:start;">
  <div class="card card-body">
    <h3>Service &amp; Schedule</h3>
    <div style="display:grid;gap:0.7rem;" class="small">
      <div><span class="text-muted">Main Category:</span> <strong><?= e($booking['category_name']) ?></strong></div>
      <div><span class="text-muted">Subcategory:</span> <strong><?= e($booking['subcategory_name']) ?></strong></div>
      <div><span class="text-muted">Date:</span> <strong><?= e(format_date($booking['booking_date'])) ?></strong></div>
      <div><span class="text-muted">Time Slot:</span> <strong><?= e($booking['booking_time']) ?></strong></div>
      <div><span class="text-muted">Duration:</span> <strong><?= e($booking['estimated_duration']) ?></strong></div>
      <div><span class="text-muted">Service Address:</span><br><strong><?= e($booking['service_address']) ?>, <?= e($booking['city']) ?> – <?= e($booking['postal_code']) ?></strong></div>
      <div><span class="text-muted">Contact:</span> <strong><?= e($booking['contact_name']) ?> (<?= e($booking['contact_phone']) ?>)</strong></div>
      <?php if ($booking['additional_instructions']): ?>
        <div><span class="text-muted">Instructions:</span><br><?= nl2br(e($booking['additional_instructions'])) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:grid;gap:1.25rem;">
    <div class="card card-body">
      <h3>Assigned Worker &amp; Payment</h3>
      <div style="display:grid;gap:0.7rem;" class="small">
        <div>
          <span class="text-muted">Assigned Worker:</span>
          <strong><?= $booking['worker_name'] ? e($booking['worker_name']) . ' (' . e($booking['worker_phone']) . ')' : 'Pending assignment' ?></strong>
        </div>
        <div><span class="text-muted">Base Price:</span> <strong><?= e(format_currency($booking['service_price'])) ?></strong></div>
        <div><span class="text-muted">Additional Charges:</span> <strong><?= e(format_currency($booking['additional_charges'])) ?></strong></div>
        <div><span class="text-muted">Total Amount:</span> <strong class="text-primary" style="font-size:1.1rem;"><?= e(format_currency($booking['total_amount'])) ?></strong></div>
        <div><span class="text-muted">Payment Method:</span> <strong><?= e($booking['payment_method'] ?? 'Pay After Service') ?></strong></div>
        <div>
          <span class="text-muted">Payment Status:</span>
          <span class="badge <?= e(status_badge_class($booking['payment_status'] ?? 'Pending')) ?>"><?= e($booking['payment_status'] ?? 'Pending') ?></span>
        </div>
      </div>
    </div>

    <?php if (in_array($booking['status'], ['Pending', 'Confirmed', 'Worker Assigned'], true)): ?>
      <div class="card card-body">
        <h4>Need to Cancel?</h4>
        <form method="post">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">Reason (optional)</label>
            <input type="text" name="cancellation_reason" class="form-control" placeholder="e.g., Rescheduling plans">
          </div>
          <button type="submit" name="cancel_booking" value="1" class="btn btn-danger btn-sm"
                  data-confirm="Cancel booking <?= e($booking['booking_code']) ?>? This action cannot be undone.">
            Cancel Booking
          </button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($booking['status'] === 'Completed'): ?>
      <div class="card card-body">
        <h4>Service Feedback</h4>
        <?php if ($booking['review_id']): ?>
          <div><?= render_stars((int)$booking['review_rating']) ?></div>
          <p class="small" style="margin-top:0.5rem;">"<?= e($booking['review_message']) ?>"</p>
        <?php else: ?>
          <p class="small text-muted">How was your cleaning experience? Share your rating and review.</p>
          <a href="<?= e(url('customer/reviews/index.php?booking_id=' . (int)$booking['id'])) ?>" class="btn btn-primary btn-sm">Write a Review</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
