<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $orders = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
    $orders->execute([(int)$session['user_id']]);
    $rows = $orders->fetchAll();
    foreach ($rows as &$o) {
        $it = $pdo->prepare('SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
        $it->execute([$o['id']]);
        $o['items'] = $it->fetchAll();
        $inv = $pdo->prepare('SELECT invoice_number, pdf_path FROM invoices WHERE order_id = ?');
        $inv->execute([$o['id']]);
        $o['invoice'] = $inv->fetch() ?: null;
    }
    jsonResponse(['items' => $rows, 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
}
jsonResponse(['error' => 'Method Not Allowed'], 405);
?>
