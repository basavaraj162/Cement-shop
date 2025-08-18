<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

function rateLimitAuth(string $email): void {
    $pdo = db();
    $ip = clientIpBinary();
    // Allow 5 attempts in 10 minutes per IP
    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL 10 MINUTE) AND success = 0');
    $stmt->execute([$ip]);
    $row = $stmt->fetch();
    if ($row && (int)$row['cnt'] >= 5) {
        jsonResponse(['error' => 'Too many attempts. Try again later.'], 429);
    }
}

function recordLoginAttempt(?int $userId, bool $success): void {
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address, user_id, attempted_at, success) VALUES (?, ?, NOW(), ?)');
    $stmt->execute([clientIpBinary(), $userId, $success ? 1 : 0]);
}

function signup(string $name, string $email, string $password, ?string $phone = null): array {
    $pdo = db();
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Invalid email'], 400);
    }
    if (strlen($password) < 8) {
        jsonResponse(['error' => 'Password too short'], 400);
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Email already registered'], 409);
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, created_at) VALUES (?, ?, ?, ?, "user", NOW())');
    $ins->execute([$name, $email, $phone, $hash]);
    $userId = (int)$pdo->lastInsertId();
    recordActivity($userId, 'user', $userId, 'signup', null);
    return ['id' => $userId, 'email' => $email, 'name' => $name];
}

function login(string $email, string $password): array {
    rateLimitAuth($email);
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        recordLoginAttempt($user['id'] ?? null, false);
        jsonResponse(['error' => 'Invalid credentials'], 401);
    }
    recordLoginAttempt((int)$user['id'], true);

    $sessionToken = generateToken(32);
    $csrfToken = generateToken(32);
    $expiresAt = date('Y-m-d H:i:s', time() + (int)$GLOBALS['SESSION_LIFETIME_SECONDS']);
    $ins = $pdo->prepare('INSERT INTO sessions (user_id, session_token, csrf_token, ip_address, user_agent, expires_at, last_seen_at, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())');
    $ins->execute([(int)$user['id'], $sessionToken, $csrfToken, clientIpBinary(), $_SERVER['HTTP_USER_AGENT'] ?? '', $expiresAt]);

    ensureSession();
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['session_token'] = $sessionToken;
    $_SESSION['csrf_token'] = $csrfToken;
    recordActivity((int)$user['id'], 'user', (int)$user['id'], 'login', null);
    return ['ok' => true];
}

function logout(): void {
    ensureSession();
    if (isset($_SESSION['session_token'])) {
        $pdo = db();
        $del = $pdo->prepare('DELETE FROM sessions WHERE session_token = ?');
        $del->execute([$_SESSION['session_token']]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function changePassword(int $userId, string $currentPassword, string $newPassword): void {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
        jsonResponse(['error' => 'Current password is incorrect'], 400);
    }
    if (strlen($newPassword) < 8) {
        jsonResponse(['error' => 'Password too short'], 400);
    }
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $upd->execute([$hash, $userId]);
    recordActivity($userId, 'user', $userId, 'password_change', null);
}

function updateProfile(int $userId, string $name, ?string $phone, ?string $gstin): void {
    $pdo = db();
    $upd = $pdo->prepare('UPDATE users SET name = ?, phone = ?, gstin = ? WHERE id = ?');
    $upd->execute([$name, $phone, $gstin, $userId]);
    recordActivity($userId, 'user', $userId, 'profile_update', null);
}

?>
