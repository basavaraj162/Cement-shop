<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();
$user = require_login(false);

$productId = (int)($_POST['product_id'] ?? 0);
$qty = max(1, (int)($_POST['qty'] ?? 1));

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT id FROM carts WHERE user_id = :uid AND status = "active" ORDER BY id DESC LIMIT 1');
    $stmt->execute([':uid' => $user['id']]);
    $cart = $stmt->fetch();
    if (!$cart) {
        $pdo->prepare('INSERT INTO carts (user_id) VALUES (:uid)')->execute([':uid' => $user['id']]);
        $cartId = (int)$pdo->lastInsertId();
    } else { $cartId = (int)$cart['id']; }

    $stmt = $pdo->prepare('SELECT id, name, price_sale, tax_percent FROM products WHERE id = :pid AND is_active = 1');
    $stmt->execute([':pid' => $productId]);
    $p = $stmt->fetch();
    if (!$p) { throw new RuntimeException('Product not found'); }

    $stmt = $pdo->prepare('SELECT id, qty FROM cart_items WHERE cart_id = :cid AND product_id = :pid AND listing_id IS NULL');
    $stmt->execute([':cid' => $cartId, ':pid' => $productId]);
    $existing = $stmt->fetch();
    if ($existing) {
        $newQty = (int)$existing['qty'] + $qty;
        $pdo->prepare('UPDATE cart_items SET qty = :q WHERE id = :id')->execute([':q' => $newQty, ':id' => $existing['id']]);
    } else {
        $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, qty, price_snapshot) VALUES (:cid, :pid, :q, :price)')
            ->execute([':cid' => $cartId, ':pid' => $productId, ':q' => $qty, ':price' => $p['price_sale']]);
    }

    $pdo->commit();
    log_activity((int)$user['id'], 'cart_add', ['product_id' => $productId, 'qty' => $qty]);
    json_response(['message' => 'Added to cart']);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['error' => 'Unable to add to cart'], 400);
}
?>
