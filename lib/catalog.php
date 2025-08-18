<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

function searchProducts(array $params): array {
    $pdo = db();
    $sql = 'SELECT p.*, i.stock_qty, i.low_stock_threshold FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.is_active = 1';
    $args = [];
    if (!empty($params['q'])) {
        $sql .= ' AND (p.name LIKE ? OR p.brand LIKE ? OR p.grade LIKE ?)';
        $like = '%' . $params['q'] . '%';
        $args[] = $like; $args[] = $like; $args[] = $like;
    }
    if (!empty($params['brand'])) {
        $sql .= ' AND p.brand = ?';
        $args[] = $params['brand'];
    }
    if (!empty($params['grade'])) {
        $sql .= ' AND p.grade = ?';
        $args[] = $params['grade'];
    }
    if (!empty($params['option_type'])) {
        $sql .= ' AND p.option_type = ?';
        $args[] = $params['option_type'];
    }
    $sort = $params['sort'] ?? 'relevance';
    $order = 'p.created_at DESC';
    if ($sort === 'price_asc') $order = 'p.price_inr ASC';
    if ($sort === 'price_desc') $order = 'p.price_inr DESC';
    if ($sort === 'brand') $order = 'p.brand ASC, p.name ASC';
    $sql .= ' ORDER BY ' . $order . ' LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt->fetchAll();
}

function getProductById(int $id): ?array {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT p.*, i.stock_qty, i.low_stock_threshold FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getEtaByPincode(string $pincode): int {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT eta_days FROM pincode_sla WHERE pincode = ?');
    $stmt->execute([$pincode]);
    $row = $stmt->fetch();
    return (int)($row['eta_days'] ?? 3);
}

?>
