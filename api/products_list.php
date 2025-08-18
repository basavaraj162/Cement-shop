<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$q = sanitize_string($_GET['q'] ?? '', 190);
$brand = sanitize_string($_GET['brand'] ?? '', 120);
$grade = sanitize_string($_GET['grade'] ?? '', 32);
$sort = $_GET['sort'] ?? 'relevance';
$isBulk = isset($_GET['is_bulk']) ? (int)$_GET['is_bulk'] : null;
$minBag = isset($_GET['min_bag']) ? (float)$_GET['min_bag'] : null;
$maxBag = isset($_GET['max_bag']) ? (float)$_GET['max_bag'] : null;
[$limit, $offset] = paginate_params();

$pdo = db();
$sql = 'SELECT p.*, i.stock_qty, i.low_stock_threshold FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.is_active = 1';
$params = [];
if ($q) { $sql .= ' AND (p.name LIKE :q OR p.brand LIKE :q OR p.sku LIKE :q)'; $params[':q'] = "%$q%"; }
if ($brand) { $sql .= ' AND p.brand = :brand'; $params[':brand'] = $brand; }
if ($grade) { $sql .= ' AND p.grade = :grade'; $params[':grade'] = $grade; }
if ($isBulk !== null) { $sql .= ' AND p.is_bulk = :bulk'; $params[':bulk'] = $isBulk; }
if ($minBag !== null) { $sql .= ' AND (p.bag_size_kg IS NULL OR p.bag_size_kg >= :minBag)'; $params[':minBag'] = $minBag; }
if ($maxBag !== null) { $sql .= ' AND (p.bag_size_kg IS NULL OR p.bag_size_kg <= :maxBag)'; $params[':maxBag'] = $maxBag; }

switch ($sort) {
    case 'price_asc': $sql .= ' ORDER BY p.price_sale ASC'; break;
    case 'price_desc': $sql .= ' ORDER BY p.price_sale DESC'; break;
    case 'newest': $sql .= ' ORDER BY p.created_at DESC'; break;
    default: $sql .= ' ORDER BY p.brand ASC, p.name ASC';
}

$sql .= ' LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

json_response(['items' => $rows]);
?>
