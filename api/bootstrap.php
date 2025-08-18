<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$user = $_SESSION['user'] ?? null;
json_response([
    'csrf' => $_SESSION['csrf_token'] ?? '',
    'user' => $user ? [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ] : null
]);
?>
