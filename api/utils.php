<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function rate_limit(string $key, int $maxPerMin = 15): bool {
    $pdo = db();
    $ip = bin2hex(client_ip_bin());
    $bucket = date('YmdHi');
    $hash = hash('sha256', $key . '|' . $ip . '|' . $bucket);
    $pdo->exec('CREATE TABLE IF NOT EXISTS rate_limits (key_hash CHAR(64) PRIMARY KEY, count INT NOT NULL DEFAULT 0, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB');
    $stmt = $pdo->prepare('INSERT INTO rate_limits (key_hash, count) VALUES (:h, 1) ON DUPLICATE KEY UPDATE count = count + 1');
    $stmt->execute([':h' => $hash]);
    $stmt = $pdo->prepare('SELECT count FROM rate_limits WHERE key_hash = :h');
    $stmt->execute([':h' => $hash]);
    $count = (int)$stmt->fetchColumn();
    return $count <= $maxPerMin;
}

function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

function log_activity(?int $userId, string $action, array $meta = []): void {
    try {
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO activities (user_id, ip, action, meta_json) VALUES (:uid, :ip, :action, :meta)');
        $stmt->execute([
            ':uid' => $userId,
            ':ip' => client_ip_bin(),
            ':action' => $action,
            ':meta' => json_encode($meta, JSON_UNESCAPED_UNICODE)
        ]);
    } catch (Throwable $e) {
        // ignore logging failures in production path
    }
}

function paginate_params(): array {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    return [$limit, $offset];
}

?>
