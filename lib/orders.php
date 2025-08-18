<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/invoice.php';

function placeOrder(int $userId, string $paymentMethod, ?string $gstin, int $billingAddressId, int $shippingAddressId): array {
    $pdo = db();
    $cart = getCart($userId);
    if (empty($cart['items'])) {
        jsonResponse(['error' => 'Cart is empty'], 400);
    }
    $pdo->beginTransaction();
    try {
        // Stock check
        foreach ($cart['items'] as $it) {
            $s = $pdo->prepare('SELECT stock_qty FROM inventory WHERE product_id = ? FOR UPDATE');
            $s->execute([$it['product_id']]);
            $inv = $s->fetch();
            if (!$inv || (int)$inv['stock_qty'] < (int)$it['quantity']) {
                throw new RuntimeException('Insufficient stock for ' . $it['name']);
            }
        }

        $ins = $pdo->prepare('INSERT INTO orders (user_id, status, payment_method, total_amount, tax_amount, grand_total, gstin, billing_address_id, shipping_address_id, created_at) VALUES (?, "pending", ?, ?, ?, ?, ?, ?, ?, NOW())');
        $ins->execute([$userId, $paymentMethod, $cart['subtotal'], $cart['tax'], $cart['grand_total'], $gstin, $billingAddressId, $shippingAddressId]);
        $orderId = (int)$pdo->lastInsertId();

        $oi = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)');
        foreach ($cart['items'] as $it) {
            $oi->execute([$orderId, $it['product_id'], $it['quantity'], $it['price_inr'], $it['line_total']]);
            $upd = $pdo->prepare('UPDATE inventory SET stock_qty = stock_qty - ? , updated_at = NOW() WHERE product_id = ?');
            $upd->execute([$it['quantity'], $it['product_id']]);
        }

        // Convert cart
        $updCart = $pdo->prepare('UPDATE carts SET status = "converted", updated_at = NOW() WHERE id = ?');
        $updCart->execute([$cart['cart_id']]);

        // Build invoice record
        $invoiceNumber = generateInvoiceNumber($orderId);
        $invs = $pdo->prepare('INSERT INTO invoices (order_id, invoice_number, html_content, created_at) VALUES (?, ?, ?, NOW())');
        // Fetch user and addresses
        $user = $pdo->prepare('SELECT id, name, email FROM users WHERE id = ?');
        $user->execute([$userId]);
        $userRow = $user->fetch() ?: ['name' => '', 'email' => ''];
        $addrStmt = $pdo->prepare('SELECT * FROM addresses WHERE id = ?');
        $addrStmt->execute([$billingAddressId]);
        $billing = $addrStmt->fetch() ?: null;
        $addrStmt->execute([$shippingAddressId]);
        $shipping = $addrStmt->fetch() ?: null;

        $orderRow = [
            'id' => $orderId,
            'created_at' => nowUtc(),
            'invoice_number' => $invoiceNumber,
            'gstin' => $gstin,
            'tax_amount' => $cart['tax'],
            'grand_total' => $cart['grand_total'],
        ];
        $html = buildInvoiceHtml($orderRow, $cart['items'], $userRow, $billing, $shipping);
        $invs->execute([$orderId, $invoiceNumber, $html]);

        // Save PDF
        $pdfPath = saveInvoicePdf($orderRow, $cart['items'], $userRow, $billing, $shipping);
        $updInv = $pdo->prepare('UPDATE invoices SET pdf_path = ? WHERE order_id = ?');
        $updInv->execute([$pdfPath, $orderId]);

        recordActivity($userId, 'order', $orderId, 'place_order', null);
        $pdo->commit();
        return ['order_id' => $orderId, 'invoice_number' => $invoiceNumber];
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['error' => $e->getMessage()], 400);
    }
}

?>
