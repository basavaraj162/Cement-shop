<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/catalog.php';

$pincode = trim($_GET['pincode'] ?? '');
if (!$pincode) jsonResponse(['error' => 'Missing pincode'], 400);
$eta = getEtaByPincode($pincode);
jsonResponse(['eta_days' => $eta]);
?>
