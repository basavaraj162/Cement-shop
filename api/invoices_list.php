<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$pdo = db();
$stmt = $pdo->prepare('SELECT i.id, i.invoice_number, i.pdf_path, o.id as order_id FROM invoices i INNER JOIN orders o ON o.id = i.order_id WHERE o.user_id = :uid ORDER BY i.id DESC LIMIT 200');
$stmt->execute([':uid' => $user['id']]);
json_response(['items' => $stmt->fetchAll()]);
?>
