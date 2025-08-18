<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([(int)$session['user_id']]);
    jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
}

requirePost();
requireCsrf();
$action = $_POST['action'] ?? '';
$pdo = db();
if ($action === 'create') {
    $ins = $pdo->prepare('INSERT INTO addresses (user_id, name, line1, line2, city, state, pincode, phone, is_default_billing, is_default_shipping, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $ins->execute([(int)$session['user_id'], trim($_POST['name']), trim($_POST['line1']), trim($_POST['line2'] ?? ''), trim($_POST['city']), trim($_POST['state']), trim($_POST['pincode']), trim($_POST['phone']), (int)($_POST['is_default_billing'] ?? 0), (int)($_POST['is_default_shipping'] ?? 0)]);
    jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
}
if ($action === 'update') {
    $id = (int)$_POST['id'];
    $upd = $pdo->prepare('UPDATE addresses SET name=?, line1=?, line2=?, city=?, state=?, pincode=?, phone=?, is_default_billing=?, is_default_shipping=? WHERE id = ? AND user_id = ?');
    $upd->execute([trim($_POST['name']), trim($_POST['line1']), trim($_POST['line2'] ?? ''), trim($_POST['city']), trim($_POST['state']), trim($_POST['pincode']), trim($_POST['phone']), (int)($_POST['is_default_billing'] ?? 0), (int)($_POST['is_default_shipping'] ?? 0), $id, (int)$session['user_id']]);
    jsonResponse(['ok' => true]);
}
if ($action === 'delete') {
    $id = (int)$_POST['id'];
    $del = $pdo->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?');
    $del->execute([$id, (int)$session['user_id']]);
    jsonResponse(['ok' => true]);
}
jsonResponse(['error' => 'Unknown action'], 400);
?>
