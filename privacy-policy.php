<?php
$pageTitle = 'Privacy Policy – TRUECARE';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-banner">
  <div class="container">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> / <span>Privacy Policy</span></div>
    <h1>Privacy Policy</h1>
    <p>How TrueCare collects, uses, and protects your personal and service booking information.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:860px;">
    <div class="card card-body">
      <h3>1. Information We Collect</h3>
      <p>TrueCare collects account details (name, email, phone number), service addresses, booking schedules, payment status records, and customer reviews strictly to deliver and manage your home cleaning appointments.</p>

      <h3>2. Password &amp; Session Security</h3>
      <p>All user passwords are stored using one-way cryptographic hashing (bcrypt via PHP <code>password_hash</code>). Sessions are protected with strict role-based access control and CSRF verification across forms.</p>

      <h3>3. Sharing with Assigned Workers</h3>
      <p>Only the customer contact details, service address, and special instructions required to fulfill a confirmed booking are visible to the assigned TrueCare worker.</p>

      <h3>4. Data Control &amp; Contact</h3>
      <p>You can update your profile information anytime from your Customer Dashboard or contact us at <a href="mailto:<?= e(SUPPORT_EMAIL) ?>" class="text-primary"><?= e(SUPPORT_EMAIL) ?></a> for privacy enquiries.</p>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
