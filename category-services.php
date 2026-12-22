<?php

require_once __DIR__ . '/includes/auth.php';
require_role('customer');


require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$catParam = trim($_GET['category'] ?? '');
if ($catParam === '') {
    redirect('services.php');
}

$catStmt = is_numeric($catParam)
    ? $pdo->prepare("SELECT * FROM service_categories WHERE id = ? AND status = 'active' LIMIT 1")
    : $pdo->prepare("SELECT * FROM service_categories WHERE slug = ? AND status = 'active' LIMIT 1");
$catStmt->execute([$catParam]);
$category = $catStmt->fetch();

if (!$category) {
    set_flash('error', 'The requested service category was not found or is currently unavailable.');
    redirect('services.php');
}

$subStmt = $pdo->prepare(
    "SELECT s.*, COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.id) AS review_count
     FROM service_subcategories s
     LEFT JOIN reviews r ON r.subcategory_id = s.id AND r.status = 'approved'
     WHERE s.category_id = ? AND s.status = 'active'
     GROUP BY s.id
     ORDER BY s.id ASC"
);
$subStmt->execute([$category['id']]);
$subcategories = $subStmt->fetchAll();

$pageTitle = $category['name'] . ' Services – TRUECARE';
$activeNav = 'services';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a> /
      <a href="<?= e(url('services.php')) ?>">Services</a> /
      <span><?= e($category['name']) ?></span>
    </div>
    <h1><?= e($category['name']) ?></h1>
    <p><?= e($category['description']) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.75rem;">
      <div>
        <h2 style="margin-bottom:0.2rem;">Available Subcategories (<?= count($subcategories) ?>)</h2>
        <p class="small text-muted" style="margin:0;">Select a service below to review inclusions, pricing, and book your time slot.</p>
      </div>
      <a href="<?= e(url('services.php')) ?>" class="btn btn-secondary btn-sm">&larr; All Categories</a>
    </div>

    <?php if (empty($subcategories)): ?>
      <div class="empty-state">
        <h3>No active subcategories in this category yet</h3>
        <p class="text-muted">Please check back soon or explore other cleaning categories.</p>
        <a href="<?= e(url('services.php')) ?>" class="btn btn-primary">Browse Other Categories</a>
      </div>
    <?php else: ?>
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
              <?php if ((int)$sub['review_count'] > 0): ?>
                <div style="display:flex;align-items:center;gap:0.45rem;margin-bottom:0.75rem;">
                  <?= render_stars((float)$sub['avg_rating']) ?>
                  <span class="xs text-muted">(<?= (int)$sub['review_count'] ?>)</span>
                </div>
              <?php endif; ?>
              <div class="service-card-meta">
                <div>
                  <span class="xs text-muted" style="display:block;">Starting Price</span>
                  <span class="price-tag"><?= e(format_currency($sub['price'])) ?></span>
                </div>
                <div style="display:flex;gap:0.45rem;">
                  <a href="<?= e(url('service-details.php?id=' . (int)$sub['id'])) ?>" class="btn btn-secondary btn-sm">View Details</a>
                  <a href="<?= e(url('customer/bookings/create.php?subcategory_id=' . (int)$sub['id'])) ?>" class="btn btn-primary btn-sm">Book Now</a>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


