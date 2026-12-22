<?php

require_once __DIR__ . '/includes/auth.php';
require_role('customer');

require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$slug = trim($_GET['slug'] ?? '');

if ($id > 0) {
    $stmt = $pdo->prepare(
        "SELECT s.*, c.name AS category_name, c.slug AS category_slug, c.status AS category_status
         FROM service_subcategories s
         INNER JOIN service_categories c ON c.id = s.category_id
         WHERE s.id = ? LIMIT 1"
    );
    $stmt->execute([$id]);
} elseif ($slug !== '') {
    $stmt = $pdo->prepare(
        "SELECT s.*, c.name AS category_name, c.slug AS category_slug, c.status AS category_status
         FROM service_subcategories s
         INNER JOIN service_categories c ON c.id = s.category_id
         WHERE s.slug = ? LIMIT 1"
    );
    $stmt->execute([$slug]);
} else {
    redirect('services.php');
}

$service = $stmt->fetch();
if (!$service || $service['status'] !== 'active' || $service['category_status'] !== 'active') {
    set_flash('error', 'The requested service is not available.');
    redirect('services.php');
}

// Check today & tomorrow availability
$slots = $pdo->query("SELECT * FROM booking_time_slots WHERE status = 'active' ORDER BY start_time ASC")->fetchAll();
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$openSlotsTomorrow = 0;
foreach ($slots as $slot) {
    $avail = check_slot_availability($pdo, $tomorrow, (int)$slot['id']);
    if ($avail['available']) {
        $openSlotsTomorrow++;
    }
}

// Approved reviews for this service
$revStmt = $pdo->prepare(
    "SELECT r.*, u.full_name AS customer_name, u.profile_image
     FROM reviews r
     INNER JOIN users u ON u.id = r.customer_id
     WHERE r.subcategory_id = ? AND r.status = 'approved'
     ORDER BY r.created_at DESC LIMIT 5"
);
$revStmt->execute([$service['id']]);
$serviceReviews = $revStmt->fetchAll();

$features = parse_lines($service['features']);
$benefits = parse_lines($service['benefits']);
$inclusions = parse_lines($service['inclusions']);
$exclusions = parse_lines($service['exclusions']);

$pageTitle = $service['name'] . ' – ' . $service['category_name'] . ' – TRUECARE';
$activeNav = 'services';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a> /
      <a href="<?= e(url('services.php')) ?>">Services</a> /
      <a href="<?= e(url('category-services.php?category=' . urlencode($service['category_slug']))) ?>"><?= e($service['category_name']) ?></a> /
      <span><?= e($service['name']) ?></span>
    </div>
    <h1><?= e($service['name']) ?></h1>
    <p><?= e($service['short_description']) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid-2" style="grid-template-columns:1.35fr 0.85fr;align-items:start;gap:2rem;">
      <div>
        <div class="card" style="margin-bottom:1.5rem;">
          <img src="<?= e(url($service['image'])) ?>" alt="<?= e($service['name']) ?>" style="width:100%;max-height:360px;object-fit:cover;">
          <div class="card-body">
            <span class="badge badge-primary" style="margin-bottom:0.75rem;"><?= e($service['category_name']) ?></span>
            <h2>Service Overview</h2>
            <p><?= nl2br(e($service['detailed_description'])) ?></p>
          </div>
        </div>

        <div class="grid-2" style="margin-bottom:1.5rem;">
          <div class="card card-body">
            <h4>Key Features</h4>
            <ul style="padding-left:1.2rem;margin:0;color:var(--slate-600);">
              <?php foreach ($features as $item): ?>
                <li style="margin-bottom:0.4rem;"><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="card card-body">
            <h4>Benefits</h4>
            <ul style="padding-left:1.2rem;margin:0;color:var(--slate-600);">
              <?php foreach ($benefits as $item): ?>
                <li style="margin-bottom:0.4rem;"><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>

        <div class="grid-2" style="margin-bottom:1.5rem;">
          <div class="card card-body" style="border-left:4px solid var(--success);">
            <h4>Service Inclusions</h4>
            <ul style="padding-left:1.2rem;margin:0;color:var(--slate-600);">
              <?php foreach ($inclusions as $item): ?>
                <li style="margin-bottom:0.4rem;"><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="card card-body" style="border-left:4px solid var(--danger);">
            <h4>Service Exclusions</h4>
            <ul style="padding-left:1.2rem;margin:0;color:var(--slate-600);">
              <?php foreach ($exclusions as $item): ?>
                <li style="margin-bottom:0.4rem;"><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>

        <?php if (!empty($serviceReviews)): ?>
          <div class="card card-body">
            <h3>Customer Reviews for <?= e($service['name']) ?></h3>
            <?php foreach ($serviceReviews as $rev): ?>
              <div style="padding:0.9rem 0;border-bottom:1px solid var(--border);">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                  <strong><?= e($rev['customer_name']) ?></strong>
                  <?= render_stars((int)$rev['rating']) ?>
                </div>
                <p class="small" style="margin:0.35rem 0 0;"><?= e($rev['review_message']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <aside class="card card-body" style="position:sticky;top:96px;">
        <span class="xs fw-700 text-muted" style="text-transform:uppercase;letter-spacing:0.06em;">Booking Summary</span>
        <h3 style="margin-top:0.25rem;"><?= e($service['name']) ?></h3>
        <div style="display:flex;align-items:baseline;gap:0.5rem;margin:0.75rem 0 1rem;">
          <span style="font-size:2rem;font-weight:800;color:var(--primary);"><?= e(format_currency($service['price'])) ?></span>
          <span class="small text-muted">all-inclusive base rate</span>
        </div>

        <div style="border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:1rem 0;margin-bottom:1.25rem;display:grid;gap:0.65rem;">
          <div style="display:flex;justify-content:space-between;" class="small">
            <span class="text-muted">Parent Category</span>
            <strong><?= e($service['category_name']) ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;" class="small">
            <span class="text-muted">Estimated Duration</span>
            <strong><?= e($service['estimated_duration']) ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;" class="small">
            <span class="text-muted">Booking Availability</span>
            <span class="badge <?= $openSlotsTomorrow > 0 ? 'badge-success' : 'badge-warning' ?>">
              <?= $openSlotsTomorrow ?>/<?= count($slots) ?> Slots Open Tomorrow
            </span>
          </div>
          <div style="display:flex;justify-content:space-between;" class="small">
            <span class="text-muted">Payment Option</span>
            <strong>Pay After Service / COD</strong>
          </div>
        </div>

        <a href="<?= e(url('customer/bookings/create.php?subcategory_id=' . (int)$service['id'])) ?>" class="btn btn-primary btn-lg" style="width:100%;margin-bottom:0.75rem;">
          Book Now
        </a>
        <a href="<?= e(url('category-services.php?category=' . urlencode($service['category_slug']))) ?>" class="btn btn-secondary" style="width:100%;">
          &larr; Back to <?= e($service['category_name']) ?>
        </a>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

