<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/cart.php';
require_once __DIR__ . '/../config.php';

$session = authenticate();
$cart = getCart((int)$session['user_id']);
jsonResponse(['cart' => $cart, 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
?>
