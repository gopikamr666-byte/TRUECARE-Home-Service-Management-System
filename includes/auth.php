<?php
/**
 * TrueCare Authentication & Role-Based Access Control
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

function current_user(?PDO $pdo = null): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    static $cachedUser = null;
    if ($cachedUser !== null && (int)$cachedUser['id'] === (int)$_SESSION['user_id']) {
        return $cachedUser;
    }
    $pdo = $pdo ?? get_db();
    $stmt = $pdo->prepare('SELECT id, full_name, email, phone, role, status, profile_image, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active' || $user['role'] !== $_SESSION['user_role']) {
        logout_user(false);
        return null;
    }
    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Authenticate a user for a specific portal role using password_verify().
 *
 * @return array{ok: bool, user: ?array, error: string}
 */
function authenticate_login(
    PDO $pdo,
    string $email,
    string $password,
    string $expectedRole,
    string $invalidMessage,
    string $inactiveMessage
): array {
    $email = strtolower(trim($email));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        return ['ok' => false, 'user' => null, 'error' => $invalidMessage];
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || $user['role'] !== $expectedRole) {
        return ['ok' => false, 'user' => null, 'error' => $invalidMessage];
    }

    $storedHash = (string)($user['password_hash'] ?? '');
    if ($storedHash === '' || !password_verify($password, $storedHash)) {
        return ['ok' => false, 'user' => null, 'error' => $invalidMessage];
    }

    if ($user['status'] !== 'active') {
        return ['ok' => false, 'user' => null, 'error' => $inactiveMessage];
    }

    if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, (int)$user['id']]);
        $user['password_hash'] = $newHash;
    }

    login_user($user);
    return ['ok' => true, 'user' => $user, 'error' => ''];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
}

function logout_user(bool $destroySession = true): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    if ($destroySession && session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function dashboard_path_for_role(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'worker' => 'worker/dashboard.php',
        default => 'customer/dashboard.php',
    };
}

function redirect_to_dashboard(string $role): void
{
    redirect(dashboard_path_for_role($role));
}

function require_login(array $allowedRoles = []): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Please sign in to access this page.');
        $loginPage = (!empty($allowedRoles) && count($allowedRoles) === 1 && $allowedRoles[0] === 'admin')
            ? 'auth/admin-login.php'
            : ((!empty($allowedRoles) && count($allowedRoles) === 1 && $allowedRoles[0] === 'worker')
                ? 'auth/worker-login.php'
                : 'auth/login.php');
        redirect($loginPage);
    }

    if (!empty($allowedRoles) && !in_array($user['role'], $allowedRoles, true)) {
        set_flash('error', 'Access denied: you do not have permission to view that area.');
        redirect_to_dashboard($user['role']);
    }

    return $user;
}

function require_role(string $role): array
{
    return require_login([$role]);
}
