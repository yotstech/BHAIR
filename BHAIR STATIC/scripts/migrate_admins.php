<?php
// scripts/migrate_admins.php
// Copies users with role='admin' into admins table (if not present).
// Run from CLI: php scripts/migrate_admins.php
// Afterwards, delete this file.

require_once __DIR__ . '/../includes/db.php';

if (php_sapi_name() !== 'cli') {
    echo "Run from CLI: php scripts/migrate_admins.php\n";
    exit(1);
}
if (!isset($pdo) || !$pdo) {
    echo "Database connection not available. Check includes/db.php\n";
    exit(1);
}

try {
    $stmt = $pdo->query("SELECT id, name, email, password, role, created_at FROM users WHERE role = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($admins)) {
        echo "No admin rows found in users table. Nothing to migrate.\n";
        exit(0);
    }

    $check  = $pdo->prepare("SELECT id FROM admins WHERE email = :email LIMIT 1");
    $insert = $pdo->prepare("INSERT INTO admins (name, email, password, role, created_at) VALUES (:name, :email, :password, :role, :created_at)");

    $migrated = 0;
    foreach ($admins as $a) {
        $check->execute([':email' => $a['email']]);
        if ($check->fetch()) {
            echo "Skipping (already exists in admins): {$a['email']}\n";
            continue;
        }
        $insert->execute([
            ':name' => $a['name'],
            ':email' => $a['email'],
            ':password' => $a['password'], // assuming already hashed
            ':role' => $a['role'],
            ':created_at' => $a['created_at']
        ]);
        echo "Migrated: {$a['email']}\n";
        $migrated++;
    }

    echo "Done. Migrated {$migrated} admin(s). Remove this script after verification.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}