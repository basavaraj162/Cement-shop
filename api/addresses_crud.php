<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT * FROM addresses WHERE user_id = :uid ORDER BY id DESC');
    $stmt->execute([':uid' => $user['id']]);
    json_response(['items' => $stmt->fetchAll()]);
}

require_csrf();
if ($method === 'POST') {
    $data = [
        'label' => sanitize_string($_POST['label'] ?? '', 64),
        'name' => sanitize_string($_POST['name'] ?? '', 120),
        'phone' => sanitize_string($_POST['phone'] ?? '', 24),
        'line1' => sanitize_string($_POST['line1'] ?? '', 200),
        'line2' => sanitize_string($_POST['line2'] ?? '', 200),
        'city' => sanitize_string($_POST['city'] ?? '', 120),
        'state' => sanitize_string($_POST['state'] ?? '', 120),
        'pincode' => sanitize_string($_POST['pincode'] ?? '', 12)
    ];
    if (!$data['label'] || !$data['name'] || !$data['phone'] || !$data['line1'] || !$data['city'] || !$data['state'] || !$data['pincode']) {
        json_response(['error' => 'Missing fields'], 400);
    }
    $stmt = db()->prepare('INSERT INTO addresses (user_id, label, name, phone, line1, line2, city, state, pincode) VALUES (:uid, :label, :name, :phone, :line1, :line2, :city, :state, :pincode)');
    $stmt->execute([':uid' => $user['id']] + array_combine(array_map(fn($k)=>":$k", array_keys($data)), array_values($data)));
    json_response(['message' => 'Address saved']);
}

if ($method === 'PUT' || $method === 'PATCH') {
    parse_str(file_get_contents('php://input'), $put);
    $id = (int)($put['id'] ?? 0);
    if ($id <= 0) { json_response(['error' => 'Invalid id'], 400); }
    $stmt = db()->prepare('UPDATE addresses SET label=:label, name=:name, phone=:phone, line1=:line1, line2=:line2, city=:city, state=:state, pincode=:pincode WHERE id = :id AND user_id = :uid');
    $stmt->execute([
        ':id' => $id, ':uid' => $user['id'],
        ':label' => sanitize_string($put['label'] ?? '', 64),
        ':name' => sanitize_string($put['name'] ?? '', 120),
        ':phone' => sanitize_string($put['phone'] ?? '', 24),
        ':line1' => sanitize_string($put['line1'] ?? '', 200),
        ':line2' => sanitize_string($put['line2'] ?? '', 200),
        ':city' => sanitize_string($put['city'] ?? '', 120),
        ':state' => sanitize_string($put['state'] ?? '', 120),
        ':pincode' => sanitize_string($put['pincode'] ?? '', 12)
    ]);
    json_response(['message' => 'Address updated']);
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = (int)($del['id'] ?? 0);
    if ($id <= 0) { json_response(['error' => 'Invalid id'], 400); }
    $stmt = db()->prepare('DELETE FROM addresses WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $id, ':uid' => $user['id']]);
    json_response(['message' => 'Address deleted']);
}

json_response(['error' => 'Method not allowed'], 405);
?>
