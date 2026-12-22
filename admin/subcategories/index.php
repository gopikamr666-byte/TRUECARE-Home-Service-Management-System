<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

// Only active categories selectable when adding; when editing include its current category if inactive
$activeCategories = $pdo->query("SELECT * FROM service_categories WHERE status = 'active' ORDER BY sort_order ASC, id ASC")->fetchAll();
$allCategories = $pdo->query("SELECT * FROM service_categories ORDER BY sort_order ASC, id ASC")->fetchAll();

$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM service_subcategories WHERE id = ?');
    $st->execute([$editId]);
    $editing = $st->fetch();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_subcategory') {
        $id = (int)($_POST['id'] ?? 0);
        $catId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $shortDesc = trim($_POST['short_description'] ?? '');
        $detailDesc = trim($_POST['detailed_description'] ?? '');
        $features = trim($_POST['features'] ?? '');
        $benefits = trim($_POST['benefits'] ?? '');
        $inclusions = trim($_POST['inclusions'] ?? '');
        $exclusions = trim($_POST['exclusions'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $estDuration = trim($_POST['estimated_duration'] ?? '');
        $durMinutes = max(15, (int)($_POST['duration_minutes'] ?? 60));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        // Enforce active parent category when creating new
        if ($id === 0) {
            $chkCat = $pdo->prepare("SELECT id FROM service_categories WHERE id = ? AND status = 'active'");
            $chkCat->execute([$catId]);
            if (!$chkCat->fetchColumn()) {
                $errors[] = 'Please select an active parent category.';
            }
        } elseif ($catId <= 0) {
            $errors[] = 'Parent category is required.';
        }

        if (mb_strlen($name) < 2) $errors[] = 'Subcategory name is required.';
        if ($shortDesc === '') $errors[] = 'Short description is required.';
        if ($price <= 0) $errors[] = 'Price must be greater than zero.';
        if ($estDuration === '') $errors[] = 'Estimated duration is required (e.g., 2 Hours).';

        $imagePath = $_POST['existing_image'] ?? 'assets/images/services/default-service.svg';
        if (!empty($_FILES['image']['name'])) {
            $up = upload_image($_FILES['image'], 'subcategories', 'sub');
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } elseif ($up['path']) {
                $imagePath = $up['path'];
            }
        }

        if (empty($errors)) {
            $slug = slugify($name) . ($id === 0 ? '' : '');
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE service_subcategories
                     SET category_id=?, name=?, slug=?, short_description=?, detailed_description=?,
                         features=?, benefits=?, inclusions=?, exclusions=?, image=?, price=?,
                         estimated_duration=?, duration_minutes=?, status=?
                     WHERE id=?"
                );
                $stmt->execute([
                    $catId, $name, $slug, $shortDesc, $detailDesc ?: $shortDesc,
                    $features, $benefits, $inclusions, $exclusions, $imagePath, $price,
                    $estDuration, $durMinutes, $status, $id
                ]);
                log_activity($pdo, (int)$portalUser['id'], 'admin', 'Subcategory Updated', 'Updated subcategory: ' . $name);
                set_flash('success', 'Subcategory "' . $name . '" updated.');
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO service_subcategories
                     (category_id, name, slug, short_description, detailed_description, features, benefits, inclusions, exclusions, image, price, estimated_duration, duration_minutes, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $catId, $name, $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4), $shortDesc, $detailDesc ?: $shortDesc,
                    $features, $benefits, $inclusions, $exclusions, $imagePath, $price,
                    $estDuration, $durMinutes, $status
                ]);
                log_activity($pdo, (int)$portalUser['id'], 'admin', 'Subcategory Created', 'Created subcategory: ' . $name);
                set_flash('success', 'Subcategory "' . $name . '" added.');
            }
            redirect('admin/subcategories/index.php');
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
        $pdo->prepare('UPDATE service_subcategories SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        set_flash('success', 'Subcategory status updated.');
        redirect('admin/subcategories/index.php');
    } elseif ($action === 'delete_subcategory') {
        $id = (int)($_POST['id'] ?? 0);
        $chkBk = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE subcategory_id = ?');
        $chkBk->execute([$id]);
        if ((int)$chkBk->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete subcategory with existing bookings. Deactivate it instead.');
        } else {
            $pdo->prepare('DELETE FROM service_subcategories WHERE id = ?')->execute([$id]);
            set_flash('success', 'Subcategory deleted.');
        }
        redirect('admin/subcategories/index.php');
    }
}

$filterCatId = (int)($_GET['category_id'] ?? 0);
$search = trim($_GET['q'] ?? '');
$where = ['1=1'];
$params = [];
if ($filterCatId > 0) {
    $where[] = 's.category_id = ?';
    $params[] = $filterCatId;
}
if ($search !== '') {
    $where[] = '(s.name LIKE ? OR c.name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    "SELECT s.*, c.name AS category_name
     FROM service_subcategories s
     INNER JOIN service_categories c ON c.id = s.category_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY c.sort_order ASC, s.id ASC"
);
$stmt->execute($params);
$subcategories = $stmt->fetchAll();

