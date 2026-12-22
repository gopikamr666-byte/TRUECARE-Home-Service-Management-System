<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$errors = [];
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM service_categories WHERE id = ?');
    $st->execute([$editId]);
    $editing = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_category') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (mb_strlen($name) < 2) $errors[] = 'Category name is required.';
        if (mb_strlen($description) < 10) $errors[] = 'Please provide a category description.';

        $imagePath = $_POST['existing_image'] ?? 'assets/images/categories/home-cleaning.svg';
        if (!empty($_FILES['image']['name'])) {
            $up = upload_image($_FILES['image'], 'categories', 'cat');
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } elseif ($up['path']) {
                $imagePath = $up['path'];
            }
        }

        if (empty($errors)) {
            $slug = slugify($name);
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE service_categories SET name = ?, slug = ?, description = ?, image = ?, status = ?, sort_order = ? WHERE id = ?'
                );
                $stmt->execute([$name, $slug, $description, $imagePath, $status, $sortOrder, $id]);
                log_activity($pdo, (int)$portalUser['id'], 'admin', 'Category Updated', 'Updated category: ' . $name);
                set_flash('success', 'Category "' . $name . '" updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO service_categories (name, slug, description, image, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $slug, $description, $imagePath, $status, $sortOrder]);
                log_activity($pdo, (int)$portalUser['id'], 'admin', 'Category Created', 'Created category: ' . $name);
                set_flash('success', 'Main category "' . $name . '" created.');
            }
            redirect('admin/categories/index.php');
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
        $pdo->prepare('UPDATE service_categories SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        set_flash('success', 'Category status updated to ' . $newStatus . '.');
        redirect('admin/categories/index.php');
    } elseif ($action === 'delete_category') {
        $id = (int)($_POST['id'] ?? 0);
        $chkSub = $pdo->prepare('SELECT COUNT(*) FROM service_subcategories WHERE category_id = ?');
        $chkSub->execute([$id]);
        if ((int)$chkSub->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete this category because it contains subcategories. Deactivate it or remove its subcategories first.');
        } else {
            $pdo->prepare('DELETE FROM service_categories WHERE id = ?')->execute([$id]);
            log_activity($pdo, (int)$portalUser['id'], 'admin', 'Category Deleted', 'Deleted category #' . $id);
            set_flash('success', 'Category deleted.');
        }
        redirect('admin/categories/index.php');
    }
}

$categories = $pdo->query(
    "SELECT c.*, COUNT(s.id) AS subcategory_count
     FROM service_categories c
     LEFT JOIN service_subcategories s ON s.category_id = c.id
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

$portalTitle = 'Category Management – TRUECARE Admin';
$portalHeading = 'Main Service Categories';
$portalSection = 'categories';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><ul style="margin:0;padding-left:1.2rem;"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="grid-2" style="grid-template-columns:0.9fr 1.3fr;align-items:start;">
  <div class="card card-body">
    <h3><?= $editing ? 'Edit Category #' . (int)$editing['id'] : 'Add Main Category' ?></h3>
    <form method="post" enctype="multipart/form-data" data-loading>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_category">
      <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">
      <input type="hidden" name="existing_image" value="<?= e($editing['image'] ?? 'assets/images/categories/home-cleaning.svg') ?>">

      <div class="form-group">
        <label class="form-label">Category Name *</label>
        <input type="text" name="name" class="form-control" value="<?= e($editing['name'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Description *</label>
        <textarea name="description" class="form-control" required><?= e($editing['description'] ?? '') ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Sort Order</label>
          <input type="number" name="sort_order" class="form-control" value="<?= (int)($editing['sort_order'] ?? (count($categories) + 1)) ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Category Image (JPG/PNG/WEBP)</label>
        <input type="file" name="image" accept="image/*" class="form-control" style="padding:0.45rem;">
      </div>

      <div style="display:flex;gap:0.5rem;">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Category' : 'Add Category' ?></button>
        <?php if ($editing): ?>
          <a href="<?= e(url('admin/categories/index.php')) ?>" class="btn btn-secondary">Cancel Edit</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">All Main Categories (<?= count($categories) ?>)</h3>
      <a href="<?= e(url('admin/subcategories/index.php')) ?>" class="btn btn-outline btn-sm">Manage Subcategories &rarr;</a>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>Category</th><th>Subcategories</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td>#<?= (int)$cat['id'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                  <img src="<?= e(url($cat['image'])) ?>" alt="<?= e($cat['name']) ?>" style="width:46px;height:36px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
                  <div>
                    <strong><?= e($cat['name']) ?></strong><br>
                    <span class="xs text-muted"><?= e(mb_strimwidth($cat['description'], 0, 55, '...')) ?></span>
                  </div>
                </div>
              </td>
              <td><a href="<?= e(url('admin/subcategories/index.php?category_id=' . (int)$cat['id'])) ?>" class="text-primary fw-600"><?= (int)$cat['subcategory_count'] ?></a></td>
              <td><span class="badge <?= e(status_badge_class($cat['status'])) ?>"><?= e($cat['status']) ?></span></td>
              <td class="xs text-muted"><?= e(format_date($cat['created_at'])) ?></td>
              <td>
                <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                  <a href="<?= e(url('admin/categories/index.php?edit=' . (int)$cat['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                    <input type="hidden" name="new_status" value="<?= $cat['status'] === 'active' ? 'inactive' : 'active' ?>">
                    <button type="submit" class="btn btn-outline btn-sm"><?= $cat['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                  </form>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete category <?= e($cat['name']) ?>?">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
