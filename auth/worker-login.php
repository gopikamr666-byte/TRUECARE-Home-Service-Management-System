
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
        'SELECT * FROM users WHERE email = ? AND role = "worker" LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid worker email or password.';
    } elseif ($user['status'] !== 'active') {
        $error = 'Your worker account is currently inactive. Contact the TrueCare administrator.';
    } else {
        login_user($user);
        log_activity(
            $pdo,
            (int)$user['id'],
            'worker',
            'Worker Login',
            $user['full_name'] . ' signed in.'
        );
        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect('worker/dashboard.php');
    }
}

$pageTitle = 'Worker Login – TRUECARE';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <span class="section-eyebrow">Service Staff Portal</span>

        <h2>Worker Sign In</h2>

        <p class="small text-muted">
            View assigned bookings, accept jobs, update progress,
            and track earnings.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" data-loading>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="wEmail">
                    Worker Email
                </label>

                <input
                    type="email"
                    id="wEmail"
                    name="email"
                    class="form-control"
                    value="<?= e($email) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="wPass">
                    Password
                </label>

                <input
                    type="password"
                    id="wPass"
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
                Sign In as Worker
            </button>

        </form>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
