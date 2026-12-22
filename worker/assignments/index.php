<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $reason = trim($_POST['rejection_reason'] ?? '');

    $stmt = $pdo->prepare(
        "SELECT wa.*, b.booking_code, b.customer_id, b.booking_date, b.booking_time, s.name AS subcategory_name
         FROM worker_assignments wa
         INNER JOIN bookings b ON b.id = wa.booking_id
         INNER JOIN service_subcategories s ON s.id = b.subcategory_id
         WHERE wa.id = ? AND wa.worker_id = ? AND wa.is_current = 1 AND wa.assignment_status = 'Pending'
         LIMIT 1"
    );
    $stmt->execute([$assignmentId, $wid]);
    $asgn = $stmt->fetch();

    if (!$asgn) {
        set_flash('error', 'Assignment not found or already processed.');
        redirect('worker/assignments/index.php');
    }

    if ($decision === 'accept') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE worker_assignments SET assignment_status = 'Accepted', responded_at = NOW() WHERE id = ?")
            ->execute([$assignmentId]);
        $pdo->prepare("UPDATE bookings SET status = 'Worker Assigned' WHERE id = ? AND status IN ('Pending','Confirmed','Worker Assigned')")
            ->execute([$asgn['booking_id']]);

        add_notification($pdo, (int)$asgn['customer_id'], 'Worker Confirmed', $portalUser['full_name'] . ' accepted your booking ' . $asgn['booking_code'] . '.', 'assignment', 'customer/bookings/view.php?id=' . $asgn['booking_id']);
        log_activity($pdo, $wid, 'worker', 'Assignment Accepted', $portalUser['full_name'] . ' accepted booking ' . $asgn['booking_code']);
        $pdo->commit();

        set_flash('success', 'You accepted booking ' . $asgn['booking_code'] . '.');
        redirect('worker/bookings/view.php?id=' . (int)$asgn['booking_id']);
    } elseif ($decision === 'reject') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE worker_assignments SET assignment_status = 'Rejected', is_current = 0, rejection_reason = ?, responded_at = NOW() WHERE id = ?")
            ->execute([$reason ?: 'Worker unavailable for this time slot', $assignmentId]);
        $pdo->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ? AND status = 'Worker Assigned'")
            ->execute([$asgn['booking_id']]);

        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $aid) {
            add_notification($pdo, (int)$aid, 'Assignment Rejected: ' . $asgn['booking_code'], $portalUser['full_name'] . ' declined assignment. Please reassign.', 'assignment', 'admin/bookings/view.php?id=' . $asgn['booking_id']);
        }
        log_activity($pdo, $wid, 'worker', 'Assignment Rejected', $portalUser['full_name'] . ' rejected booking ' . $asgn['booking_code']);
        $pdo->commit();

        set_flash('warning', 'Assignment rejected. Administrator has been notified to reassign.');
        redirect('worker/assignments/index.php');
    }
}

$pendingStmt = $pdo->prepare(
    "SELECT wa.id AS assignment_id, wa.notes, wa.assigned_at,
            b.*, c.name AS category_name, s.name AS subcategory_name, s.estimated_duration
     FROM worker_assignments wa
     INNER JOIN bookings b ON b.id = wa.booking_id
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     WHERE wa.worker_id = ? AND wa.is_current = 1 AND wa.assignment_status = 'Pending' AND b.status != 'Cancelled'
     ORDER BY b.booking_date ASC"
);
$pendingStmt->execute([$wid]);
$pending = $pendingStmt->fetchAll();

$portalTitle = 'Pending Assignments – TRUECARE';
$portalHeading = 'Pending Job Assignments';
$portalSection = 'assignments';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (empty($pending)): ?>
  <div class="empty-state">
    <h3>No pending assignments</h3>
    <p class="text-muted">When an administrator assigns a new cleaning job to you, it will appear here for acceptance.</p>
    <a href="<?= e(url('worker/bookings/index.php')) ?>" class="btn btn-primary">View My Jobs</a>
  </div>
<?php else: ?>
  <div style="display:grid;gap:1.15rem;">
    <?php foreach ($pending as $item): ?>
      <div class="card card-body">
        <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:1rem;">
          <div>
            <span class="badge badge-primary"><?= e($item['category_name']) ?></span>
            <h3 style="margin:0.4rem 0 0.25rem;"><?= e($item['subcategory_name']) ?> <span class="small text-muted">(<?= e($item['booking_code']) ?>)</span></h3>
            <div class="small text-muted">
              <strong>Date:</strong> <?= e(format_date($item['booking_date'])) ?> &bull;
              <strong>Slot:</strong> <?= e($item['booking_time']) ?> &bull;
              <strong>Duration:</strong> <?= e($item['estimated_duration']) ?>
            </div>
            <div class="small" style="margin-top:0.5rem;">
              <strong>Customer:</strong> <?= e($item['contact_name']) ?> (<?= e($item['contact_phone']) ?>)<br>
              <strong>Address:</strong> <?= e($item['service_address']) ?>, <?= e($item['city']) ?> – <?= e($item['postal_code']) ?>
            </div>
            <?php if ($item['notes']): ?>
              <div class="small text-primary" style="margin-top:0.45rem;"><strong>Admin Note:</strong> <?= e($item['notes']) ?></div>
            <?php endif; ?>
          </div>

          <div style="min-width:250px;">
            <form method="post" style="display:grid;gap:0.6rem;">
              <?= csrf_field() ?>
              <input type="hidden" name="assignment_id" value="<?= (int)$item['assignment_id'] ?>">
              <button type="submit" name="decision" value="accept" class="btn btn-success">Accept Assignment</button>
              <input type="text" name="rejection_reason" class="form-control" placeholder="Reason if rejecting (optional)" style="font-size:0.85rem;padding:0.45rem 0.7rem;">
              <button type="submit" name="decision" value="reject" class="btn btn-danger btn-sm"
                      data-confirm="Decline assignment <?= e($item['booking_code']) ?>?">Reject Assignment</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
