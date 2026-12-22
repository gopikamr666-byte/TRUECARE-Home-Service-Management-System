<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('admin/bookings/index.php');

$stmt = $pdo->prepare(
    "SELECT b.*, c.name AS category_name, s.name AS subcategory_name, s.estimated_duration,
            cu.full_name AS customer_name, cu.email AS customer_email, cu.phone AS customer_phone,
            p.id AS payment_id, p.payment_method, p.payment_status, p.transaction_id,
            inv.id AS invoice_id, inv.invoice_number,
            wa.id AS assignment_id, wa.worker_id, wa.assignment_status,
            wu.full_name AS worker_name, wu.phone AS worker_phone
     FROM bookings b
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     INNER JOIN users cu ON cu.id = b.customer_id
     LEFT JOIN payments p ON p.booking_id = b.id
     LEFT JOIN invoices inv ON inv.booking_id = b.id
     LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
     LEFT JOIN users wu ON wu.id = wa.worker_id
     WHERE b.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Booking not found.');
    redirect('admin/bookings/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'confirm_booking') {
        if ($booking['status'] === 'Pending') {
            $pdo->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ?")->execute([$id]);
            add_notification($pdo, (int)$booking['customer_id'], 'Booking Confirmed: ' . $booking['booking_code'], 'Your booking has been confirmed by TrueCare.', 'booking', 'customer/bookings/view.php?id=' . $id);
            log_activity($pdo, (int)$portalUser['id'], 'admin', 'Booking Confirmed', 'Confirmed booking ' . $booking['booking_code']);
            set_flash('success', 'Booking confirmed.');
        }
        redirect('admin/bookings/view.php?id=' . $id);
    } elseif ($action === 'assign_worker') {
        $workerId = (int)($_POST['worker_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if (in_array($booking['status'], ['Completed', 'Cancelled'], true)) {
            set_flash('error', 'Cannot assign a worker to a Completed or Cancelled booking.');
            redirect('admin/bookings/view.php?id=' . $id);
        }

        // Verify worker is active and not unavailable
        $wStmt = $pdo->prepare(
            "SELECT u.id, u.full_name, wp.availability_status
             FROM users u INNER JOIN worker_profiles wp ON wp.user_id = u.id
             WHERE u.id = ? AND u.role = 'worker' AND u.status = 'active' LIMIT 1"
        );
        $wStmt->execute([$workerId]);
        $workerRow = $wStmt->fetch();

        if (!$workerRow) {
            set_flash('error', 'Selected worker is invalid or inactive.');
            redirect('admin/bookings/view.php?id=' . $id);
        }
        if ($workerRow['availability_status'] === 'unavailable') {
            set_flash('error', $workerRow['full_name'] . ' is currently marked Unavailable.');
            redirect('admin/bookings/view.php?id=' . $id);
        }

        // Conflict prevention!
        if (check_worker_conflict($pdo, $workerId, $booking['booking_date'], (int)$booking['time_slot_id'], $id)) {
            set_flash('error', 'Scheduling conflict! ' . $workerRow['full_name'] . ' is already assigned to another booking on ' . format_date($booking['booking_date']) . ' (' . $booking['booking_time'] . ').');
            redirect('admin/bookings/view.php?id=' . $id);
        }

        $pdo->beginTransaction();
        // Mark any previous assignment as Reassigned
        $pdo->prepare("UPDATE worker_assignments SET is_current = 0, assignment_status = IF(assignment_status IN ('Pending','Accepted'), 'Reassigned', assignment_status) WHERE booking_id = ? AND is_current = 1")
            ->execute([$id]);

        $pdo->prepare(
            "INSERT INTO worker_assignments (booking_id, worker_id, assigned_by, assignment_status, is_current, notes)
             VALUES (?, ?, ?, 'Pending', 1, ?)"
        )->execute([$id, $workerId, (int)$portalUser['id'], $notes]);

        $pdo->prepare("UPDATE bookings SET status = 'Worker Assigned' WHERE id = ?")->execute([$id]);

        add_notification($pdo, $workerId, 'New Assignment: ' . $booking['booking_code'], 'You have been assigned to ' . $booking['subcategory_name'] . ' on ' . format_date($booking['booking_date']) . ' (' . $booking['booking_time'] . ').', 'assignment', 'worker/assignments/index.php');
        add_notification($pdo, (int)$booking['customer_id'], 'Specialist Assigned', $workerRow['full_name'] . ' has been assigned to your booking ' . $booking['booking_code'] . '.', 'assignment', 'customer/bookings/view.php?id=' . $id);
        log_activity($pdo, (int)$portalUser['id'], 'admin', 'Worker Assigned', 'Assigned ' . $workerRow['full_name'] . ' to ' . $booking['booking_code']);
        $pdo->commit();

        set_flash('success', $workerRow['full_name'] . ' assigned to booking ' . $booking['booking_code'] . '.');
        redirect('admin/bookings/view.php?id=' . $id);
    } elseif ($action === 'update_status') {
        $newStatus = $_POST['status'] ?? $booking['status'];
        $addCharges = max(0.0, (float)($_POST['additional_charges'] ?? $booking['additional_charges']));
        $cancelReason = trim($_POST['cancellation_reason'] ?? '');
        $newTotal = (float)$booking['service_price'] + $addCharges;

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE bookings SET status = ?, additional_charges = ?, total_amount = ?, cancellation_reason = ?, cancelled_by = ? WHERE id = ?')
            ->execute([
                $newStatus,
                $addCharges,
                $newTotal,
                $newStatus === 'Cancelled' ? ($cancelReason ?: 'Cancelled by administrator') : $booking['cancellation_reason'],
                $newStatus === 'Cancelled' ? 'admin' : $booking['cancelled_by'],
                $id
            ]);
        $pdo->prepare('UPDATE payments SET amount = ? WHERE booking_id = ?')->execute([$newTotal, $id]);

        if ($newStatus === 'Completed') {
            $pdo->prepare("UPDATE worker_assignments SET assignment_status = 'Completed', completed_at = COALESCE(completed_at, NOW()) WHERE booking_id = ? AND is_current = 1")->execute([$id]);
            ensure_invoice_for_booking($pdo, $id);
        } elseif ($newStatus === 'Cancelled') {
            $pdo->prepare('UPDATE worker_assignments SET is_current = 0 WHERE booking_id = ?')->execute([$id]);
        }

        add_notification($pdo, (int)$booking['customer_id'], 'Booking Status Updated', 'Booking ' . $booking['booking_code'] . ' status is now ' . $newStatus . '.', 'booking', 'customer/bookings/view.php?id=' . $id);
        log_activity($pdo, (int)$portalUser['id'], 'admin', 'Booking Updated', 'Updated ' . $booking['booking_code'] . ' to ' . $newStatus);
        $pdo->commit();

        set_flash('success', 'Booking status and totals updated.');
        redirect('admin/bookings/view.php?id=' . $id);
    }
}

// Fetch all active workers with availability, skills, contact info & conflict indicator for this slot
$workers = $pdo->query(
    "SELECT u.id, u.full_name, u.phone, u.email, wp.skills, wp.availability_status,
            COUNT(CASE WHEN wa.is_current = 1 AND b.status IN ('Worker Assigned','In Progress') THEN 1 END) AS active_bookings
     FROM users u
     INNER JOIN worker_profiles wp ON wp.user_id = u.id
     LEFT JOIN worker_assignments wa ON wa.worker_id = u.id
     LEFT JOIN bookings b ON b.id = wa.booking_id
     WHERE u.role = 'worker' AND u.status = 'active'
     GROUP BY u.id
     ORDER BY wp.availability_status ASC, u.full_name ASC"
)->fetchAll();

// Assignment history for this booking
$histStmt = $pdo->prepare(
    "SELECT wa.*, u.full_name AS worker_name
     FROM worker_assignments wa
     INNER JOIN users u ON u.id = wa.worker_id
     WHERE wa.booking_id = ?
     ORDER BY wa.assigned_at DESC"
);
$histStmt->execute([$id]);
$assignHistory = $histStmt->fetchAll();

$portalTitle = 'Manage Booking ' . $booking['booking_code'] . ' – TRUECARE Admin';
$portalHeading = 'Booking #' . $booking['booking_code'];
$portalSection = 'bookings';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1.25rem;">
  <div style="display:flex;align-items:center;gap:0.65rem;">
    <span class="badge <?= e(status_badge_class($booking['status'])) ?>"><?= e($booking['status']) ?></span>
    <span class="small text-muted">Created <?= e(format_datetime($booking['created_at'])) ?></span>
  </div>
  <div style="display:flex;gap:0.5rem;">
    <?php if ($booking['status'] === 'Pending'): ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="confirm_booking">
        <button type="submit" class="btn btn-success btn-sm">Confirm Booking</button>
      </form>
    <?php endif; ?>
    <?php if ($booking['invoice_id']): ?>
      <a href="<?= e(url('admin/invoices/view.php?id=' . (int)$booking['invoice_id'])) ?>" class="btn btn-outline btn-sm">View Invoice</a>
    <?php endif; ?>
    <a href="<?= e(url('admin/bookings/index.php')) ?>" class="btn btn-secondary btn-sm">&larr; All Bookings</a>
  </div>
</div>

<div class="grid-2" style="align-items:start;margin-bottom:1.5rem;">
  <div class="card card-body">
    <h3>Booking &amp; Customer Information</h3>
    <div style="display:grid;gap:0.65rem;" class="small">
      <div><span class="text-muted">Customer:</span> <strong><?= e($booking['customer_name']) ?></strong> (<?= e($booking['customer_phone']) ?>)</div>
      <div><span class="text-muted">Category:</span> <strong><?= e($booking['category_name']) ?></strong></div>
      <div><span class="text-muted">Subcategory:</span> <strong><?= e($booking['subcategory_name']) ?></strong> (<?= e($booking['estimated_duration']) ?>)</div>
      <div><span class="text-muted">Date &amp; Time:</span> <strong><?= e(format_date($booking['booking_date'])) ?> &bull; <?= e($booking['booking_time']) ?></strong></div>
      <div><span class="text-muted">Service Address:</span><br><strong><?= e($booking['service_address']) ?>, <?= e($booking['city']) ?> – <?= e($booking['postal_code']) ?></strong></div>
      <div><span class="text-muted">Contact on Site:</span> <?= e($booking['contact_name']) ?> &bull; <?= e($booking['contact_phone']) ?> &bull; <?= e($booking['contact_email']) ?></div>
      <?php if ($booking['additional_instructions']): ?>
        <div><span class="text-muted">Instructions:</span> <?= e($booking['additional_instructions']) ?></div>
      <?php endif; ?>
      <div><span class="text-muted">Payment:</span> <?= e($booking['payment_method']) ?> (<span class="badge <?= e(status_badge_class($booking['payment_status'] ?? 'Pending')) ?>"><?= e($booking['payment_status'] ?? 'Pending') ?></span>)</div>
    </div>
  </div>

  <div class="card card-body">
    <h3>Update Status &amp; Charges</h3>
    <form method="post" data-loading>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_status">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Booking Status</label>
          <select name="status" class="form-select">
            <?php foreach (['Pending','Confirmed','Worker Assigned','In Progress','Completed','Cancelled'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $booking['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Additional Charges (<?= CURRENCY_SYMBOL ?>)</label>
          <input type="number" step="0.01" min="0" name="additional_charges" class="form-control" value="<?= e($booking['additional_charges']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Cancellation Reason (if Cancelling)</label>
        <input type="text" name="cancellation_reason" class="form-control" value="<?= e($booking['cancellation_reason']) ?>">
      </div>
      <div class="small" style="margin-bottom:1rem;">
        Base Price: <strong><?= e(format_currency($booking['service_price'])) ?></strong> &bull;
        Current Total: <strong class="text-primary"><?= e(format_currency($booking['total_amount'])) ?></strong>
      </div>
      <button type="submit" class="btn btn-primary">Save Booking Update</button>
    </form>
  </div>
</div>

<?php if (!in_array($booking['status'], ['Completed', 'Cancelled'], true)): ?>
  <div class="card card-body" style="margin-bottom:1.5rem;">
    <h3>Assign / Reassign Worker (Conflict-Checked)</h3>
    <p class="small text-muted">
      Current Worker: <strong><?= $booking['worker_name'] ? e($booking['worker_name']) . ' (' . e($booking['assignment_status']) . ')' : 'None assigned' ?></strong>.
      Workers with overlapping bookings on <strong><?= e(format_date($booking['booking_date'])) ?> (<?= e($booking['booking_time']) ?>)</strong> are automatically blocked.
    </p>

    <form method="post" data-loading>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="assign_worker">
      <div class="table-responsive" style="margin-bottom:1rem;">
        <table class="data-table">
          <thead>
            <tr><th>Select</th><th>Worker &amp; Contact</th><th>Skills</th><th>Availability</th><th>Active Jobs</th><th>Slot Conflict Check</th></tr>
          </thead>
          <tbody>
            <?php foreach ($workers as $w):
              $hasConflict = check_worker_conflict($pdo, (int)$w['id'], $booking['booking_date'], (int)$booking['time_slot_id'], $id);
              $disabled = ($w['availability_status'] === 'unavailable') || $hasConflict;
            ?>
              <tr>
                <td>
                  <input type="radio" name="worker_id" value="<?= (int)$w['id'] ?>" <?= $disabled ? 'disabled' : '' ?>
                         <?= ((int)$booking['worker_id'] === (int)$w['id'] && !$disabled) ? 'checked' : '' ?> required>
                </td>
                <td class="small"><strong><?= e($w['full_name']) ?></strong><br><span class="xs text-muted"><?= e($w['phone']) ?> &bull; <?= e($w['email']) ?></span></td>
                <td class="small"><?= e($w['skills']) ?></td>
                <td><span class="badge <?= e(status_badge_class($w['availability_status'])) ?>"><?= e($w['availability_status']) ?></span></td>
                <td><?= (int)$w['active_bookings'] ?></td>
                <td>
                  <?php if ($hasConflict): ?>
                    <span class="badge badge-danger">Overlapping Slot Conflict</span>
                  <?php elseif ($w['availability_status'] === 'unavailable'): ?>
                    <span class="badge badge-secondary">Unavailable</span>
                  <?php else: ?>
                    <span class="badge badge-success">Available for Slot</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="form-group" style="max-width:480px;">
        <label class="form-label">Assignment Instructions / Equipment Note</label>
        <input type="text" name="notes" class="form-control" placeholder="e.g., Bring steam sanitizer / marble pads">
      </div>
      <button type="submit" class="btn btn-primary"><?= $booking['worker_id'] ? 'Reassign Selected Worker' : 'Assign Selected Worker' ?></button>
    </form>
  </div>
<?php endif; ?>

<?php if (!empty($assignHistory)): ?>
  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);"><h4 style="margin:0;">Assignment History</h4></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Worker</th><th>Status</th><th>Assigned At</th><th>Notes / Reason</th></tr></thead>
        <tbody>
          <?php foreach ($assignHistory as $ah): ?>
            <tr>
              <td class="fw-600"><?= e($ah['worker_name']) ?></td>
              <td><span class="badge <?= e(status_badge_class($ah['assignment_status'])) ?>"><?= e($ah['assignment_status']) ?></span></td>
              <td class="small"><?= e(format_datetime($ah['assigned_at'])) ?></td>
              <td class="small"><?= e($ah['rejection_reason'] ?: $ah['notes'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
