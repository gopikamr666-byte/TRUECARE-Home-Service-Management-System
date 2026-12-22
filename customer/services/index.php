<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');

$catId = (int)($_GET['category_id'] ?? 0);
$categories = $pdo->query(
    "SELECT c.*, COUNT(s.id) AS sub_count
     FROM service_categories c
     LEFT JOIN service_subcategories s ON s.category_id = c.id AND s.status = 'active'
     WHERE c.status = 'active'
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

$selectedCat = null;
$subcategories = [];
if ($catId > 0) {
    foreach ($categories as $c) {
        if ((int)$c['id'] === $catId) {
            $selectedCat = $c;
            break;
        }
    }
    if ($selectedCat) {
        $subStmt = $pdo->prepare("SELECT * FROM service_subcategories WHERE category_id = ? AND status = 'active' ORDER BY id ASC");
        $subStmt->execute([$catId]);
        $subcategories = $subStmt->fetchAll();
    }
}

$portalTitle = 'Browse Cleaning Services – TRUECARE';
$portalHeading = 'Browse Categories & Services';
$portalSection = 'services';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (!$selectedCat): ?>
  <div style="margin-bottom:1.25rem;">
    <h2 style="margin-bottom:0.2rem;">Step 1: Select a Main Cleaning Category</h2>
    <p class="small text-muted">Explore subcategories under each main category and book with live time-slot checking.</p>
  </div>
  <div class="grid-3">
    <?php foreach ($categories as $cat): ?>
      <article class="card card-hover service-card">
        <div class="service-card-media">
          <img src="<?= e(url($cat['image'])) ?>" alt="<?= e($cat['name']) ?>">
          <span class="service-card-pill"><?= (int)$cat['sub_count'] ?> Services</span>
        </div>
        <div class="service-card-content">
          <h3><?= e($cat['name']) ?></h3>
          <p class="small"><?= e($cat['description']) ?></p>
          <div class="service-card-meta">
            <span class="xs text-muted">Main Category</span>
            <a href="<?= e(url('customer/services/index.php?category_id=' . (int)$cat['id'])) ?>" class="btn btn-primary btn-sm">View Subcategories &rarr;</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.25rem;">
    <div>
      <span class="badge badge-primary"><?= e($selectedCat['name']) ?></span>
      <h2 style="margin:0.35rem 0 0.2rem;">Step 2: Choose a Subcategory</h2>
      <p class="small text-muted" style="margin:0;"><?= e($selectedCat['description']) ?></p>
    </div>
    <a href="<?= e(url('customer/services/index.php')) ?>" class="btn btn-secondary btn-sm">&larr; All Categories</a>
  </div>

  <div class="grid-3">
    <?php foreach ($subcategories as $sub): ?>
      <article class="card card-hover service-card">
        <div class="service-card-media">
          <img src="<?= e(url($sub['image'])) ?>" alt="<?= e($sub['name']) ?>">
          <span class="service-card-pill"><?= e($sub['estimated_duration']) ?></span>
        </div>
        <div class="service-card-content">
          <h3><?= e($sub['name']) ?></h3>
          <p class="small"><?= e($sub['short_description']) ?></p>
          <div class="service-card-meta">
            <span class="price-tag"><?= e(format_currency($sub['price'])) ?></span>
            <div style="display:flex;gap:0.45rem;">
              <a href="<?= e(url('service-details.php?id=' . (int)$sub['id'])) ?>" class="btn btn-secondary btn-sm">Details</a>
              <a href="<?= e(url('customer/bookings/create.php?subcategory_id=' . (int)$sub['id'])) ?>" class="btn btn-primary btn-sm">Book Now</a>
            </div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
