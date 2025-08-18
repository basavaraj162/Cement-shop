<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT * FROM listings WHERE user_id = :uid ORDER BY id DESC');
    $stmt->execute([':uid' => $user['id']]);
    json_response(['items' => $stmt->fetchAll()]);
}

require_csrf();
if ($method === 'POST') {
    $data = [
        'product_name' => sanitize_string($_POST['product_name'] ?? '', 180),
        'brand' => sanitize_string($_POST['brand'] ?? '', 120),
        'grade' => sanitize_string($_POST['grade'] ?? '', 32),
        'bag_size_kg' => (float)($_POST['bag_size_kg'] ?? 0),
        'qty' => max(1,(int)($_POST['qty'] ?? 1)),
        'condition' => sanitize_string($_POST['condition'] ?? '', 64),
        'price_per_unit' => (float)($_POST['price_per_unit'] ?? 0),
        'location' => sanitize_string($_POST['location'] ?? '', 180),
        'pincode' => sanitize_string($_POST['pincode'] ?? '', 12),
        'notes' => sanitize_string($_POST['notes'] ?? '', 1000),
    ];
    if (!$data['product_name'] || !$data['qty'] || !$data['price_per_unit']) {
        json_response(['error' => 'Missing fields'], 400);
    }
    $stmt = db()->prepare('INSERT INTO listings (user_id, product_name, brand, grade, bag_size_kg, qty, `condition`, price_per_unit, location, pincode, notes) VALUES (:uid,:product_name,:brand,:grade,:bag_size_kg,:qty,:condition,:price_per_unit,:location,:pincode,:notes)');
    $stmt->execute([':uid'=>$user['id']] + array_combine(array_map(fn($k)=>":$k", array_keys($data)), array_values($data)));
    json_response(['message' => 'Listing submitted for approval']);
}

if ($method === 'PATCH') {
    parse_str(file_get_contents('php://input'), $put);
    $id = (int)($put['id'] ?? 0);
    if ($id <= 0) { json_response(['error' => 'Invalid id'], 400); }
    $stmt = db()->prepare('UPDATE listings SET price_per_unit=:price, qty=:qty, notes=:notes, updated_at=NOW() WHERE id=:id AND user_id=:uid AND status IN ("pending","approved")');
    $stmt->execute([
        ':price' => (float)($put['price_per_unit'] ?? 0),
        ':qty' => max(1,(int)($put['qty'] ?? 1)),
        ':notes' => sanitize_string($put['notes'] ?? '', 1000),
        ':id' => $id,
        ':uid' => $user['id']
    ]);
    json_response(['message' => 'Listing updated']);
}

json_response(['error' => 'Method not allowed'], 405);
?>
