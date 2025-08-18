<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';

requirePost();
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
if (!$email || !$password) {
    jsonResponse(['error' => 'Missing fields'], 400);
}
$ok = login($email, $password);
jsonResponse(['ok' => true, 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
?>
