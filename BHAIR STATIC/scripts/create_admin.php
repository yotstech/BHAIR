<?php
// scripts/create_admin.php
// Usage (CLI): php scripts/create_admin.php "Admin Name" "admin@example.com" "StrongPassword"
// Creates or updates an admin row in the admins table.
// IMPORTANT: run on server CLI only and delete the file after use.

require_once __DIR__ . '/../includes/db.php';

if (php_sapi_name() !== 'cli') {
    echo "Run from CLI: php scripts/create_admin.php \"Name\" \"email@example.com\" \"Password\"\n";
    exit(1);
}

$name  = $argv[1] ?? null;
$email = $argv[2] ?? null;
$pass  = $argv[3] ?? null;

if (!$name || !$email || !$pass) {
    echo "Usage: php scripts/create_admin.php \"Admin Name\" \"admin@example.com\" \"StrongPassword\"\n";
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Invalid email address.\n";
    exit(1);
}
if (!isset($pdo) || !$pdo) {
    echo "Database connection not available. Check includes/db.php\n";
    exit(1);
}

$hash = password_hash($pass, PASSWORD_DEFAULT);

try {
    // check if admin exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $upd = $pdo->prepare("UPDATE admins SET name = :name, password = :password, is_active = 1 WHERE id = :id");
        $upd->execute([
            ':name' => $name,
            ':password' => $hash,
            ':id' => $existing['id']
        ]);
        echo "Updated existing admin: {$email}\n";
    } else {
        $ins = $pdo->prepare("INSERT INTO admins (name, email, password, role, is_active) VALUES (:name,:email,:password,'admin',1)");
        $ins->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hash
        ]);
        echo "Created admin user: {$email}\n";
    }

    echo "Done. DELETE scripts/create_admin.php after use for security.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}