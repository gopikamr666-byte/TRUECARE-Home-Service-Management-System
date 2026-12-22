<?php
/**
 * TrueCare Database Connection (PDO Singleton)
 */

require_once __DIR__ . '/config.php';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error - TrueCare</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;padding:3rem;display:flex;justify-content:center;}'
            . '.box{max-width:620px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:2rem;box-shadow:0 10px 25px rgba(15,23,42,.08);}'
            . 'h1{color:#0f766e;margin-top:0;}code{background:#f1f5f9;padding:.2rem .45rem;border-radius:6px;}</style></head><body>'
            . '<div class="box"><h1>TrueCare Database Setup Required</h1>'
            . '<p>Could not connect to MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
            . '<ol><li>Ensure WampServer / MySQL service is running.</li>'
            . '<li>Import <code>database/truecare.sql</code> via phpMyAdmin.</li>'
            . '<li>Verify credentials in <code>includes/config.php</code>.</li></ol>'
            . '<p style="color:#64748b;font-size:.9rem;">Technical detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div></body></html>';
        exit;
    }
}
