<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/cart.php';
require_once __DIR__ . '/../config.php';

requirePost();
requireCsrf();
$session = authenticate();
$productId = (int)($_POST['product_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 1);
if ($productId <= 0) jsonResponse(['error' => 'Invalid product'], 400);
$cart = updateCartItem((int)$session['user_id'], $productId, $quantity);
jsonResponse(['ok' => true, 'cart' => $cart]);
?>
