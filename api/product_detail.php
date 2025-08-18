<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/catalog.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) jsonResponse(['error' => 'Invalid id'], 400);
$row = getProductById($id);
if (!$row) jsonResponse(['error' => 'Not found'], 404);
jsonResponse(['product' => $row]);
?>
