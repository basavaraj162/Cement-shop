<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';

requirePost();
requireCsrf();
logout();
jsonResponse(['ok' => true]);
?>
