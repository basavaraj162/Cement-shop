<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT w.product_id, p.name, p.brand, p.price_sale FROM wishlists w INNER JOIN products p ON p.id = w.product_id WHERE w.user_id = :uid ORDER BY w.id DESC');
    $stmt->execute([':uid' => $user['id']]);
    json_response(['items' => $stmt->fetchAll()]);
}

require_csrf();
if ($method === 'POST') {
    $pid = (int)($_POST['product_id'] ?? 0);
    if ($pid <= 0) { json_response(['error' => 'Invalid product'], 400); }
    $stmt = $pdo->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (:uid, :pid)');
    $stmt->execute([':uid' => $user['id'], ':pid' => $pid]);
    json_response(['message' => 'Saved to wishlist']);
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $pid = (int)($del['product_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM wishlists WHERE user_id = :uid AND product_id = :pid');
    $stmt->execute([':uid' => $user['id'], ':pid' => $pid]);
    json_response(['message' => 'Removed from wishlist']);
}

json_response(['error' => 'Method not allowed'], 405);
?>
