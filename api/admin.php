<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate('admin');
$pdo = db();

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
if (!$action) jsonResponse(['error' => 'Action required'], 400);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'appointments_today') {
        $stmt = $pdo->query('SELECT * FROM appointments WHERE DATE(scheduled_at) = CURDATE() ORDER BY scheduled_at ASC');
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    if ($action === 'users') {
        $q = trim($_GET['q'] ?? '');
        if ($q) {
            $stmt = $pdo->prepare('SELECT id, name, email, phone, role, is_active, created_at FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT 200');
            $like = "%$q%";
            $stmt->execute([$like, $like]);
        } else {
            $stmt = $pdo->query('SELECT id, name, email, phone, role, is_active, created_at FROM users ORDER BY created_at DESC LIMIT 200');
        }
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    if ($action === 'orders') {
        $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 200');
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    if ($action === 'listings_pending') {
        $stmt = $pdo->query('SELECT * FROM listings WHERE status = "pending" ORDER BY created_at ASC');
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    if ($action === 'tickets_open') {
        $stmt = $pdo->query('SELECT * FROM tickets WHERE status IN ("open","in_progress") ORDER BY created_at ASC');
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    if ($action === 'products') {
        $stmt = $pdo->query('SELECT p.id, p.sku, p.name, p.brand, p.grade, p.option_type, p.price_inr, COALESCE(i.stock_qty,0) AS stock_qty FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.is_active = 1 ORDER BY p.created_at DESC LIMIT 200');
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    if ($action === 'kpis') {
        $sales = $pdo->query('SELECT COALESCE(SUM(grand_total),0) v FROM orders WHERE DATE(created_at)=CURDATE() AND status IN ("confirmed","packed","dispatched","delivered")')->fetch()['v'] ?? 0;
        $orders = $pdo->query('SELECT COUNT(*) c FROM orders WHERE DATE(created_at)=CURDATE()')->fetch()['c'] ?? 0;
        $low = $pdo->query('SELECT COUNT(*) c FROM inventory WHERE stock_qty <= low_stock_threshold')->fetch()['c'] ?? 0;
        $pending = $pdo->query('SELECT COUNT(*) c FROM orders WHERE status IN ("pending","confirmed","packed","dispatched")')->fetch()['c'] ?? 0;
        jsonResponse(['items' => ['sales_today' => (float)$sales, 'orders_today' => (int)$orders, 'low_stock' => (int)$low, 'pending_deliveries' => (int)$pending], 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
}

requirePost();
requireCsrf();
if ($action === 'user_toggle_active') {
    $id = (int)$_POST['id'];
    $active = (int)$_POST['is_active'];
    $upd = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
    $upd->execute([$active, $id]);
    jsonResponse(['ok' => true]);
}
if ($action === 'order_status') {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $upd->execute([$status, $id]);
    jsonResponse(['ok' => true]);
}
if ($action === 'inventory_update') {
    $pid = (int)$_POST['product_id'];
    $qty = (int)$_POST['stock_qty'];
    $upd = $pdo->prepare('INSERT INTO inventory (product_id, stock_qty, low_stock_threshold, updated_at) VALUES (?, ?, 25, NOW()) ON DUPLICATE KEY UPDATE stock_qty = VALUES(stock_qty), updated_at = NOW()');
    $upd->execute([$pid, $qty]);
    jsonResponse(['ok' => true]);
}
if ($action === 'price_update') {
    $pid = (int)$_POST['product_id'];
    $price = (float)$_POST['price_inr'];
    $upd = $pdo->prepare('UPDATE products SET price_inr = ? WHERE id = ?');
    $upd->execute([$price, $pid]);
    jsonResponse(['ok' => true]);
}
if ($action === 'listing_approve') {
    $id = (int)$_POST['id'];
    $upd = $pdo->prepare('UPDATE listings SET status = "approved" WHERE id = ?');
    $upd->execute([$id]);
    jsonResponse(['ok' => true]);
}
if ($action === 'listing_reject') {
    $id = (int)$_POST['id'];
    $upd = $pdo->prepare('UPDATE listings SET status = "rejected" WHERE id = ?');
    $upd->execute([$id]);
    jsonResponse(['ok' => true]);
}
if ($action === 'ticket_status') {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $upd = $pdo->prepare('UPDATE tickets SET status = ? WHERE id = ?');
    $upd->execute([$status, $id]);
    jsonResponse(['ok' => true]);
}
if ($action === 'appointment_status') {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $upd = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
    $upd->execute([$status, $id]);
    jsonResponse(['ok' => true]);
}
if ($action === 'export_users_csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="users.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id','name','email','phone','role','is_active','created_at']);
    $stmt = $pdo->query('SELECT id, name, email, phone, role, is_active, created_at FROM users');
    while ($row = $stmt->fetch()) { fputcsv($out, $row); }
    fclose($out); exit;
}

jsonResponse(['error' => 'Unknown action'], 400);
?>