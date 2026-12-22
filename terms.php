<?php
$pageTitle = 'Terms and Conditions – TRUECARE';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-banner">
  <div class="container">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> / <span>Terms &amp; Conditions</span></div>
    <h1>Terms and Conditions</h1>
    <p>Service booking policies, scheduling, cancellations, and customer responsibilities on TrueCare.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:860px;">
    <div class="card card-body">
      <h3>1. Booking &amp; Scheduling</h3>
      <p>Bookings can only be scheduled for valid future dates and active time slots with available capacity. TrueCare reserves the right to assign or reassign qualified workers to fulfill confirmed appointments.</p>

      <h3>2. Service Scope</h3>
      <p>Each subcategory lists specific inclusions and exclusions on its Service Details page. Heavy structural repairs, unsafe exterior high-rise work, or hazardous waste handling are excluded unless explicitly listed.</p>

      <h3>3. Cancellations &amp; Rescheduling</h3>
      <p>Customers may cancel bookings in Pending, Confirmed, or Worker Assigned states from their Customer Dashboard prior to service start.</p>

      <h3>4. Payments &amp; Invoices</h3>
      <p>Payments are settled via Pay After Service / Cash on Delivery unless an integrated live online payment gateway is explicitly active. Official itemized invoices are accessible in your Customer Dashboard.</p>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
