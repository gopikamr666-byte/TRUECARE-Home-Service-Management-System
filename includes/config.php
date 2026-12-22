<?php
/**
 * TrueCare Core Configuration
 * Automatically adapts BASE_URL for WampServer subdirectories or virtual hosts.
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('TRUECARE_SESSID');
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

// Database Credentials (WampServer Default: host=127.0.0.1, user=root, pass='')
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'truecare');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Settings
define('APP_NAME', 'TRUECARE');
define('APP_TAGLINE', 'Online Home Cleaning Services Platform');
define('CURRENCY_SYMBOL', '$');
define('SUPPORT_EMAIL', 'support@truecare.com');
define('SUPPORT_PHONE', '+1 (800) 555-0199');
define('COMPANY_ADDRESS', '450 CleanWay Boulevard, Suite 200, Austin, TX 78701');
define('ONLINE_PAYMENT_ENABLED', false); // Keep false unless a verified live gateway is integrated

// Paths
define('ROOT_PATH', dirname(__DIR__));

// Auto-detect BASE_URL relative to DOCUMENT_ROOT
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$appRoot = str_replace('\\', '/', realpath(ROOT_PATH));
$basePath = '';
if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
    $basePath = substr($appRoot, strlen($docRoot));
}
$basePath = rtrim($basePath, '/');
define('BASE_URL', $basePath);
