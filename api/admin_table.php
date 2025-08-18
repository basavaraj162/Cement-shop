<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$admin = require_login(true);
$entity = $_GET['entity'] ?? '';
$pdo = db();

switch ($entity) {
    case 'appointments_today':
        $stmt = $pdo->query('SELECT a.id, a.type, a.status, a.appointment_datetime, u.name as user_name FROM appointments a INNER JOIN users u ON u.id = a.user_id WHERE DATE(a.appointment_datetime) = CURDATE() ORDER BY a.appointment_datetime ASC');
        json_response(['items' => $stmt->fetchAll()]);
    case 'users':
        $q = '%' . sanitize_string($_GET['q'] ?? '', 120) . '%';
        $stmt = $pdo->prepare('SELECT id, name, email, is_active FROM users WHERE name LIKE :q OR email LIKE :q ORDER BY id DESC LIMIT 200');
        $stmt->execute([':q' => $q]);
        json_response(['items' => $stmt->fetchAll()]);
    case 'orders':
        $stmt = $pdo->query('SELECT o.id, o.status, o.amount_total, u.name as user_name FROM orders o INNER JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 200');
        json_response(['items' => $stmt->fetchAll()]);
    case 'listings':
        $stmt = $pdo->query('SELECT l.id, l.product_name, l.qty, l.status, u.name as user_name FROM listings l INNER JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 200');
        json_response(['items' => $stmt->fetchAll()]);
    case 'tickets':
        $stmt = $pdo->query('SELECT t.id, t.subject, t.status, u.name as user_name FROM tickets t INNER JOIN users u ON u.id = t.user_id ORDER BY t.id DESC LIMIT 200');
        json_response(['items' => $stmt->fetchAll()]);
    default:
        json_response(['items' => []]);
}
?>
