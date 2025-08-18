<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT * FROM appointments WHERE user_id = :uid ORDER BY appointment_datetime DESC');
    $stmt->execute([':uid' => $user['id']]);
    json_response(['items' => $stmt->fetchAll()]);
}

require_csrf();
if ($method === 'POST') {
    $type = sanitize_string($_POST['type'] ?? '', 32);
    $dt = sanitize_string($_POST['datetime'] ?? '', 32);
    if (!in_array($type, ['site_visit','consultation','delivery'], true) || !$dt) {
        json_response(['error' => 'Invalid input'], 400);
    }
    $stmt = db()->prepare('INSERT INTO appointments (user_id, type, appointment_datetime) VALUES (:uid, :type, :dt)');
    $stmt->execute([':uid' => $user['id'], ':type' => $type, ':dt' => $dt]);
    json_response(['message' => 'Appointment booked']);
}

if ($method === 'PATCH') {
    parse_str(file_get_contents('php://input'), $put);
    $id = (int)($put['id'] ?? 0);
    $dt = sanitize_string($put['datetime'] ?? '', 32);
    if ($id <= 0 || !$dt) { json_response(['error' => 'Invalid input'], 400); }
    $stmt = db()->prepare('UPDATE appointments SET appointment_datetime = :dt, status = "scheduled" WHERE id = :id AND user_id = :uid');
    $stmt->execute([':dt' => $dt, ':id' => $id, ':uid' => $user['id']]);
    json_response(['message' => 'Appointment rescheduled']);
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = (int)($del['id'] ?? 0);
    if ($id <= 0) { json_response(['error' => 'Invalid id'], 400); }
    $stmt = db()->prepare('UPDATE appointments SET status = "cancelled" WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $id, ':uid' => $user['id']]);
    json_response(['message' => 'Appointment cancelled']);
}

json_response(['error' => 'Method not allowed'], 405);
?>
