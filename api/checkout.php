<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();
$user = require_login(false);

$payment = $_POST['payment_method'] ?? 'cod';
$billingId = (int)($_POST['billing_address_id'] ?? 0);
$shippingId = (int)($_POST['shipping_address_id'] ?? 0);
$gstin = sanitize_string($_POST['gstin'] ?? '', 32);

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT id FROM carts WHERE user_id = :uid AND status = "active" ORDER BY id DESC LIMIT 1 FOR UPDATE');
    $stmt->execute([':uid' => $user['id']]);
    $cart = $stmt->fetch();
    if (!$cart) { throw new RuntimeException('Cart empty'); }
    $cartId = (int)$cart['id'];

    $stmt = $pdo->prepare('SELECT ci.*, p.name, p.sku, p.tax_percent FROM cart_items ci LEFT JOIN products p ON p.id = ci.product_id WHERE ci.cart_id = :cid');
    $stmt->execute([':cid' => $cartId]);
    $items = $stmt->fetchAll();
    if (!$items) { throw new RuntimeException('No items'); }

    $subtotal = 0; $tax = 0; $total = 0;
    foreach ($items as $it) {
        $line = $it['qty'] * $it['price_snapshot'];
        $lineTax = $line * ((float)$it['tax_percent'])/100.0;
        $subtotal += $line; $tax += $lineTax; $total += ($line + $lineTax);
    }

    $etaDate = null;
    if ($shippingId) {
        $p = $pdo->prepare('SELECT pincode FROM addresses WHERE id = :id AND user_id = :uid');
        $p->execute([':id' => $shippingId, ':uid' => $user['id']]);
        $addr = $p->fetch();
        if ($addr) {
            $p = $pdo->prepare('SELECT eta_days FROM pincodes WHERE pincode = :pin');
            $p->execute([':pin' => $addr['pincode']]);
            $etaDays = (int)($p->fetchColumn() ?: 3);
            $etaDate = (new DateTimeImmutable('now'))->modify("+{$etaDays} days")->format('Y-m-d');
        }
    }

    $stmt = $pdo->prepare('INSERT INTO orders (user_id, cart_id, status, payment_method, amount_subtotal, tax_amount, amount_total, gstin, billing_address_id, shipping_address_id, delivery_eta_date) VALUES (:uid, :cid, "placed", :pm, :sub, :tax, :tot, :gst, :bid, :sid, :eta)');
    $stmt->execute([
        ':uid' => $user['id'], ':cid' => $cartId, ':pm' => $payment,
        ':sub' => $subtotal, ':tax' => $tax, ':tot' => $total,
        ':gst' => $gstin ?: null, ':bid' => $billingId ?: null, ':sid' => $shippingId ?: null, ':eta' => $etaDate
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, listing_id, name_snapshot, sku_snapshot, qty, unit_price, tax_percent, subtotal, tax_amount, total) VALUES (:oid, :pid, :lid, :name, :sku, :qty, :unit, :taxp, :sub, :tax, :tot)');
    foreach ($items as $it) {
        $line = $it['qty'] * $it['price_snapshot'];
        $lineTax = $line * ((float)$it['tax_percent'])/100.0;
        $ins->execute([
            ':oid' => $orderId,
            ':pid' => $it['product_id'],
            ':lid' => $it['listing_id'],
            ':name' => $it['name'] ?? 'Item',
            ':sku' => $it['sku'] ?? null,
            ':qty' => $it['qty'],
            ':unit' => $it['price_snapshot'],
            ':taxp' => $it['tax_percent'] ?? 0,
            ':sub' => $line,
            ':tax' => $lineTax,
            ':tot' => $line + $lineTax,
        ]);
    }

    $pdo->prepare('UPDATE carts SET status = "converted" WHERE id = :id')->execute([':id' => $cartId]);

    // Inventory deduction for products
    $upd = $pdo->prepare('UPDATE inventory SET stock_qty = GREATEST(0, stock_qty - :q) WHERE product_id = :pid');
    foreach ($items as $it) {
        if ($it['product_id']) { $upd->execute([':q' => $it['qty'], ':pid' => $it['product_id']]); }
    }

    // Create invoice shell
    $invNo = 'INV-' . date('Ymd') . '-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT);
    $pdo->prepare('INSERT INTO invoices (order_id, invoice_number) VALUES (:oid, :no)')->execute([':oid' => $orderId, ':no' => $invNo]);

    $pdo->commit();
    log_activity((int)$user['id'], 'checkout', ['order_id' => $orderId]);
    json_response(['message' => 'Order placed', 'order_id' => $orderId, 'invoice_number' => $invNo]);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['error' => 'Checkout failed'], 400);
}
?>
