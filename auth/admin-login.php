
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
        'SELECT * FROM users WHERE email = ? AND role = "admin" LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid administrator credentials.';
    } elseif ($user['status'] !== 'active') {
        $error = 'Administrator account is inactive.';
    } else {
        login_user($user);
        log_activity(
            $pdo,
            (int)$user['id'],
            'admin',
            'Admin Login',
            'Administrator signed in.'
        );
        set_flash('success', 'Signed in to TrueCare Admin Control Center.');
        redirect('admin/dashboard.php');
    }
}

$pageTitle = 'Admin Login – TRUECARE';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <span class="section-eyebrow">Restricted Access</span>

        <h2>Administrator Login</h2>

        <p class="small text-muted">
            Manage categories, subcategories, bookings, workers,
            payments, and analytics.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" data-loading>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="aEmail">
                    Admin Email
                </label>

                <input
                    type="email"
                    id="aEmail"
                    name="email"
                    class="form-control"
                    value="<?= e($email) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="aPass">
                    Password
                </label>

                <input
                    type="password"
                    id="aPass"
                    name="password"
                    class="form-control"
                    required
                >
            </div>

            <div style="margin-bottom:1.1rem;" class="small">
                <a
                    href="<?= e(url('auth/forgot-password.php')) ?>"
                    class="text-primary fw-600"
                >
                    Forgot Password?
                </a>
            </div>

            <button
                type="submit"
                class="btn btn-primary btn-lg"
                style="width:100%;"
            >
                Sign In to Admin Dashboard
            </button>

        </form>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
