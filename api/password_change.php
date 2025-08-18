<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';

requirePost();
requireCsrf();
$session = authenticate();
$current = $_POST['current_password'] ?? '';
$new = $_POST['new_password'] ?? '';
if (!$current || !$new) jsonResponse(['error' => 'Missing fields'], 400);
changePassword((int)$session['user_id'], $current, $new);
jsonResponse(['ok' => true]);
?>
