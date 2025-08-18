<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();

if (!rate_limit('signup', 10)) {
    json_response(['error' => 'Too many attempts'], 429);
}

$name = sanitize_string($_POST['name'] ?? '', 120);
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = sanitize_string($_POST['phone'] ?? '', 24);
$password = (string)($_POST['password'] ?? '');

if (!$name || !validate_email($email) || strlen($password) < 8) {
    json_response(['error' => 'Invalid input'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
    json_response(['error' => 'Email already registered'], 409);
}

$hash = hash_password($password);
$stmt = $pdo->prepare('INSERT INTO users (role, name, email, phone, password_hash) VALUES ("user", :name, :email, :phone, :ph)');
$stmt->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':ph' => $hash]);
$userId = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare('SELECT id, role, name, email, is_active FROM users WHERE id = :id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

$_SESSION['user'] = $user;
session_regenerate_id(true);
log_activity($userId, 'signup', ['email' => $email]);

json_response(['message' => 'Signup successful', 'user' => $user]);
?>
