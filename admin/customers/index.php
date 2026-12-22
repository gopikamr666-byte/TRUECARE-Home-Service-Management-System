<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    require_csrf();
    $cid = (int)($_POST['user_id'] ?? 0);
    $newStatus = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
    $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND role = "customer"')->execute([$newStatus, $cid]);
    log_activity($pdo, (int)$portalUser['id'], 'admin', 'Customer Status Updated', 'Customer #' . $cid . ' set to ' . $newStatus);
    set_flash('success', 'Customer status updated.');
    redirect('admin/customers/index.php');
}

$q = trim($_GET['q'] ?? '');
$where = ["u.role = 'customer'"];
$params = [];
if ($q !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$stmt = $pdo->prepare(
    "SELECT u.*, cp.city, COUNT(b.id) AS total_bookings,
            COALESCE(SUM(CASE WHEN p.payment_status = 'Paid' THEN p.amount ELSE 0 END), 0) AS total_spent
     FROM users u
     LEFT JOIN customer_profiles cp ON cp.user_id = u.id
     LEFT JOIN bookings b ON b.customer_id = u.id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE " . implode(' AND ', $where) . "
     GROUP BY u.id
     ORDER BY u.created_at DESC"
);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$portalTitle = 'Customer Management – TRUECARE Admin';
$portalHeading = 'Customer Management';
$portalSection = 'customers';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="flex:1;min-width:240px;">
    <label class="form-label">Search Customers</label>
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Name, email, or phone...">
  </div>
  <button type="submit" class="btn btn-primary">Search</button>
  <a href="<?= e(url('admin/customers/index.php')) ?>" class="btn btn-secondary">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr><th>Customer</th><th>Phone &amp; City</th><th>Bookings</th><th>Total Spent</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><strong><?= e($c['full_name']) ?></strong><br><span class="xs text-muted"><?= e($c['email']) ?></span></td>
            <td class="small"><?= e($c['phone']) ?><br><span class="xs text-muted"><?= e($c['city'] ?: '—') ?></span></td>
            <td><?= (int)$c['total_bookings'] ?></td>
            <td><strong><?= e(format_currency($c['total_spent'])) ?></strong></td>
            <td><span class="badge <?= e(status_badge_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:0.4rem;">
                <a href="<?= e(url('admin/customers/view.php?id=' . (int)$c['id'])) ?>" class="btn btn-secondary btn-sm">Details </a>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$c['id'] ?>">
                  <input type="hidden" name="new_status" value="<?= $c['status'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" name="toggle_status" value="1" class="btn btn-outline btn-sm">
                    <?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                  </button>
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
