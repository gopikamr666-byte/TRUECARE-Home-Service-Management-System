<?php
require_once __DIR__ . '/auth.php';
$portalUser = $portalUser ?? current_user();
$portalTitle = $portalTitle ?? 'Dashboard – TrueCare';
$portalSection = $portalSection ?? '';
$pdo = $pdo ?? get_db();
$unreadCount = $portalUser ? get_unread_notifications_count($pdo, (int)$portalUser['id']) : 0;
$flashes = get_flashes();
$role = $portalUser['role'] ?? 'customer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($portalTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <?php if (!empty($useCharts)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <?php endif; ?>
</head>
<body>
<div class="portal-shell">
  <aside class="portal-sidebar" id="portalSidebar">
    <div class="portal-brand">
      <a href="<?= e(url('index.php')) ?>" class="portal-brand-text">TRUE<span style="color:#5eead4;">CARE</span></a>
      <span class="portal-role-tag"><?= e($role) ?></span>
    </div>

    <nav class="portal-nav" aria-label="Portal Navigation">
      <?php if ($role === 'admin'): ?>
        <div class="portal-nav-label">Overview</div>
        <a href="<?= e(url('admin/dashboard.php')) ?>" class="<?= $portalSection === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= e(url('admin/reports/index.php')) ?>" class="<?= $portalSection === 'reports' ? 'active' : '' ?>">Reports &amp; Analytics</a>

        <div class="portal-nav-label">Service Catalog</div>
        <a href="<?= e(url('admin/categories/index.php')) ?>" class="<?= $portalSection === 'categories' ? 'active' : '' ?>">Main Categories</a>
        <a href="<?= e(url('admin/subcategories/index.php')) ?>" class="<?= $portalSection === 'subcategories' ? 'active' : '' ?>">Subcategories</a>

        <div class="portal-nav-label">Operations</div>
        <a href="<?= e(url('admin/bookings/index.php')) ?>" class="<?= $portalSection === 'bookings' ? 'active' : '' ?>">Bookings &amp; Assignment</a>
        <a href="<?= e(url('admin/payments/index.php')) ?>" class="<?= $portalSection === 'payments' ? 'active' : '' ?>">Payments &amp; Invoices</a>
        <a href="<?= e(url('admin/workers/index.php')) ?>" class="<?= $portalSection === 'workers' ? 'active' : '' ?>">Workers</a>
        <a href="<?= e(url('admin/customers/index.php')) ?>" class="<?= $portalSection === 'customers' ? 'active' : '' ?>">Customers</a>

        <div class="portal-nav-label">Feedback &amp; Support</div>
        <a href="<?= e(url('admin/reviews/index.php')) ?>" class="<?= $portalSection === 'reviews' ? 'active' : '' ?>">Customer Reviews</a>
        <a href="<?= e(url('admin/enquiries/index.php')) ?>" class="<?= $portalSection === 'enquiries' ? 'active' : '' ?>">Contact Enquiries</a>

      <?php elseif ($role === 'worker'): ?>
        <div class="portal-nav-label">Workspace</div>
        <a href="<?= e(url('worker/dashboard.php')) ?>" class="<?= $portalSection === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= e(url('worker/assignments/index.php')) ?>" class="<?= $portalSection === 'assignments' ? 'active' : '' ?>">Pending Assignments</a>
        <a href="<?= e(url('worker/bookings/index.php')) ?>" class="<?= $portalSection === 'bookings' ? 'active' : '' ?>">My Jobs &amp; History</a>
        <a href="<?= e(url('worker/earnings/index.php')) ?>" class="<?= $portalSection === 'earnings' ? 'active' : '' ?>">Earnings Overview</a>

        <div class="portal-nav-label">Account</div>
        <a href="<?= e(url('worker/notifications.php')) ?>" class="<?= $portalSection === 'notifications' ? 'active' : '' ?>">
          Notifications
          <?php if ($unreadCount > 0): ?><span class="badge badge-warning"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="<?= e(url('worker/profile.php')) ?>" class="<?= $portalSection === 'profile' ? 'active' : '' ?>">Profile &amp; Availability</a>

      <?php else: ?>
        <div class="portal-nav-label">My Home Services</div>
        <a href="<?= e(url('customer/dashboard.php')) ?>" class="<?= $portalSection === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= e(url('customer/services/index.php')) ?>" class="<?= $portalSection === 'services' ? 'active' : '' ?>">Browse Services</a>
        <a href="<?= e(url('customer/bookings/create.php')) ?>" class="<?= $portalSection === 'book' ? 'active' : '' ?>">Book a Service</a>
        <a href="<?= e(url('customer/bookings/index.php')) ?>" class="<?= $portalSection === 'bookings' ? 'active' : '' ?>">My Bookings</a>

        <div class="portal-nav-label">Billing &amp; Feedback</div>
        <a href="<?= e(url('customer/payments/index.php')) ?>" class="<?= $portalSection === 'payments' ? 'active' : '' ?>">Payments &amp; Invoices</a>
        <a href="<?= e(url('customer/reviews/index.php')) ?>" class="<?= $portalSection === 'reviews' ? 'active' : '' ?>">My Reviews</a>

        <div class="portal-nav-label">Account</div>
        <a href="<?= e(url('customer/notifications.php')) ?>" class="<?= $portalSection === 'notifications' ? 'active' : '' ?>">
          Notifications
          <?php if ($unreadCount > 0): ?><span class="badge badge-warning"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="<?= e(url('customer/profile.php')) ?>" class="<?= $portalSection === 'profile' ? 'active' : '' ?>">My Profile &amp; Password</a>
      <?php endif; ?>

      <div style="margin-top:auto;padding-top:1rem;border-top:1px solid rgba(255,255,255,.08);">
        <a href="<?= e(url('index.php')) ?>">Public Website</a>
        <a href="<?= e(url('auth/logout.php')) ?>" style="color:#fda4af;">Sign Out</a>
      </div>
    </nav>
  </aside>

  <div class="portal-main">
    <header class="portal-topbar no-print">
      <div style="display:flex;align-items:center;gap:0.85rem;">
        <button type="button" class="nav-toggle" id="sidebarToggle" aria-label="Menu">&#9776;</button>
        <strong style="font-size:1.05rem;"><?= e($portalHeading ?? $portalTitle) ?></strong>
      </div>
      <div style="display:flex;align-items:center;gap:0.9rem;">
        <?php if ($role !== 'admin'): ?>
          <a href="<?= e(url($role . '/notifications.php')) ?>" class="btn btn-secondary btn-sm">
            Alerts <?php if ($unreadCount > 0): ?><span class="badge badge-warning"><?= $unreadCount ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
        <div style="display:flex;align-items:center;gap:0.55rem;">
          <img src="<?= e(url($portalUser['profile_image'] ?: 'assets/images/default-avatar.svg')) ?>" alt="Avatar" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:1px solid var(--border);">
          <span class="small fw-600"><?= e($portalUser['full_name']) ?></span>
        </div>
      </div>
    </header>

    <main class="portal-content">
      <?php if (!empty($flashes)): ?>
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>" role="alert">
            <span><?= e($f['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Close">&times;</button>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
