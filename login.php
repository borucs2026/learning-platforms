<?php
// Receives the login form (login.html).
require_once __DIR__.'/includes/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('login.html');
$email = trim($_POST['email'] ?? '');
$pass  = $_POST['password'] ?? '';
$st = db()->prepare('SELECT * FROM users WHERE email=? OR university_id=?');
$st->execute([$email, $email]);
$u = $st->fetch();
if ($u && password_verify($pass, $u['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $u['id'];
    flash('success', 'Welcome back, '.$u['full_name'].'!');
    $next = $_SESSION['after_login'] ?? '';
    unset($_SESSION['after_login']);
    // Only allow local .php pages (prevents open-redirect abuse)
    if (!preg_match('/^[A-Za-z0-9_]+\.php(\?[^\r\n]*)?$/', $next)) $next = 'dashboard.php';
    redirect($next);
}
redirect('login.html?error=invalid_login');
