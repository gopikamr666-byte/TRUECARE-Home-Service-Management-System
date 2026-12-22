<?php

require_once __DIR__ . '/includes/auth.php';
require_role('customer');


$pageTitle = 'Cleaning Service Categories – TRUECARE';
$activeNav = 'services';
require_once __DIR__ . '/includes/header.php';
$pdo = get_db();

$q = trim($_GET['q'] ?? '');
$params = [];
$where = "c.status = 'active'";
if ($q !== '') {
    $where .= " AND (c.name LIKE ? OR c.description LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$stmt = $pdo->prepare(
    "SELECT c.*, COUNT(s.id) AS subcategory_count, MIN(s.price) AS min_price
     FROM service_categories c
     LEFT JOIN service_subcategories s ON s.category_id = c.id AND s.status = 'active'
     WHERE $where
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.id ASC"
);
$stmt->execute($params);
$categories = $stmt->fetchAll();
?>

<section class="page-banner">
  <div class="container">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> / <span>Services</span></div>
    <h1>Cleaning Service Categories</h1>
    <p>Select a main category below to view its specialized cleaning subcategories, pricing, and durations.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form method="get" class="filter-bar" style="justify-content:space-between;">
      <div style="flex:1;min-width:240px;">
        <label class="form-label" for="searchCat">Search Categories</label>
        <input type="text" id="searchCat" name="q" value="<?= e($q) ?>" class="form-control" placeholder="e.g., Kitchen, Sofa, Carpet, Home...">
      </div>
      <div style="display:flex;gap:0.5rem;">
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($q !== ''): ?>
          <a href="<?= e(url('services.php')) ?>" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if (empty($categories)): ?>
      <div class="empty-state">
        <h3>No matching categories found</h3>
        <p class="text-muted">Try clearing your search filter to see all available cleaning categories.</p>
        <a href="<?= e(url('services.php')) ?>" class="btn btn-primary">Show All Categories</a>
      </div>
    <?php else: ?>
      <div class="grid-3">
        <?php foreach ($categories as $cat): ?>
          <article class="card card-hover service-card">
            <div class="service-card-media">
              <img src="<?= e(url($cat['image'])) ?>" alt="<?= e($cat['name']) ?>">
              <span class="service-card-pill"><?= (int)$cat['subcategory_count'] ?> Subcategories</span>
            </div>
            <div class="service-card-content">
              <h3><?= e($cat['name']) ?></h3>
              <p class="small"><?= e($cat['description']) ?></p>
              <div class="service-card-meta">
                <div>
                  <?php if ($cat['min_price'] !== null): ?>
                    <span class="xs text-muted" style="display:block;">From</span>
                    <span class="price-tag"><?= e(format_currency($cat['min_price'])) ?></span>
                  <?php else: ?>
                    <span class="xs text-muted">No services yet</span>
                  <?php endif; ?>
                </div>
                <a href="<?= e(url('category-services.php?category=' . urlencode($cat['slug']))) ?>" class="btn btn-primary btn-sm">
                  Explore Services &rarr;
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
