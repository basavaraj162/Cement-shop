<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT w.product_id, p.name, p.brand, p.grade, p.price_inr FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ? ORDER BY w.id DESC');
    $stmt->execute([(int)$session['user_id']]);
    jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
}

requirePost();
requireCsrf();
$action = $_POST['action'] ?? '';
if ($action === 'add') {
    $pid = (int)$_POST['product_id'];
    $ins = $pdo->prepare('INSERT IGNORE INTO wishlist (user_id, product_id, created_at) VALUES (?, ?, NOW())');
    $ins->execute([(int)$session['user_id'], $pid]);
    jsonResponse(['ok' => true]);
}
if ($action === 'remove') {
    $pid = (int)$_POST['product_id'];
    $del = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
    $del->execute([(int)$session['user_id'], $pid]);
    jsonResponse(['ok' => true]);
}
jsonResponse(['error' => 'Unknown action'], 400);
?>
