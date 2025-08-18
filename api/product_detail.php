<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { json_response(['error' => 'Not found'], 404); }

$pdo = db();
$stmt = $pdo->prepare('SELECT p.*, i.stock_qty, i.low_stock_threshold FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.id = :id AND p.is_active = 1');
$stmt->execute([':id' => $id]);
$prod = $stmt->fetch();
if (!$prod) { json_response(['error' => 'Not found'], 404); }

json_response(['product' => $prod]);
?>
