<?php
// scripts/test_admin_auth.php
// Usage (CLI): php scripts/test_admin_auth.php admin@example.com "PasswordToTest"
// Runs a server-side password_verify test against the admins table.
// IMPORTANT: Run this from the server (CLI). Remove after debugging.

require_once __DIR__ . '/../includes/db.php'; // adjust path if needed

if (php_sapi_name() !== 'cli') {
    echo "Run from CLI: php scripts/test_admin_auth.php admin@example.com \"PasswordToTest\"\n";
    exit(1);
}

$email = $argv[1] ?? null;
$pass  = $argv[2] ?? null;

if (!$email || !$pass) {
    echo "Usage: php scripts/test_admin_auth.php admin@example.com \"PasswordToTest\"\n";
    exit(1);
}

if (!isset($pdo) || !$pdo) {
    echo "No DB connection (includes/db.php failed). Check .env and connection.\n";
    exit(1);
}

$stmt = $pdo->prepare("SELECT id,email,password,is_active FROM admins WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    echo "No admin found with email: {$email}\n";
    exit(0);
}

echo "Found admin id={$admin['id']} email={$admin['email']} is_active={$admin['is_active']}\n";
$hash = $admin['password'];
echo "Password hash (first 30 chars): " . substr($hash,0,30) . "...\n";

if (password_verify($pass, $hash)) {
    echo "password_verify(): SUCCESS — provided password matches hash.\n";
} else {
    echo "password_verify(): FAIL — provided password does NOT match hash.\n";
}