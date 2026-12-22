<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('worker');
$wid = (int)$portalUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['mark_all_read'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$wid]);
        set_flash('success', 'All notifications marked as read.');
        redirect('worker/notifications.php');
    } elseif (isset($_POST['mark_read_id'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([(int)$_POST['mark_read_id'], $wid]);
        redirect('worker/notifications.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$wid]);
$items = $stmt->fetchAll();

$portalTitle = 'Worker Notifications – TRUECARE';
$portalHeading = 'Notifications';
$portalSection = 'notifications';
require_once __DIR__ . '/../includes/portal_header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
  <h2 style="margin:0;">Job &amp; Assignment Alerts</h2>
  <?php if (!empty($items)): ?>
    <form method="post"><?= csrf_field() ?><button type="submit" name="mark_all_read" value="1" class="btn btn-secondary btn-sm">Mark All Read</button></form>
  <?php endif; ?>
</div>

<?php if (empty($items)): ?>
  <div class="empty-state"><h3>No notifications</h3><p class="text-muted">Assignment alerts will appear here.</p></div>
<?php else: ?>
  <div style="display:grid;gap:0.85rem;">
    <?php foreach ($items as $n): ?>
      <div class="card card-body" style="<?= $n['is_read'] ? '' : 'border-left:4px solid var(--primary);background:var(--primary-soft);' ?>">
        <div style="display:flex;justify-content:space-between;align-items:start;gap:1rem;">
          <div>
            <strong><?= e($n['title']) ?></strong>
            <?php if (!$n['is_read']): ?><span class="badge badge-primary">New</span><?php endif; ?>
            <p class="small" style="margin:0.35rem 0;"><?= e($n['message']) ?></p>
            <span class="xs text-muted"><?= e(format_datetime($n['created_at'])) ?></span>
          </div>
          <div style="display:flex;gap:0.5rem;">
            <?php if ($n['link']): ?><a href="<?= e(url($n['link'])) ?>" class="btn btn-primary btn-sm">Open</a><?php endif; ?>
            <?php if (!$n['is_read']): ?>
              <form method="post"><?= csrf_field() ?><button type="submit" name="mark_read_id" value="<?= (int)$n['id'] ?>" class="btn btn-secondary btn-sm">Mark Read</button></form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal_footer.php'; ?>
