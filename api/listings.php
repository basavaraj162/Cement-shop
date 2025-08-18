<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT * FROM listings WHERE seller_user_id = ? ORDER BY id DESC');
    $stmt->execute([(int)$session['user_id']]);
    jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
}

requirePost();
requireCsrf();
$action = $_POST['action'] ?? '';
if ($action === 'create') {
    $ins = $pdo->prepare('INSERT INTO listings (seller_user_id, product_name, brand, grade, quantity, unit, price_expected, location, pincode, description, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", NOW())');
    $ins->execute([ (int)$session['user_id'], trim($_POST['product_name']), trim($_POST['brand'] ?? ''), trim($_POST['grade'] ?? ''), (float)$_POST['quantity'], trim($_POST['unit']), (float)($_POST['price_expected'] ?? 0), trim($_POST['location'] ?? ''), trim($_POST['pincode'] ?? ''), trim($_POST['description'] ?? '') ]);
    jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
}
if ($action === 'update') {
    $id = (int)$_POST['id'];
    $upd = $pdo->prepare('UPDATE listings SET product_name=?, brand=?, grade=?, quantity=?, unit=?, price_expected=?, location=?, pincode=?, description=? WHERE id = ? AND seller_user_id = ? AND status IN ("pending","approved")');
    $upd->execute([trim($_POST['product_name']), trim($_POST['brand'] ?? ''), trim($_POST['grade'] ?? ''), (float)$_POST['quantity'], trim($_POST['unit']), (float)($_POST['price_expected'] ?? 0), trim($_POST['location'] ?? ''), trim($_POST['pincode'] ?? ''), trim($_POST['description'] ?? ''), $id, (int)$session['user_id']]);
    jsonResponse(['ok' => true]);
}
if ($action === 'delete') {
    $id = (int)$_POST['id'];
    $del = $pdo->prepare('DELETE FROM listings WHERE id = ? AND seller_user_id = ? AND status IN ("pending","rejected")');
    $del->execute([$id, (int)$session['user_id']]);
    jsonResponse(['ok' => true]);
}
jsonResponse(['error' => 'Unknown action'], 400);
?>
