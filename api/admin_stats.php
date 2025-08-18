<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$admin = require_login(true);
$kind = $_GET['kind'] ?? 'overview';
$pdo = db();

if ($kind === 'sales') {
    $stmt = $pdo->query('SELECT COALESCE(SUM(amount_total),0) as s FROM orders WHERE created_at >= NOW() - INTERVAL 7 DAY');
    $val = (float)$stmt->fetchColumn();
    json_response(['value' => round($val,2)]);
}

if ($kind === 'overview') {
    $low = (int)$pdo->query('SELECT COUNT(*) FROM inventory WHERE stock_qty <= low_stock_threshold')->fetchColumn();
    $pend = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('placed','packed','dispatched')")->fetchColumn();
    $sku = $pdo->query('SELECT p.sku FROM order_items oi INNER JOIN products p ON p.id = oi.product_id GROUP BY p.sku ORDER BY SUM(oi.qty) DESC LIMIT 1')->fetchColumn();
    json_response(['low' => $low, 'pend' => $pend, 'topSku' => $sku ?: '—']);
}

if ($kind === 'daily_sales') {
    $rows = [];
    for ($i = 6; $i >= 0; $i--) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount_total),0) FROM orders WHERE DATE(created_at) = DATE(NOW() - INTERVAL :i DAY)');
        $stmt->execute([':i' => $i]);
        $rows[] = (float)$stmt->fetchColumn();
    }
    json_response(['series' => $rows]);
}

json_response(['error' => 'Unknown'], 400);
?>
