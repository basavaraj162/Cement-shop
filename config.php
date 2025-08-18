<?php
// Shree Daneshwari Traber - Configuration

declare(strict_types=1);

// Environment variables (fallback to defaults for local dev)
$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_PORT = getenv('DB_PORT') ?: '3306';
$DB_NAME = getenv('DB_NAME') ?: 'sdt_cement_shop';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';

$APP_NAME = 'Shree Daneshwari Traber';
$APP_URL = getenv('APP_URL') ?: '/';
$SESSION_COOKIE_NAME = 'sdt_sid';
$SESSION_COOKIE_SECURE = isset($_SERVER['HTTPS']);
$SESSION_COOKIE_DOMAIN = '';
$SESSION_COOKIE_SAMESITE = 'Lax';
$SESSION_LIFETIME_SECONDS = 60 * 60 * 4; // 4 hours

function db(): PDO {
    static $pdo = null;
    global $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASS;
    if ($pdo === null) {
        $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
    }
    return $pdo;
}

function nowUtc(): string {
    return gmdate('Y-m-d H:i:s');
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function sanitize(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function requirePost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'Method Not Allowed'], 405);
    }
}

function clientIpBinary(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $ip = explode(',', $ip)[0];
    return inet_pton(trim($ip));
}

function ensureSession(): void {
    global $SESSION_COOKIE_NAME, $SESSION_COOKIE_SECURE, $SESSION_COOKIE_DOMAIN, $SESSION_COOKIE_SAMESITE, $SESSION_LIFETIME_SECONDS;
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => $SESSION_LIFETIME_SECONDS,
            'path' => '/',
            'domain' => $SESSION_COOKIE_DOMAIN ?: '',
            'secure' => $SESSION_COOKIE_SECURE,
            'httponly' => true,
            'samesite' => $SESSION_COOKIE_SAMESITE,
        ]);
        session_name($SESSION_COOKIE_NAME);
        session_start();
    }
}

function authenticate(?string $role = null): array {
    ensureSession();
    if (!isset($_SESSION['user_id'], $_SESSION['session_token'])) {
        jsonResponse(['error' => 'Unauthorized'], 401);
    }
    $pdo = db();
    $stmt = $pdo->prepare('SELECT s.*, u.role, u.is_active FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.session_token = ? AND s.expires_at > NOW()');
    $stmt->execute([$_SESSION['session_token']]);
    $session = $stmt->fetch();
    if (!$session || !$session['is_active']) {
        jsonResponse(['error' => 'Session expired'], 401);
    }
    // Rotate expiry and last_seen
    $newExpiry = date('Y-m-d H:i:s', time() + (int)($GLOBALS['SESSION_LIFETIME_SECONDS']));
    $upd = $pdo->prepare('UPDATE sessions SET last_seen_at = NOW(), expires_at = ? WHERE id = ?');
    $upd->execute([$newExpiry, $session['id']]);
    $_SESSION['csrf_token'] = $session['csrf_token'];
    if ($role && $session['role'] !== $role) {
        jsonResponse(['error' => 'Forbidden'], 403);
    }
    return $session;
}

function requireCsrf(): void {
    ensureSession();
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        jsonResponse(['error' => 'Invalid CSRF token'], 400);
    }
}

function recordActivity(?int $userId, string $entityType, ?int $entityId, string $action, ?string $details = null): void {
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO activities (user_id, entity_type, entity_id, action, details, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, $entityType, $entityId, $action, $details]);
}

?>
