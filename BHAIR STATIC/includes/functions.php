<?php
// includes/functions.php
// Common helpers for B Hair
// NOTE: This file is an updated copy that uses a separate `admins` table for admin auth.
// Include it after includes/db.php (which produces $pdo).

if (!isset($pdo)) {
    // If no PDO, functions will fallback gracefully in limited modes.
    $pdo = null;
}

function esc($s) {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// CSRF helpers
function csrf_token() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf($token) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Product utilities (unchanged)
function get_products($opts = []) {
    global $pdo;
    if (!$pdo) return []; // no db
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    if (!empty($opts['category'])) {
        $sql .= " AND category = :category";
        $params[':category'] = $opts['category'];
    }
    if (!empty($opts['exclude_id'])) {
        $sql .= " AND id != :exclude_id";
        $params[':exclude_id'] = $opts['exclude_id'];
    }
    if (!empty($opts['featured'])) {
        $sql .= " AND featured = 1";
    }
    if (!empty($opts['sort'])) {
        if ($opts['sort'] === 'price_asc') $sql .= " ORDER BY price ASC";
        elseif ($opts['sort'] === 'price_desc') $sql .= " ORDER BY price DESC";
        else $sql .= " ORDER BY id DESC";
    } else {
        $sql .= " ORDER BY id DESC";
    }
    if (!empty($opts['limit'])) {
        $sql .= " LIMIT :limit";
        $params[':limit'] = (int)$opts['limit'];
        if (isset($opts['offset'])) {
            $sql .= " OFFSET :offset";
            $params[':offset'] = (int)$opts['offset'];
        }
    } elseif (isset($opts['offset'])) {
        $sql .= " LIMIT 12 OFFSET :offset";
        $params[':offset'] = (int)$opts['offset'];
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        if (is_int($v)) $stmt->bindValue($k, $v, PDO::PARAM_INT);
        else $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_product($id) {
    global $pdo;
    if (!$pdo) return null;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

function get_categories() {
    global $pdo;
    if (!$pdo) return [];
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != ''");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function add_product($data) {
    global $pdo;
    if (!$pdo) return false;
    $sql = "INSERT INTO products (name,description,price,image,category) VALUES (:name,:description,:price,:image,:category)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':name'=>$data['name'],
        ':description'=>$data['description'],
        ':price'=>$data['price'],
        ':image'=>$data['image'],
        ':category'=>$data['category']
    ]);
}

function update_product($id, $data) {
    global $pdo;
    if (!$pdo) return false;
    $sql = "UPDATE products SET name=:name, description=:description, price=:price, image=:image, category=:category WHERE id=:id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':name'=>$data['name'],
        ':description'=>$data['description'],
        ':price'=>$data['price'],
        ':image'=>$data['image'],
        ':category'=>$data['category'],
        ':id'=>$id
    ]);
}

function delete_product($id) {
    global $pdo;
    if (!$pdo) return false;
    $stmt = $pdo->prepare("DELETE FROM products WHERE id=:id");
    return $stmt->execute([':id'=>$id]);
}

// Orders and messages
function save_order($data) {
    global $pdo;
    if (!$pdo) return false;
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, name, email, phone, address, items, total) VALUES (:user_id,:name,:email,:phone,:address,:items,:total)");
    $ok = $stmt->execute([
        ':user_id' => $data['user_id'],
        ':name' => $data['name'],
        ':email' => $data['email'],
        ':phone' => $data['phone'],
        ':address' => $data['address'],
        ':items' => $data['items'],
        ':total' => $data['total']
    ]);
    if ($ok) return $pdo->lastInsertId();
    return false;
}

function get_orders() {
    global $pdo;
    if (!$pdo) return [];
    $stmt = $pdo->query("SELECT * FROM orders ORDER BY date DESC");
    return $stmt->fetchAll();
}

function save_message($data) {
    global $pdo;
    if (!$pdo) return false;
    $stmt = $pdo->prepare("INSERT INTO messages (name,email,message) VALUES (:name,:email,:message)");
    return $stmt->execute([
        ':name'=>$data['name'],
        ':email'=>$data['email'],
        ':message'=>$data['message']
    ]);
}

// -----------------------------
// Admin auth (NEW: uses `admins` table)
// -----------------------------
// Notes:
// - admin passwords must be password_hash() values (bcrypt/argon2).
// - session keys use admin_ prefix to avoid colliding with user sessions.
// - all admin routes should call require_admin().

function admin_login($email, $password) {
    global $pdo;
    if (!$pdo) return false;

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = :email AND is_active = 1 LIMIT 1");
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        // regenerate session id and set admin session variables
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_role'] = $admin['role'];

        // update last_login timestamp
        try {
            $upd = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id");
            $upd->execute([':id' => $admin['id']]);
        } catch (Exception $e) {
            // non-fatal - log or ignore
        }
        return true;
    }
    return false;
}

function is_admin() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return isset($_SESSION['admin_id']) && is_int((int)$_SESSION['admin_id']);
}

function require_admin() {
    if (!is_admin()) {
        // redirect to admin login - use relative path
        header('Location: login.php');
        exit;
    }
}

function admin_logout() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    // Unset admin session keys only
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['admin_role']);
    // optionally regenerate id
    session_regenerate_id(true);
}

// -----------------------------
// Backwards-compat: if you still need users table auth,
// keep existing user-related functions here (not overwritten).
// For example, function to get a normal user by id:
function get_user($id) {
    global $pdo;
    if (!$pdo) return null;
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}