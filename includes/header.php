<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? APP_NAME . ' – Online Home Cleaning Services Platform';
$activeNav = $activeNav ?? '';
$authUser = current_user();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<header class="site-header">
  <div class="container navbar">
    <a href="<?= e(url('index.php')) ?>" class="brand-logo" aria-label="TrueCare Home">
      <img src="<?= e(asset('images/logo.svg')) ?>" alt="TrueCare Logo">
    </a>

    <nav aria-label="Main Navigation">
      <ul class="nav-links">
        <li><a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
        <li><a href="<?= e(url('services.php')) ?>" class="<?= $activeNav === 'services' ? 'active' : '' ?>">Services</a></li>
        <li><a href="<?= e(url('about.php')) ?>" class="<?= $activeNav === 'about' ? 'active' : '' ?>">About Us</a></li>
        <li><a href="<?= e(url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Contact Us</a></li>
      </ul>
    </nav>

    <div class="nav-actions">
      <?php if ($authUser): ?>
        <a href="<?= e(url(dashboard_path_for_role($authUser['role']))) ?>" class="btn btn-secondary btn-sm">
          <?= e(ucfirst($authUser['role'])) ?> Dashboard
        </a>
        <?php if ($authUser['role'] === 'customer'): ?>
          <a href="<?= e(url('customer/bookings/create.php')) ?>" class="btn btn-primary btn-sm">Book Now</a>
        <?php else: ?>
          <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-outline btn-sm">Logout</a>
        <?php endif; ?>
      <?php else: ?>
        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-secondary btn-sm">Login</a>
        <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary btn-sm">Get Started</a>
      <?php endif; ?>
    </div>

    <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation">&#9776;</button>
  </div>
</header>

<?php if (!empty($flashes)): ?>
  <div class="container" style="margin-top: 1.25rem;">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>" role="alert">
        <span><?= e($f['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
