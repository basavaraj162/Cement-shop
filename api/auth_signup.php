<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';

requirePost();
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
if (!$name || !$email || !$password) {
    jsonResponse(['error' => 'Missing fields'], 400);
}
$user = signup($name, $email, $password, $phone ?: null);
jsonResponse(['ok' => true, 'user' => $user]);
?>
