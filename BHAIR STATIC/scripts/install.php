<?php
// scripts/install.php
// Usage (CLI): php scripts/install.php admin@example.com "Admin Name" [optional_password]
// If optional_password omitted, a secure random password will be generated and printed.
// IMPORTANT: remove this file after use.

$root = dirname(__DIR__);
require_once $root . '/includes/db.php';

if (php_sapi_name() !== 'cli') {
    echo "This installer must be run from the command line.\n";
    exit(1);
}

$email = $argv[1] ?? null;
$name  = $argv[2] ?? null;
$pass  = $argv[3] ?? null;

if (!$email || !$name) {
    echo "Usage: php scripts/install.php admin@example.com \"Admin Name\" [password]\n";
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Invalid email.\n";
    exit(1);
}

if (!$pass) {
    // generate secure password
    $pass = bin2hex(random_bytes(6)); // 12 hex chars ~ moderate strength
    $generated = true;
} else {
    $generated = false;
}

// Ensure DB connection
if (!isset($pdo) || !$pdo) {
    echo "Cannot connect to DB. Check .env and includes/db.php\n";
    exit(1);
}

// Load schema and run
$schemaFile = $root . '/db/schema.sql';
if (!file_exists($schemaFile)) {
    echo "Schema file not found at db/schema.sql\n";
    exit(1);
}

try {
    $sql = file_get_contents($schemaFile);
    // split by semicolon to run separate statements
    $stmts = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($stmts as $stmt) {
        if ($stmt === '') continue;
        $pdo->exec($stmt);
    }

    // create or update admin
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();

    if ($row) {
        $upd = $pdo->prepare("UPDATE users SET name = :name, password = :pass, role = 'admin' WHERE id = :id");
        $upd->execute([':name' => $name, ':pass' => $hash, ':id' => $row['id']]);
        echo "Updated existing user as admin: {$email}\n";
    } else {
        $ins = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (:name,:email,:pass,'admin')");
        $ins->execute([':name' => $name, ':email' => $email, ':pass' => $hash]);
        echo "Created admin user: {$email}\n";
    }

    // optional: seed sample products if none exist
    $c = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    if ($c == 0) {
        $seed = [
            ['name'=>'B Hair Luxe Serum','description'=>'Lightweight serum for shine','price'=>29.00,'image'=>'placeholder.png','category'=>'Treatments','featured'=>1],
            ['name'=>'B Hair Volumizing Spray','description'=>'Adds body and lift','price'=>24.50,'image'=>'placeholder.png','category'=>'Styling','featured'=>1],
            ['name'=>'B Hair Thermal Brush','description'=>'Professional heat-resistant brush','price'=>39.99,'image'=>'placeholder.png','category'=>'Tools','featured'=>0],
        ];
        $stmt = $pdo->prepare("INSERT INTO products (name,description,price,image,category,featured) VALUES (:name,:description,:price,:image,:category,:featured)");
        foreach ($seed as $p) $stmt->execute($p);
        echo "Seeded sample products.\n";
    }

    echo "Installation complete.\n";
    if ($generated) {
        echo "Generated admin password for {$email}: {$pass}\n";
    } else {
        echo "Admin password was set to the provided value.\n";
    }
    echo "IMPORTANT: delete scripts/install.php after use and ensure .env is set correctly.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}