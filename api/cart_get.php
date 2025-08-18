<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$pdo = db();

$stmt = $pdo->prepare('SELECT id FROM carts WHERE user_id = :uid AND status = "active" ORDER BY id DESC LIMIT 1');
$stmt->execute([':uid' => $user['id']]);
$cart = $stmt->fetch();
if (!$cart) { json_response(['items' => [], 'summary' => ['subtotal' => 0, 'tax' => 0, 'total' => 0]]); }

$cartId = (int)$cart['id'];
$stmt = $pdo->prepare('SELECT ci.id, ci.qty, ci.price_snapshot, p.id as product_id, p.name, p.sku, p.brand, p.tax_percent FROM cart_items ci LEFT JOIN products p ON p.id = ci.product_id WHERE ci.cart_id = :cid');
$stmt->execute([':cid' => $cartId]);
$items = $stmt->fetchAll();

$subtotal = 0.0; $tax = 0.0; $total = 0.0;
foreach ($items as &$it) {
    $line = $it['qty'] * $it['price_snapshot'];
    $lineTax = $line * ((float)$it['tax_percent']) / 100.0;
    $subtotal += $line;
    $tax += $lineTax;
}
$total = $subtotal + $tax;

json_response(['items' => $items, 'summary' => ['subtotal' => round($subtotal,2), 'tax' => round($tax,2), 'total' => round($total,2)]]);
?>
