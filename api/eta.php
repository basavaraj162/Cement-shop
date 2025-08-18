<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$pin = sanitize_string($_GET['pincode'] ?? '', 12);
if (!$pin) { json_response(['error' => 'Missing pincode'], 400); }
$pdo = db();
$stmt = $pdo->prepare('SELECT eta_days, city, state FROM pincodes WHERE pincode = :p');
$stmt->execute([':p' => $pin]);
$row = $stmt->fetch();
$days = (int)($row['eta_days'] ?? 3);
json_response(['pincode' => $pin, 'eta_days' => $days, 'city' => $row['city'] ?? null, 'state' => $row['state'] ?? null]);
?>
