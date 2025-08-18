<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();
$admin = require_login(true);

$action = $_POST['action'] ?? '';
$pdo = db();

switch ($action) {
    case 'appointments_update':
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['confirmed','completed','cancelled'], true)) { json_response(['error'=>'Bad status'],400);} 
        $pdo->prepare('UPDATE appointments SET status=:s WHERE id=:id')->execute([':s'=>$status, ':id'=>$id]);
        json_response(['message' => 'Appointment updated']);
    case 'user_toggle':
        $id = (int)($_POST['id'] ?? 0);
        $active = (int)($_POST['is_active'] ?? 1);
        $pdo->prepare('UPDATE users SET is_active=:a WHERE id=:id')->execute([':a'=>$active, ':id'=>$id]);
        json_response(['message' => 'User updated']);
    case 'listing_approve':
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'approved';
        if (!in_array($status, ['approved','rejected'], true)) { json_response(['error'=>'Bad status'],400);} 
        $pdo->prepare('UPDATE listings SET status=:s WHERE id=:id')->execute([':s'=>$status, ':id'=>$id]);
        json_response(['message' => 'Listing status updated']);
    case 'order_status':
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['packed','dispatched','delivered','returned','cancelled'], true)) { json_response(['error'=>'Bad status'],400);} 
        $pdo->prepare('UPDATE orders SET status=:s WHERE id=:id')->execute([':s'=>$status, ':id'=>$id]);
        json_response(['message' => 'Order status updated']);
    case 'inventory_price_update':
        $pid = (int)($_POST['product_id'] ?? 0);
        $stock = (int)($_POST['stock_qty'] ?? -1);
        $price = $_POST['price_sale'] ?? null;
        if ($price !== null) { $pdo->prepare('UPDATE products SET price_sale=:p WHERE id=:id')->execute([':p'=>(float)$price, ':id'=>$pid]); }
        if ($stock >= 0) { $pdo->prepare('UPDATE inventory SET stock_qty=:s WHERE product_id=:id')->execute([':s'=>$stock, ':id'=>$pid]); }
        json_response(['message' => 'Inventory/pricing updated']);
    case 'ticket_status':
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['open','pending','closed'], true)) { json_response(['error'=>'Bad status'],400);} 
        $pdo->prepare('UPDATE tickets SET status=:s WHERE id=:id')->execute([':s'=>$status, ':id'=>$id]);
        json_response(['message' => 'Ticket updated']);
    case 'export_csv':
        $entity = $_POST['entity'] ?? 'orders';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="export_'.$entity.'.csv"');
        $out = fopen('php://output', 'w');
        switch ($entity) {
            case 'orders':
                $q = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 1000');
                fputcsv($out, array_keys($q->fetch(PDO::FETCH_ASSOC) ?: []));
                $q->execute();
                while ($row = $q->fetch(PDO::FETCH_ASSOC)) { fputcsv($out, $row); }
                exit;
            case 'users':
                $q = $pdo->query('SELECT id, role, name, email, phone, company, gstin, is_active, created_at FROM users ORDER BY id DESC LIMIT 1000');
                fputcsv($out, array_keys($q->fetch(PDO::FETCH_ASSOC) ?: []));
                $q->execute();
                while ($row = $q->fetch(PDO::FETCH_ASSOC)) { fputcsv($out, $row); }
                exit;
            default:
                $q = $pdo->query('SELECT * FROM products ORDER BY id DESC LIMIT 1000');
                fputcsv($out, array_keys($q->fetch(PDO::FETCH_ASSOC) ?: []));
                $q->execute();
                while ($row = $q->fetch(PDO::FETCH_ASSOC)) { fputcsv($out, $row); }
                exit;
        }
    default:
        json_response(['error' => 'Unknown action'], 400);
}
?>