$portalTitle = 'Subcategory Management – TRUECARE Admin';
$portalHeading = 'Service Subcategories';
$portalSection = 'subcategories';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><ul style="margin:0;padding-left:1.2rem;"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card card-body" style="margin-bottom:1.5rem;">
  <h3><?= $editing ? 'Edit Subcategory: ' . e($editing['name']) : 'Add New Subcategory' ?></h3>
  <form method="post" enctype="multipart/form-data" data-loading>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_subcategory">
    <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">
    <input type="hidden" name="existing_image" value="<?= e($editing['image'] ?? 'assets/images/services/default-service.svg') ?>">

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Parent Category (Active Categories) *</label>
        <select name="category_id" class="form-select" required>
          <option value="">-- Select Parent Category --</option>
          <?php foreach ($activeCategories as $ac): ?>
            <option value="<?= (int)$ac['id'] ?>" <?= (int)($editing['category_id'] ?? $filterCatId) === (int)$ac['id'] ? 'selected' : '' ?>>
              <?= e($ac['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Subcategory Name *</label>
        <input type="text" name="name" class="form-control" value="<?= e($editing['name'] ?? '') ?>" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Price (<?= CURRENCY_SYMBOL ?>) *</label>
        <input type="number" step="0.01" min="1" name="price" class="form-control" value="<?= e($editing['price'] ?? '59.00') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Estimated Duration *</label>
        <input type="text" name="estimated_duration" class="form-control" value="<?= e($editing['estimated_duration'] ?? '1.5 - 2 Hours') ?>" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Duration (Minutes)</label>
        <input type="number" min="15" name="duration_minutes" class="form-control" value="<?= (int)($editing['duration_minutes'] ?? 90) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Short Description *</label>
      <input type="text" name="short_description" class="form-control" value="<?= e($editing['short_description'] ?? '') ?>" required>
    </div>

    <div class="form-group">
      <label class="form-label">Detailed Description</label>
      <textarea name="detailed_description" class="form-control"><?= e($editing['detailed_description'] ?? '') ?></textarea>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Features (one per line)</label>
        <textarea name="features" class="form-control"><?= e($editing['features'] ?? "Verified specialists\nEco-safe cleaning agents") ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Benefits (one per line)</label>
        <textarea name="benefits" class="form-control"><?= e($editing['benefits'] ?? "Hygienic finish\nSaves time & effort") ?></textarea>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Inclusions (one per line)</label>
        <textarea name="inclusions" class="form-control"><?= e($editing['inclusions'] ?? "Surface scrubbing\nSanitizing wipe-down") ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Exclusions (one per line)</label>
        <textarea name="exclusions" class="form-control"><?= e($editing['exclusions'] ?? "Structural repairs\nHazardous waste") ?></textarea>
      </div>
    </div>

    <div class="form-group" style="max-width:340px;">
      <label class="form-label">Subcategory Image</label>
      <input type="file" name="image" accept="image/*" class="form-control" style="padding:0.45rem;">
    </div>

    <div style="display:flex;gap:0.5rem;">
      <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Subcategory' : 'Add Subcategory' ?></button>
      <?php if ($editing): ?><a href="<?= e(url('admin/subcategories/index.php')) ?>" class="btn btn-secondary">Cancel Edit</a><?php endif; ?>
    </div>
  </form>
</div>

<form method="get" class="filter-bar">
  <div style="min-width:220px;">
    <label class="form-label">Filter by Category</label>
    <select name="category_id" class="form-select">
      <option value="0">All Categories</option>
      <?php foreach ($allCategories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $filterCatId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div style="flex:1;min-width:200px;">
    <label class="form-label">Search</label>
    <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Subcategory name...">
  </div>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="<?= e(url('admin/subcategories/index.php')) ?>" class="btn btn-secondary">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>Subcategory</th><th>Parent Category</th><th>Price</th><th>Duration</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($subcategories as $s): ?>
          <tr>
            <td>#<?= (int)$s['id'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:0.65rem;">
                <img src="<?= e(url($s['image'])) ?>" alt="<?= e($s['name']) ?>" style="width:44px;height:34px;object-fit:cover;border-radius:8px;">
                <strong><?= e($s['name']) ?></strong>
              </div>
            </td>
            <td class="small"><?= e($s['category_name']) ?></td>
            <td class="fw-700"><?= e(format_currency($s['price'])) ?></td>
            <td class="small"><?= e($s['estimated_duration']) ?></td>
            <td><span class="badge <?= e(status_badge_class($s['status'])) ?>"><?= e($s['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                <a href="<?= e(url('admin/subcategories/index.php?edit=' . (int)$s['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <input type="hidden" name="new_status" value="<?= $s['status'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= $s['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                </form>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_subcategory">
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete <?= e($s['name']) ?>?">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
