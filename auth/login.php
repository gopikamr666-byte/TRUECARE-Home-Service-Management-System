
<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = get_db();

if ($u = current_user($pdo)) {
    redirect_to_dashboard($u['role']);
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        'SELECT * FROM users WHERE email = ? AND role = "customer" LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid customer email or password.';
    } elseif ($user['status'] !== 'active') {
        $error = 'Your customer account has been deactivated. Please contact support.';
    } else {
        login_user($user);
        log_activity(
            $pdo,
            (int)$user['id'],
            'customer',
            'Customer Login',
            $user['full_name'] . ' logged in.'
        );
        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect('customer/dashboard.php');
    }
}

$pageTitle = 'Customer Login – TRUECARE';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <span class="section-eyebrow">Customer Portal</span>

        <h2>Customer Sign In</h2>

        <p class="small text-muted">
            Access your bookings, schedules, invoices, and reviews.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" data-loading>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="lEmail">
                    Email Address
                </label>

                <input
                    type="email"
                    id="lEmail"
                    name="email"
                    class="form-control"
                    value="<?= e($email) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="lPass">
                    Password
                </label>

                <input
                    type="password"
                    id="lPass"
                    name="password"
                    class="form-control"
                    required
                >
            </div>

            <div
                style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.15rem;"
                class="small"
            >
                <a
                    href="<?= e(url('auth/forgot-password.php')) ?>"
                    class="text-primary fw-600"
                >
                    Forgot Password?
                </a>

                <a
                    href="<?= e(url('auth/register.php')) ?>"
                    class="text-muted"
                >
                    Create account
                </a>
            </div>

            <button
                type="submit"
                class="btn btn-primary btn-lg"
                style="width:100%;"
            >
                Sign In as Customer
            </button>

        </form>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
