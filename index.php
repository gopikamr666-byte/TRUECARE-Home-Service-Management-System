
<?php
$pageTitle = 'TRUECARE – Trusted Home Cleaning Services';
$activeNav = 'home';

require_once __DIR__ . '/includes/header.php';

$pdo = get_db();

// Active categories with active subcategory counts
$categories = $pdo->query(
    "SELECT c.*, COUNT(s.id) AS subcategory_count
     FROM service_categories c
     LEFT JOIN service_subcategories s
        ON s.category_id = c.id AND s.status = 'active'
     WHERE c.status = 'active'
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

// Popular services
$popularServices = $pdo->query(
    "SELECT s.*, c.name AS category_name, c.slug AS category_slug,
            COALESCE(AVG(r.rating), 5.0) AS avg_rating,
            COUNT(r.id) AS review_count
     FROM service_subcategories s
     INNER JOIN service_categories c ON c.id = s.category_id
     LEFT JOIN reviews r
        ON r.subcategory_id = s.id AND r.status = 'approved'
     WHERE s.status = 'active' AND c.status = 'active'
     GROUP BY s.id
     ORDER BY s.id ASC
     LIMIT 6"
)->fetchAll();

// Approved customer reviews
$reviews = $pdo->query(
    "SELECT r.*, u.full_name AS customer_name, u.profile_image,
            s.name AS service_name, c.name AS category_name
     FROM reviews r
     INNER JOIN users u ON u.id = r.customer_id
     INNER JOIN service_subcategories s ON s.id = r.subcategory_id
     INNER JOIN service_categories c ON c.id = s.category_id
     WHERE r.status = 'approved'
     ORDER BY r.created_at DESC
     LIMIT 6"
)->fetchAll();

// Platform statistics
$completedCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'Completed'"
)->fetchColumn();

$workerCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'worker' AND status = 'active'"
)->fetchColumn();

$subCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM service_subcategories WHERE status = 'active'"
)->fetchColumn();
?>

<!-- HERO -->
<section class="tc-hero">
    <div class="container tc-hero-grid">
        <div class="tc-hero-content reveal">
            <span class="tc-eyebrow">
                <span class="tc-eyebrow-dot"></span>
                YOUR HOME, OUR CARE
            </span>

            <h1>
                A Cleaner Home.<br>
                <span> A Happier You.</span>
            </h1>

            <p class="tc-hero-description">
                Enjoy a spotless home without the stress. Book trusted cleaning
                professionals for every corner of your home with just a few clicks.
            </p>

            <div class="tc-hero-actions">
                <a href="<?= e(url('customer/bookings/create.php')) ?>"
                   class="btn btn-primary btn-lg">
                    Book a Cleaning <span aria-hidden="true">→</span>
                </a>

                <a href="<?= e(url('services.php')) ?>"
                   class="btn btn-secondary btn-lg">
                    Explore Services
                </a>
            </div>

            <!-- <div class="tc-hero-trust">
                <div class="tc-trust-avatars" aria-hidden="true">
                    <span>✓</span>
                    <span>✓</span>
                    <span>✓</span>
                </div>
                <div>
                    <strong>Trusted cleaning care</strong>
                    <small>Professional service for your home</small>
                </div>
            </div> -->
        </div>

        <div class="tc-hero-image-wrap reveal">
            <div class="tc-hero-image">
                <img
                    src="<?= e(asset('images/hero-cleaning.svg')) ?>"
                    alt="Professional home cleaning service">
            </div>

            <div class="tc-floating-card tc-floating-top">
                <span class="tc-floating-icon">✓</span>
                <div>
                    <strong>Trusted Professionals</strong>
                    <small>Quality you can count on</small>
                </div>
            </div>

            <div class="tc-floating-card tc-floating-bottom">
                <span class="tc-floating-star">★</span>
                <div>
                    <strong>Excellent Care</strong>
                    <small>Every room, every time</small>
                </div>
            </div>
        </div>
    </div>
<!-- 
    <div class="container">
        <div class="tc-stats">
            <div class="tc-stat">
                <strong><?= count($categories) ?></strong>
                <span>Cleaning Categories</span>
            </div>
            <div class="tc-stat">
                <strong><?= $subCount ?></strong>
                <span>Available Services</span>
            </div>
            <div class="tc-stat">
                <strong><?= $workerCount ?></strong>
                <span>Active Professionals</span>
            </div>
            <div class="tc-stat">
                <strong><?= $completedCount ?></strong>
                <span>Completed Bookings</span>
            </div>
        </div>
    </div> -->
</section>

