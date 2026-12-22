<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$errors = [];
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => '',
];

if ($u = current_user($pdo)) {
    $form['name'] = $u['full_name'];
    $form['email'] = $u['email'];
    $form['phone'] = $u['phone'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form['name'] = trim($_POST['name'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['subject'] = trim($_POST['subject'] ?? '');
    $form['message'] = trim($_POST['message'] ?? '');

    if ($form['name'] === '' || mb_strlen($form['name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($form['phone'] === '' || mb_strlen($form['phone']) < 7) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($form['subject'] === '') {
        $errors[] = 'Please enter a subject for your enquiry.';
    }
    if ($form['message'] === '' || mb_strlen($form['message']) < 10) {
        $errors[] = 'Please provide a message (at least 10 characters).';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO contact_enquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, "Unread")'
        );
        $stmt->execute([$form['name'], $form['email'], $form['phone'], $form['subject'], $form['message']]);
        log_activity($pdo, $u['id'] ?? null, $u['role'] ?? 'guest', 'Contact Enquiry', 'New contact enquiry from ' . $form['name'] . ' (' . $form['email'] . ')');
        set_flash('success', 'Thank you for contacting TrueCare! Your enquiry has been saved and our team will respond shortly.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact Us – TRUECARE';
$activeNav = 'contact';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> / <span>Contact Us</span></div>
    <h1>Contact TrueCare</h1>
    <p>Have questions about a cleaning package, custom booking, or ongoing service? Send us a message anytime.</p>
  </div>
</section>

<section class="section">
  <div class="container grid-2" style="grid-template-columns:1.2fr 0.8fr;gap:2rem;align-items:start;">
    <div class="card card-body">
      <h2>Send an Enquiry</h2>
      <p class="small text-muted">All enquiries are stored securely and reviewed directly by the TrueCare support team.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul style="margin:0;padding-left:1.2rem;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" data-loading>
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="cName">Full Name *</label>
            <input type="text" id="cName" name="name" class="form-control" value="<?= e($form['name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="cEmail">Email Address *</label>
            <input type="email" id="cEmail" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="cPhone">Phone Number *</label>
            <input type="tel" id="cPhone" name="phone" class="form-control" value="<?= e($form['phone']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="cSubject">Subject *</label>
            <input type="text" id="cSubject" name="subject" class="form-control" value="<?= e($form['subject']) ?>" placeholder="e.g., Full Home Cleaning Query" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="cMessage">Message *</label>
          <textarea id="cMessage" name="message" class="form-control" required placeholder="Describe your cleaning needs or question..."><?= e($form['message']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">Submit Enquiry</button>
      </form>
    </div>

    <div style="display:grid;gap:1.25rem;">
      <div class="card card-body">
        <h3>Contact Information</h3>
        <div style="display:grid;gap:1rem;margin-top:1rem;">
          <div>
            <div class="xs fw-700 text-muted" style="text-transform:uppercase;">Office Address</div>
            <div class="fw-600"><?= e(COMPANY_ADDRESS) ?></div>
          </div>
          <div>
            <div class="xs fw-700 text-muted" style="text-transform:uppercase;">Email Support</div>
            <div class="fw-600"><a href="mailto:<?= e(SUPPORT_EMAIL) ?>" class="text-primary"><?= e(SUPPORT_EMAIL) ?></a></div>
          </div>
          <div>
            <div class="xs fw-700 text-muted" style="text-transform:uppercase;">Phone Helpline</div>
            <div class="fw-600"><?= e(SUPPORT_PHONE) ?></div>
          </div>
          <div>
            <div class="xs fw-700 text-muted" style="text-transform:uppercase;">Service Hours</div>
            <div class="fw-600">Monday – Sunday: 8:00 AM – 8:00 PM</div>
          </div>
        </div>
      </div>

      <div class="card card-body" style="background:var(--primary-soft);border-color:var(--primary-tint);">
        <h4>Need Immediate Booking?</h4>
        <p class="small">Skip the wait—pick your service category, check live time slots, and confirm online in minutes.</p>
        <a href="<?= e(url('services.php')) ?>" class="btn btn-primary btn-sm">Browse Services</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
