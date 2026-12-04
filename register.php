<?php
// Receives the register form (register.html).
require_once __DIR__.'/includes/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('register.html');
$name       = trim($_POST['full_name'] ?? '');
$uid        = trim($_POST['university_id'] ?? '');
$email      = trim($_POST['email'] ?? '');
$password   = $_POST['password'] ?? '';
$confirm    = $_POST['confirm'] ?? '';
$department = trim($_POST['department'] ?? '');
$otherDept  = $_POST['other_department'] ?? '';
if ($department === '__other__') $department = $otherDept; // department not in the list: the user typed it
$role       = $_POST['role'] ?? 'student';
if (!in_array($role, ['student','instructor'], true)) $role = 'student';
if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || !preg_match('/\d/', $password)) {
    redirect('register.html?error=invalid_input');
}
if (!preg_match('/^\d{3,20}$/', $uid)) redirect('register.html?error=invalid_id');
if ($password !== $confirm) redirect('register.html?error=password_mismatch');
// Any department can register. A listed one keeps its official spelling; a new one is added to the departments list.
$official = resolve_department($department);
if ($official === false) redirect('register.html?error=invalid_department');
$department = $official;
$c = db()->prepare('SELECT email, university_id FROM users WHERE email=? OR university_id=?'); $c->execute([$email, $uid]);
if ($row = $c->fetch()) redirect('register.html?error='.(strcasecmp($row['email'], $email) === 0 ? 'email_exists' : 'id_exists'));
try {
    $s = db()->prepare('INSERT INTO users(full_name,email,university_id,password_hash,role,department) VALUES(?,?,?,?,?,?)');
    $s->execute([$name, $email, $uid, password_hash($password, PASSWORD_DEFAULT), $role, $department]);
} catch (PDOException $e) {
    redirect('register.html?error=email_exists');
}
redirect('login.html?success=registered');
