<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$pdo = db();
$stmt = $pdo->prepare('SELECT id, status, amount_total, created_at FROM orders WHERE user_id = :uid ORDER BY id DESC LIMIT 200');
$stmt->execute([':uid' => $user['id']]);
json_response(['items' => $stmt->fetchAll()]);
?>
