<?php
$pageTitle = 'About Us – TRUECARE Home Cleaning Services';
$activeNav = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner about-banner">
  <div class="container">
    <div class="breadcrumb"><a href="<?= e(url('index.php')) ?>"></a> </div>
    <h1>About TrueCare</h1>
    <p>Raising the standard for residential hygiene, transparent scheduling, and trustworthy home service professionals.</p>
  </div>
</section>

<section class="section">
  <div class="container grid-2" style="align-items:center;gap:2.5rem;">
    <div>
      <span class="section-eyebrow">Who We Are</span>
      <h2>A Modern Platform Built Around Trust &amp; Clean Living</h2>
      <p>
        <strong>TrueCare</strong> is an online home cleaning services platform designed to replace unreliable phone inquiries and unclear pricing with structured, checklist-driven residential cleaning.
      </p>
      <p>
        Every service on TrueCare follows a clear hierarchy—from main cleaning categories down to specialized subcategories with defined inclusions, durations, and transparent pricing—so homeowners always know exactly what they are booking.
      </p>
      <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:1.5rem;">
        <a href="<?= e(url('services.php')) ?>" class="btn btn-primary">Explore Cleaning Services</a>
        <a href="<?= e(url('contact.php')) ?>" class="btn btn-secondary">Get in Touch</a>
      </div>
    </div>
    <div>
      <img src="<?= e(asset('images/about-team.svg')) ?>" alt="TrueCare Quality and Safety" style="border-radius:20px;box-shadow:var(--shadow-md);">
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container grid-2">
    <div class="card card-body">
      <span class="section-eyebrow">Our Mission</span>
      <h3>Making Hygienic Homes Effortless</h3>
      <p>
        To deliver punctual, safe, and thoroughly standardized cleaning experiences that give families back their time while keeping indoor spaces healthy and allergen-free.
      </p>
    </div>
    <div class="card card-body">
      <span class="section-eyebrow">Our Vision</span>
      <h3>The Most Trusted Home Care Network</h3>
      <p>
        To become every household’s first choice for home hygiene by empowering skilled cleaning professionals with fair scheduling, clear job workflows, and verified customer recognition.
      </p>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow">Our Standards</span>
      <h2>Quality, Safety &amp; Customer Satisfaction</h2>
      <p>How TrueCare safeguards your home, belongings, and peace of mind during every appointment.</p>
    </div>

    <div class="grid-3">
      <div class="card card-body">
        <div class="icon-box">01</div>
        <h4>Our Service Commitment</h4>
        <p class="small">Structured room-by-room checklists ensure consistent results across Full Home, Kitchen, Bathroom, Upholstery, Carpet, Bedroom, and Living Room services.</p>
      </div>
      <div class="card card-body">
        <div class="icon-box">02</div>
        <h4>Quality &amp; Safety</h4>
        <p class="small">Background-verified workers equipped with color-coded microfiber cloths, HEPA vacuums, and biodegradable surface-safe cleansers.</p>
      </div>
      <div class="card card-body">
        <div class="icon-box">03</div>
        <h4>Customer Satisfaction</h4>
        <p class="small">Real-time status tracking from booking confirmation to completion, itemized invoices, and verified post-service customer reviews.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
