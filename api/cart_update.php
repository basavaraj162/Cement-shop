<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();
$user = require_login(false);

$itemId = (int)($_POST['item_id'] ?? 0);
$qty = max(0, (int)($_POST['qty'] ?? 0));

$pdo = db();
$stmt = $pdo->prepare('SELECT c.user_id FROM cart_items ci INNER JOIN carts c ON c.id = ci.cart_id WHERE ci.id = :id');
$stmt->execute([':id' => $itemId]);
$row = $stmt->fetch();
if (!$row || (int)$row['user_id'] !== (int)$user['id']) { json_response(['error' => 'Not found'], 404); }

if ($qty === 0) {
    $pdo->prepare('DELETE FROM cart_items WHERE id = :id')->execute([':id' => $itemId]);
} else {
    $pdo->prepare('UPDATE cart_items SET qty = :q WHERE id = :id')->execute([':q' => $qty, ':id' => $itemId]);
}

log_activity((int)$user['id'], 'cart_update', ['item_id' => $itemId, 'qty' => $qty]);
json_response(['message' => 'Cart updated']);
?>
