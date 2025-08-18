<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();
$user = require_login(false);

$current = (string)($_POST['current_password'] ?? '');
$new = (string)($_POST['new_password'] ?? '');

if (strlen($new) < 8) {
    json_response(['error' => 'New password too short'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
$stmt->execute([':id' => $user['id']]);
$row = $stmt->fetch();
if (!$row || !verify_password($current, $row['password_hash'])) {
    json_response(['error' => 'Current password incorrect'], 400);
}

$hash = hash_password($new);
$stmt = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
$stmt->execute([':h' => $hash, ':id' => $user['id']]);
log_activity((int)$user['id'], 'password_change', []);
json_response(['message' => 'Password changed']);
?>
