<?php
// Custom secure session handler using DB-backed storage
declare(strict_types=1);

require_once __DIR__ . '/config.php';

class DbSessionHandler implements SessionHandlerInterface {
    private int $ttlSeconds;

    public function __construct(int $ttlSeconds = 3600) {
        $this->ttlSeconds = $ttlSeconds;
    }

    public function open($savePath, $sessionName): bool { return true; }
    public function close(): bool { return true; }

    public function read($id): string {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT data FROM sessions WHERE session_id = :id AND expires_at > NOW()');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? (string)$row['data'] : '';
    }

    public function write($id, $data): bool {
        $pdo = db();
        $expiresAt = (new DateTimeImmutable('+'. $this->ttlSeconds .' seconds'));
        $userId = $_SESSION['user']['id'] ?? null;
        $csrf = $_SESSION['csrf_token'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip = client_ip_bin();
        $stmt = $pdo->prepare(
            'INSERT INTO sessions (session_id, user_id, ip, user_agent, csrf_token, data, last_activity, expires_at)
             VALUES (:id, :uid, :ip, :ua, :csrf, :data, NOW(), :exp)
             ON DUPLICATE KEY UPDATE user_id=VALUES(user_id), ip=VALUES(ip), user_agent=VALUES(user_agent), csrf_token=VALUES(csrf_token), data=VALUES(data), last_activity=NOW(), expires_at=VALUES(expires_at)'
        );
        return $stmt->execute([
            ':id' => $id,
            ':uid' => $userId,
            ':ip' => $ip,
            ':ua' => $ua,
            ':csrf' => $csrf,
            ':data' => $data,
            ':exp' => $expiresAt->format('Y-m-d H:i:s')
        ]);
    }

    public function destroy($id): bool {
        $pdo = db();
        $stmt = $pdo->prepare('DELETE FROM sessions WHERE session_id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function gc($maxlifetime): int|false {
        $pdo = db();
        $stmt = $pdo->prepare('DELETE FROM sessions WHERE expires_at <= NOW()');
        $stmt->execute();
        return $stmt->rowCount();
    }
}

function start_secure_session(): void {
    $handler = new DbSessionHandler(3600);
    session_set_save_handler($handler, true);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    // Session fixation defense: rotate ID periodically
    if (!isset($_SESSION['created_at'])) {
        $_SESSION['created_at'] = time();
    } elseif (time() - (int)$_SESSION['created_at'] > 900) {
        session_regenerate_id(true);
        $_SESSION['created_at'] = time();
    }
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function require_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', (string)$token)) {
        json_response(['error' => 'Invalid CSRF token'], 400);
    }
}

function require_login(bool $admin = false): array {
    $user = $_SESSION['user'] ?? null;
    if (!$user) {
        json_response(['error' => 'Unauthorized'], 401);
    }
    if ($admin && ($user['role'] ?? 'user') !== 'admin') {
        json_response(['error' => 'Forbidden'], 403);
    }
    return $user;
}

?>
