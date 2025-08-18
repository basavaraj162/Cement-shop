<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();

if (!rate_limit('signin', 20)) {
    json_response(['error' => 'Too many attempts'], 429);
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if (!validate_email($email) || $password === '') {
    json_response(['error' => 'Invalid credentials'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id, role, name, email, password_hash, is_active FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();
if (!$user || !$user['is_active'] || !verify_password($password, $user['password_hash'])) {
    log_activity(null, 'signin_failed', ['email' => $email]);
    json_response(['error' => 'Invalid credentials'], 401);
}

unset($user['password_hash']);
$_SESSION['user'] = $user;
session_regenerate_id(true);
log_activity((int)$user['id'], 'signin', []);

json_response(['message' => 'Signed in', 'user' => $user]);
?>
