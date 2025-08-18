<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

require_post();
require_csrf();

$user = $_SESSION['user'] ?? null;
if ($user) {
    log_activity((int)$user['id'], 'signout', []);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

json_response(['message' => 'Signed out']);
?>