<!-- CATEGORIES -->
<section class="section tc-section">
    <div class="container">
        <div class="tc-section-heading">
            <div>
                <span class="section-eyebrow">EXPLORE OUR SERVICES</span>
                <h2>Cleaning Solutions for Every Space</h2>
                <p>
                    From everyday cleaning to detailed deep cleaning,
                    find the right service for your home.
                </p>
            </div>

            <a href="<?= e(url('services.php')) ?>" class="tc-text-link">
                View all categories →
            </a>
        </div>

        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <p>No cleaning categories are available right now.</p>
            </div>
        <?php else: ?>
            <div class="grid-3 tc-category-grid">
                <?php foreach (array_slice($categories, 0, 3) as $cat): ?>
                    <article class="card tc-category-card">
                        <a href="<?= e(url('category-services.php?category=' . urlencode($cat['slug']))) ?>"
                           class="tc-card-image">
                            <img src="<?= e(url($cat['image'])) ?>"
                                 alt="<?= e($cat['name']) ?>">
                            <span class="tc-image-count">
                                <?= (int) $cat['subcategory_count'] ?> Services
                            </span>
                        </a>

                        <div class="tc-category-content">
                            <h3><?= e($cat['name']) ?></h3>
                            <p><?= e($cat['description']) ?></p>

                            <a href="<?= e(url('category-services.php?category=' . urlencode($cat['slug']))) ?>"
                               class="tc-card-link">
                                Explore services <span>→</span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- WHY TRUECARE -->
<section class="section tc-section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">WHY TRUECARE</span>
            <h2>Care You Can Trust</h2>
            <p>
                We make home cleaning simple, reliable and convenient
                from booking to completion.
            </p>
        </div>

        <div class="grid-4 tc-feature-grid">
            <article class="tc-feature-card">
                <div class="tc-feature-icon">✓</div>
                <h3>Trusted Professionals</h3>
                <p>
                    Cleaning professionals committed to quality,
                    care and reliable service.
                </p>
            </article>

            <article class="tc-feature-card">
                <div class="tc-feature-icon">✦</div>
                <h3>Quality Cleaning</h3>
                <p>
                    Careful cleaning with attention to detail
                    for a fresher living space.
                </p>
            </article>

            <article class="tc-feature-card">
                <div class="tc-feature-icon">◷</div>
                <h3>Easy Scheduling</h3>
                <p>
                    Choose a convenient date and available time
                    slot for your cleaning appointment.
                </p>
            </article>

            <article class="tc-feature-card">
                <div class="tc-feature-icon">₹</div>
                <h3>Clear Pricing</h3>
                <p>
                    View service prices before booking and
                    access your booking details and invoices.
                </p>
            </article>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="section section-alt tc-section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">SIMPLE & CONVENIENT</span>
            <h2>How It Works</h2>
            <p>Getting your home cleaned is just four simple steps away.</p>
        </div>

        <div class="grid-4 tc-process-grid">
            <article class="tc-process-card">
                <span class="tc-process-number">01</span>
                <h3>Choose a Service</h3>
                <p>Explore categories and select the cleaning service you need.</p>
            </article>

            <article class="tc-process-card">
                <span class="tc-process-number">02</span>
                <h3>Book Your Slot</h3>
                <p>Select your preferred date, time and service address.</p>
            </article>

            <article class="tc-process-card">
                <span class="tc-process-number">03</span>
                <h3>Get Your Service</h3>
                <p>Your booking is handled by an assigned cleaning professional.</p>
            </article>

            <article class="tc-process-card">
                <span class="tc-process-number">04</span>
                <h3>Enjoy & Review</h3>
                <p>Enjoy your cleaner home and share your feedback.</p>
            </article>
        </div>
    </div>
</section>

<!-- CUSTOMER REVIEWS -->
<section class="section tc-section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">CUSTOMER EXPERIENCES</span>
            <h2>What Our Customers Say</h2>
            <p>Feedback from customers who have experienced our services.</p>
        </div>

        <?php if (empty($reviews)): ?>
            <div class="empty-state">
                <p class="text-muted">
                    Customer reviews will appear here after reviews are approved.
                </p>
            </div>
        <?php else: ?>
            <div class="grid-3 tc-review-grid">
                <?php foreach ($reviews as $rev): ?>
                    <article class="card tc-review-card">
                        <div class="tc-review-top">
                            <?= render_stars((int) $rev['rating']) ?>
                            <span><?= e(format_date($rev['created_at'])) ?></span>
                        </div>

                        <p class="tc-review-message">
                            “<?= e($rev['review_message']) ?>”
                        </p>

                        <div class="tc-review-author">
                            <img
                                src="<?= e(url($rev['profile_image'] ?: 'assets/images/default-avatar.svg')) ?>"
                                alt="<?= e($rev['customer_name']) ?>">

                            <div>
                                <strong><?= e($rev['customer_name']) ?></strong>
                                <small>
                                    <?= e($rev['service_name']) ?>
                                    · <?= e($rev['category_name']) ?>
                                </small>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
