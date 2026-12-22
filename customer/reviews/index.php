<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$preBookingId = (int)($_GET['booking_id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $message = trim($_POST['review_message'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please select a star rating between 1 and 5.';
    }
    if (mb_strlen($message) < 8) {
        $errors[] = 'Please write at least 8 characters in your review.';
    }

    // Verify booking belongs to customer and is Completed
    $bStmt = $pdo->prepare(
        "SELECT b.id, b.booking_code, b.subcategory_id, wa.worker_id
         FROM bookings b
         LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
         WHERE b.id = ? AND b.customer_id = ? AND b.status = 'Completed'
         LIMIT 1"
    );
    $bStmt->execute([$bookingId, $cid]);
    $eligibleBooking = $bStmt->fetch();

    if (!$eligibleBooking) {
        $errors[] = 'Reviews can only be submitted for your completed bookings.';
    } else {
        $dup = $pdo->prepare('SELECT id FROM reviews WHERE booking_id = ?');
        $dup->execute([$bookingId]);
        if ($dup->fetchColumn()) {
            $errors[] = 'You have already submitted a review for this booking.';
        }
    }

    if (empty($errors)) {
        $ins = $pdo->prepare(
            'INSERT INTO reviews (booking_id, customer_id, subcategory_id, worker_id, rating, review_message, status)
             VALUES (?, ?, ?, ?, ?, ?, "approved")'
        );
        $ins->execute([
            $bookingId,
            $cid,
            $eligibleBooking['subcategory_id'],
            $eligibleBooking['worker_id'] ?: null,
            $rating,
            $message,
        ]);
        log_activity($pdo, $cid, 'customer', 'Review Submitted', 'Customer submitted ' . $rating . '-star review for ' . $eligibleBooking['booking_code']);
        set_flash('success', 'Thank you! Your review has been published.');
        redirect('customer/reviews/index.php');
    }
}

// Completed bookings without a review yet
$pendingRevStmt = $pdo->prepare(
    "SELECT b.id, b.booking_code, b.booking_date, s.name AS subcategory_name
     FROM bookings b
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN reviews r ON r.booking_id = b.id
     WHERE b.customer_id = ? AND b.status = 'Completed' AND r.id IS NULL
     ORDER BY b.booking_date DESC"
);
$pendingRevStmt->execute([$cid]);
$eligibleBookings = $pendingRevStmt->fetchAll();

// Customer's past reviews
$myRevStmt = $pdo->prepare(
    "SELECT r.*, b.booking_code, s.name AS subcategory_name, u.full_name AS worker_name
     FROM reviews r
     INNER JOIN bookings b ON b.id = r.booking_id
     INNER JOIN service_subcategories s ON s.id = r.subcategory_id
     LEFT JOIN users u ON u.id = r.worker_id
     WHERE r.customer_id = ?
     ORDER BY r.created_at DESC"
);
$myRevStmt->execute([$cid]);
$myReviews = $myRevStmt->fetchAll();

$portalTitle = 'Reviews & Ratings – TRUECARE';
$portalHeading = 'Reviews & Ratings';
$portalSection = 'reviews';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <ul style="margin:0;padding-left:1.2rem;">
      <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="grid-2" style="align-items:start;">
  <div class="card card-body">
    <h3>Submit a Service Review</h3>
    <?php if (empty($eligibleBookings)): ?>
      <p class="small text-muted">You have no completed bookings awaiting a review. Once a booking is marked Completed, you can rate it here.</p>
    <?php else: ?>
      <form method="post" data-loading>
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Select Completed Booking *</label>
          <select name="booking_id" class="form-select" required>
            <?php foreach ($eligibleBookings as $eb): ?>
              <option value="<?= (int)$eb['id'] ?>" <?= $preBookingId === (int)$eb['id'] ? 'selected' : '' ?>>
                <?= e($eb['booking_code']) ?> – <?= e($eb['subcategory_name']) ?> (<?= e(format_date($eb['booking_date'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Star Rating *</label>
          <select name="rating" class="form-select" required>
            <option value="5">5 Stars – Exceptional</option>
            <option value="4">4 Stars – Very Good</option>
            <option value="3">3 Stars – Satisfactory</option>
            <option value="2">2 Stars – Needs Improvement</option>
            <option value="1">1 Star – Poor</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Your Review *</label>
          <textarea name="review_message" class="form-control" required placeholder="Tell us about punctuality, cleaning quality, and professionalism..."></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Submit Review</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="card card-body">
    <h3>My Submitted Reviews (<?= count($myReviews) ?>)</h3>
    <?php if (empty($myReviews)): ?>
      <p class="small text-muted">You haven't submitted any reviews yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:1rem;">
        <?php foreach ($myReviews as $rev): ?>
          <div style="padding-bottom:1rem;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong><?= e($rev['subcategory_name']) ?></strong>
              <?= render_stars((int)$rev['rating']) ?>
            </div>
            <div class="xs text-muted"><?= e($rev['booking_code']) ?><?= $rev['worker_name'] ? ' &bull; Worker: ' . e($rev['worker_name']) : '' ?> &bull; <?= e(format_date($rev['created_at'])) ?></div>
            <p class="small" style="margin:0.45rem 0 0;">"<?= e($rev['review_message']) ?>"</p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
