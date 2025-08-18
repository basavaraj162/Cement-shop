<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = require_login(false);
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(404); exit; }

$pdo = db();
$stmt = $pdo->prepare('SELECT i.id, i.invoice_number, o.* FROM invoices i INNER JOIN orders o ON o.id = i.order_id WHERE i.id = :id AND o.user_id = :uid');
$stmt->execute([':id' => $id, ':uid' => $user['id']]);
$row = $stmt->fetch();
if (!$row) { http_response_code(404); exit; }

header('Content-Type: text/plain');
header('Content-Disposition: inline; filename="invoice_'.$row['invoice_number'].'.txt"');
echo "Invoice: {$row['invoice_number']}\nOrder: #{$row['id']}\nTotal: ₹{$row['amount_total']}\nStatus: {$row['status']}\n";
exit;
?>
