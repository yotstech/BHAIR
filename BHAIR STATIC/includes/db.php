<?php
// includes/db.php
// Loads DB credentials from environment (.env) and returns $pdo
// Note: ensure .env in project root is not world-readable and is NOT committed to git.

ini_set('display_errors', 0);
error_reporting(0);

function load_env($path = __DIR__ . '/../.env') {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (!strpos($line, '=')) continue;
        list($key, $val) = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if ($val === '') continue;
        if (getenv($key) === false) putenv("$key=$val");
        // also set $_ENV and $_SERVER for compatibility
        $_ENV[$key] = $val;
        $_SERVER[$key] = $val;
    }
}

// load .env if present
load_env();

$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_name = getenv('DB_NAME') ?: 'bhair';
$db_user = getenv('DB_USER') ?: 'bhair_user';
$db_pass = getenv('DB_PASS') ?: 'change_me';
$db_charset = getenv('DB_CHARSET') ?: 'utf8mb4';

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    // In production, do not echo errors. Log them instead.
    error_log("DB connection error: " . $e->getMessage());
    $pdo = null;
}