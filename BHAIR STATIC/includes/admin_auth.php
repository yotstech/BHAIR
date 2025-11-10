<?php
// includes/admin_auth.php
// Admin authentication helpers that use the admins table.
// Include after includes/db.php and session_start().

function admin_login($email, $password) {
    global $pdo;
    if (!$pdo) return false;
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = :email AND is_active = 1 LIMIT 1");
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password'])) {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_role'] = $admin['role'];
        // update last_login
        try {
            $upd = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id");
            $upd->execute([':id' => $admin['id']]);
        } catch (Exception $e) {
            // ignore
        }
        return true;
    }
    return false;
}

function is_admin() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return isset($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] > 0;
}

function require_admin() {
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

function admin_logout() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['admin_role']);
    session_regenerate_id(true);
}