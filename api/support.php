<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT * FROM tickets WHERE user_id = :uid ORDER BY id DESC');
    $stmt->execute([':uid' => $user['id']]);
    json_response(['items' => $stmt->fetchAll()]);
}

require_csrf();
if ($method === 'POST') {
    $subject = sanitize_string($_POST['subject'] ?? '', 160);
    $message = sanitize_string($_POST['message'] ?? '', 2000);
    if (!$subject || !$message) { json_response(['error' => 'Missing fields'], 400); }
    $stmt = db()->prepare('INSERT INTO tickets (user_id, subject, message) VALUES (:uid, :s, :m)');
    $stmt->execute([':uid' => $user['id'], ':s' => $subject, ':m' => $message]);
    json_response(['message' => 'Ticket created']);
}

json_response(['error' => 'Method not allowed'], 405);
?>
