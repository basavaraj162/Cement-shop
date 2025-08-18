<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT * FROM appointments WHERE user_id = ? ORDER BY scheduled_at DESC');
    $stmt->execute([(int)$session['user_id']]);
    jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
}

requirePost();
requireCsrf();
$action = $_POST['action'] ?? '';
if ($action === 'create') {
    $ins = $pdo->prepare('INSERT INTO appointments (user_id, type, title, scheduled_at, status, notes, created_at) VALUES (?, ?, ?, ?, "booked", ?, NOW())');
    $ins->execute([(int)$session['user_id'], trim($_POST['type']), trim($_POST['title']), trim($_POST['scheduled_at']), trim($_POST['notes'] ?? '')]);
    jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
}
if ($action === 'reschedule') {
    $id = (int)$_POST['id'];
    $upd = $pdo->prepare('UPDATE appointments SET scheduled_at = ?, status = "rescheduled" WHERE id = ? AND user_id = ?');
    $upd->execute([trim($_POST['scheduled_at']), $id, (int)$session['user_id']]);
    jsonResponse(['ok' => true]);
}
if ($action === 'cancel') {
    $id = (int)$_POST['id'];
    $upd = $pdo->prepare('UPDATE appointments SET status = "cancelled" WHERE id = ? AND user_id = ?');
    $upd->execute([$id, (int)$session['user_id']]);
    jsonResponse(['ok' => true]);
}
jsonResponse(['error' => 'Unknown action'], 400);
?>
