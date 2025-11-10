<?php
// admin/login.php (debug-friendly example)
// - Requires includes/db.php and includes/admin_auth.php (or includes/functions.php where admin_login() is defined)
// - Temporarily enables error display for debugging; remove/disable in production.

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin_auth.php'; // or functions.php that defines admin_login()
session_start();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $errors[] = 'Email and password are required.';
    } else {
        // optional CSRF check if you use csrf_token
        if (!empty($_POST['csrf_token']) && function_exists('verify_csrf')) {
            if (!verify_csrf($_POST['csrf_token'])) {
                $errors[] = 'Invalid CSRF token.';
            }
        }

        if (empty($errors)) {
            if (admin_login($email, $password)) {
                // Login successful
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Invalid credentials or account inactive.';
            }
        }
    }
}
$csrf = function_exists('csrf_token') ? csrf_token() : '';
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title></head>
<body>
  <h1>Admin Login</h1>
  <?php if ($errors): ?>
    <div style="color:red"><ul><?php foreach ($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?></ul></div>
  <?php endif; ?>
  <form method="post" action="login.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <label>Email<br><input type="email" name="email" required></label><br>
    <label>Password<br><input type="password" name="password" required></label><br>
    <button type="submit">Sign In</button>
  </form>
</body>
</html>