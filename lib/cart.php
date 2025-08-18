<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

function ensureActiveCart(int $userId): int {
    $pdo = db();
    $sel = $pdo->prepare('SELECT id FROM carts WHERE user_id = ? AND status = "active" ORDER BY id DESC LIMIT 1');
    $sel->execute([$userId]);
    $row = $sel->fetch();
    if ($row) {
        $upd = $pdo->prepare('UPDATE carts SET updated_at = NOW() WHERE id = ?');
        $upd->execute([(int)$row['id']]);
        return (int)$row['id'];
    }
    $ins = $pdo->prepare('INSERT INTO carts (user_id, status, updated_at) VALUES (?, "active", NOW())');
    $ins->execute([$userId]);
    return (int)$pdo->lastInsertId();
}

function addToCart(int $userId, int $productId, int $quantity): array {
    $pdo = db();
    $cartId = ensureActiveCart($userId);
    $quantity = max(1, $quantity);
    $pdo->beginTransaction();
    try {
        $chk = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? FOR UPDATE');
        $chk->execute([$cartId, $productId]);
        $row = $chk->fetch();
        if ($row) {
            $newQty = (int)$row['quantity'] + $quantity;
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            $upd->execute([$newQty, (int)$row['id']]);
        } else {
            $ins = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
            $ins->execute([$cartId, $productId, $quantity]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return getCart($userId);
}

function updateCartItem(int $userId, int $productId, int $quantity): array {
    $pdo = db();
    $cartId = ensureActiveCart($userId);
    if ($quantity <= 0) {
        $del = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $del->execute([$cartId, $productId]);
        return getCart($userId);
    }
    $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?');
    $upd->execute([$quantity, $cartId, $productId]);
    return getCart($userId);
}

function removeCartItem(int $userId, int $productId): array {
    $pdo = db();
    $cartId = ensureActiveCart($userId);
    $del = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
    $del->execute([$cartId, $productId]);
    return getCart($userId);
}

function getCart(int $userId): array {
    $pdo = db();
    $cartId = ensureActiveCart($userId);
    $stmt = $pdo->prepare('SELECT ci.product_id, ci.quantity, p.name, p.brand, p.grade, p.option_type, p.price_inr, p.tax_percent, i.stock_qty FROM cart_items ci JOIN products p ON p.id = ci.product_id LEFT JOIN inventory i ON i.product_id = p.id WHERE ci.cart_id = ?');
    $stmt->execute([$cartId]);
    $items = [];
    $subtotal = 0.0;
    $taxTotal = 0.0;
    while ($row = $stmt->fetch()) {
        $line = (float)$row['price_inr'] * (int)$row['quantity'];
        $tax = $line * ((float)$row['tax_percent'] / 100.0);
        $subtotal += $line;
        $taxTotal += $tax;
        $items[] = [
            'product_id' => (int)$row['product_id'],
            'name' => $row['name'],
            'brand' => $row['brand'],
            'grade' => $row['grade'],
            'option_type' => $row['option_type'],
            'price_inr' => (float)$row['price_inr'],
            'tax_percent' => (float)$row['tax_percent'],
            'quantity' => (int)$row['quantity'],
            'stock_qty' => isset($row['stock_qty']) ? (int)$row['stock_qty'] : 0,
            'line_total' => round($line, 2),
        ];
    }
    $grand = round($subtotal + $taxTotal, 2);
    return [
        'cart_id' => $cartId,
        'items' => $items,
        'subtotal' => round($subtotal, 2),
        'tax' => round($taxTotal, 2),
        'grand_total' => $grand,
    ];
}

?>
