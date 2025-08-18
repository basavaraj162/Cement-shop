<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$session = authenticate();
$id = (int)($_GET['order_id'] ?? 0);
if ($id <= 0) jsonResponse(['error' => 'Invalid'], 400);
$pdo = db();
$stmt = $pdo->prepare('SELECT i.invoice_number, i.pdf_path FROM invoices i JOIN orders o ON o.id = i.order_id WHERE i.order_id = ? AND o.user_id = ?');
$stmt->execute([$id, (int)$session['user_id']]);
$row = $stmt->fetch();
if (!$row || empty($row['pdf_path']) || !is_file($row['pdf_path'])) jsonResponse(['error' => 'Not found'], 404);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$row['invoice_number'].'.pdf"');
readfile($row['pdf_path']);
exit;
?>
