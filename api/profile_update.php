<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();
$user = require_login(false);

$name = sanitize_string($_POST['name'] ?? '', 120);
$phone = sanitize_string($_POST['phone'] ?? '', 24);
$company = sanitize_string($_POST['company'] ?? '', 160);
$gstin = sanitize_string($_POST['gstin'] ?? '', 32);

if (!$name) {
    json_response(['error' => 'Name is required'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('UPDATE users SET name = :n, phone = :p, company = :c, gstin = :g WHERE id = :id');
$stmt->execute([':n' => $name, ':p' => $phone, ':c' => $company, ':g' => $gstin, ':id' => $user['id']]);

$_SESSION['user']['name'] = $name;
$_SESSION['user']['phone'] = $phone;

log_activity((int)$user['id'], 'profile_update', []);
json_response(['message' => 'Profile updated']);
?>
