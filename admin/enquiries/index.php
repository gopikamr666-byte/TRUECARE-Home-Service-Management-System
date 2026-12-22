<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $eid = (int)($_POST['enquiry_id'] ?? 0);
    if (isset($_POST['update_enquiry'])) {
        $status = in_array($_POST['status'] ?? '', ['Unread', 'Read', 'Replied'], true) ? $_POST['status'] : 'Read';
        $reply = trim($_POST['admin_reply'] ?? '');
        $pdo->prepare('UPDATE contact_enquiries SET status = ?, admin_reply = ? WHERE id = ?')->execute([$status, $reply, $eid]);
        set_flash('success', 'Enquiry updated to ' . $status . '.');
    } elseif (isset($_POST['delete_enquiry'])) {
        $pdo->prepare('DELETE FROM contact_enquiries WHERE id = ?')->execute([$eid]);
        set_flash('success', 'Enquiry deleted.');
    }
    redirect('admin/enquiries/index.php');
}

$q = trim($_GET['q'] ?? '');
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$stmt = $pdo->prepare('SELECT * FROM contact_enquiries WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC');
$stmt->execute($params);
$enquiries = $stmt->fetchAll();

$portalTitle = 'Contact Enquiries – TRUECARE Admin';
$portalHeading = 'Contact Enquiries Management';
$portalSection = 'enquiries';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="flex:1;min-width:220px;">
    <label class="form-label">Search Enquiries</label>
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Name, email, or subject...">
  </div>
  <button type="submit" class="btn btn-primary">Search</button>
  <a href="<?= e(url('admin/enquiries/index.php')) ?>" class="btn btn-secondary">Reset</a>
</form>

<?php if (empty($enquiries)): ?>
  <div class="empty-state"><h3>No contact enquiries found</h3></div>
<?php else: ?>
  <div style="display:grid;gap:1rem;">
    <?php foreach ($enquiries as $eq): ?>
      <div class="card card-body">
        <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:1rem;">
          <div style="flex:1;min-width:260px;">
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.35rem;">
              <span class="badge <?= e(status_badge_class($eq['status'])) ?>"><?= e($eq['status']) ?></span>
              <strong><?= e($eq['subject']) ?></strong>
            </div>
            <div class="xs text-muted">From: <?= e($eq['name']) ?> (<?= e($eq['email']) ?> &bull; <?= e($eq['phone']) ?>) &bull; <?= e(format_datetime($eq['created_at'])) ?></div>
            <p class="small" style="margin:0.65rem 0 0;"><?= nl2br(e($eq['message'])) ?></p>
          </div>

          <form method="post" style="min-width:280px;display:grid;gap:0.5rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="enquiry_id" value="<?= (int)$eq['id'] ?>">
            <input type="text" name="admin_reply" class="form-control" value="<?= e($eq['admin_reply']) ?>" placeholder="Internal note / reply summary..." style="font-size:0.84rem;padding:0.45rem 0.7rem;">
            <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
              <select name="status" class="form-select" style="width:auto;padding:0.35rem 0.6rem;font-size:0.84rem;">
                <?php foreach (['Unread','Read','Replied'] as $st): ?>
                  <option value="<?= e($st) ?>" <?= $eq['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" name="update_enquiry" value="1" class="btn btn-primary btn-sm">Save Status</button>
              <button type="submit" name="delete_enquiry" value="1" class="btn btn-danger btn-sm" data-confirm="Delete this enquiry?">Delete</button>
            </div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
