<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/catalog.php';

$params = [
    'q' => trim($_GET['q'] ?? ''),
    'brand' => trim($_GET['brand'] ?? ''),
    'grade' => trim($_GET['grade'] ?? ''),
    'option_type' => trim($_GET['option_type'] ?? ''),
    'sort' => trim($_GET['sort'] ?? ''),
];
$rows = searchProducts($params);
jsonResponse(['items' => $rows]);
?>
