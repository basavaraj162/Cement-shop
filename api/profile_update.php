<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';

requirePost();
requireCsrf();
$session = authenticate();
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '') ?: null;
$gstin = trim($_POST['gstin'] ?? '') ?: null;
if (!$name) jsonResponse(['error' => 'Name is required'], 400);
updateProfile((int)$session['user_id'], $name, $phone, $gstin);
jsonResponse(['ok' => true]);
?>
