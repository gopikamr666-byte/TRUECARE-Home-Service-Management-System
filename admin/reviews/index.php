<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $rid = (int)($_POST['review_id'] ?? 0);
    if (isset($_POST['toggle_review'])) {
        $newStatus = $_POST['new_status'] === 'approved' ? 'approved' : 'hidden';
        $pdo->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$newStatus, $rid]);
        log_activity($pdo, (int)$portalUser['id'], 'admin', 'Review Moderated', 'Review #' . $rid . ' marked ' . $newStatus);
        set_flash('success', 'Review visibility updated.');
    } elseif (isset($_POST['delete_review'])) {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$rid]);
        log_activity($pdo, (int)$portalUser['id'], 'admin', 'Review Deleted', 'Deleted review #' . $rid);
        set_flash('success', 'Review deleted.');
    }
    redirect('admin/reviews/index.php');
}

$reviews = $pdo->query(
    "SELECT r.*, b.booking_code, cu.full_name AS customer_name, wu.full_name AS worker_name, s.name AS subcategory_name
     FROM reviews r
     INNER JOIN bookings b ON b.id = r.booking_id
     INNER JOIN users cu ON cu.id = r.customer_id
     INNER JOIN service_subcategories s ON s.id = r.subcategory_id
     LEFT JOIN users wu ON wu.id = r.worker_id
     ORDER BY r.created_at DESC"
)->fetchAll();

$portalTitle = 'Review Management – TRUECARE Admin';
$portalHeading = 'Customer Reviews & Feedback';
$portalSection = 'reviews';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (empty($reviews)): ?>
  <div class="empty-state"><h3>No customer reviews submitted yet</h3></div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Customer &amp; Booking</th><th>Service &amp; Worker</th><th>Rating</th><th>Feedback</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($reviews as $r): ?>
            <tr>
              <td class="small"><strong><?= e($r['customer_name']) ?></strong><br><span class="xs text-muted"><?= e($r['booking_code']) ?> &bull; <?= e(format_date($r['created_at'])) ?></span></td>
              <td class="small"><?= e($r['subcategory_name']) ?><br><span class="xs text-muted"><?= $r['worker_name'] ? 'Worker: ' . e($r['worker_name']) : '—' ?></span></td>
              <td><?= render_stars((int)$r['rating']) ?></td>
              <td class="small" style="max-width:320px;"><?= e($r['review_message']) ?></td>
              <td><span class="badge <?= e(status_badge_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
              <td>
                <div style="display:flex;gap:0.35rem;">
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="new_status" value="<?= $r['status'] === 'approved' ? 'hidden' : 'approved' ?>">
                    <button type="submit" name="toggle_review" value="1" class="btn btn-outline btn-sm">
                      <?= $r['status'] === 'approved' ? 'Hide' : 'Approve' ?>
                    </button>
                  </form>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                    <button type="submit" name="delete_review" value="1" class="btn btn-danger btn-sm" data-confirm="Permanently delete this review?">Delete</button>
                  </form>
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
