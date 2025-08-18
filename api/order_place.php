<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/orders.php';

requirePost();
requireCsrf();
$session = authenticate();
$payment = $_POST['payment_method'] ?? 'COD';
$gstin = trim($_POST['gstin'] ?? '') ?: null;
$billingId = (int)($_POST['billing_address_id'] ?? 0);
$shippingId = (int)($_POST['shipping_address_id'] ?? 0);
if (!$billingId || !$shippingId) jsonResponse(['error' => 'Address required'], 400);
$result = placeOrder((int)$session['user_id'], $payment, $gstin, $billingId, $shippingId);
jsonResponse(['ok' => true, 'order' => $result]);
?>
