<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div style="display:inline-block;background:#fff;padding:0.4rem 0.75rem;border-radius:12px;margin-bottom:1rem;">
          <img src="<?= e(asset('images/logo.svg')) ?>" alt="TrueCare Logo" style="height:36px;">
        </div>
        <p style="color:#94a3b8;font-size:0.92rem;max-width:320px;">
          Trusted residential cleaning specialists delivering eco-safe deep cleaning, kitchen &amp; bathroom sanitization, and upholstery care on your schedule.
        </p>
      </div>

      <div>
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
          <li><a href="<?= e(url('about.php')) ?>">About Us</a></li>
          <li><a href="<?= e(url('services.php')) ?>">All Services</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact Us</a></li>
        </ul>
      </div>

      <div>
        <h4>Portals &amp; Legal</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('auth/login.php')) ?>">Customer Login</a></li>
          
          
          <li><a href="<?= e(url('privacy-policy.php')) ?>">Privacy Policy</a></li>
          <li><a href="<?= e(url('terms.php')) ?>">Terms &amp; Conditions</a></li>
        </ul>
      </div>

      <div>
        <h4>Contact TrueCare</h4>
        <ul class="footer-links">
          <li><?= e(COMPANY_ADDRESS) ?></li>
          <li>Email: <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></li>
          <li>Phone: <?= e(SUPPORT_PHONE) ?></li>
          <li>Hours: Mon – Sun, 8:00 AM – 8:00 PM</li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
      <span>Main Category &rarr; Subcategory &rarr; Service Details &rarr; Verified Booking</span>
    </div>
  </div>
</footer>

<div class="modal-backdrop" id="confirmModal" role="dialog" aria-modal="true">
  <div class="modal-box">
    <h3 style="margin-bottom:0.5rem;">Confirm Action</h3>
    <p id="confirmModalMessage" class="text-muted">Are you sure you want to continue?</p>
    <div style="display:flex;justify-content:flex-end;gap:0.75rem;margin-top:1.25rem;">
      <button type="button" class="btn btn-secondary btn-sm" id="confirmModalNo">Cancel</button>
      <button type="button" class="btn btn-primary btn-sm" id="confirmModalYes">Confirm</button>
    </div>
  </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
