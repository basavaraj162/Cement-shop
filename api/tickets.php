<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$pdo = db();
$session = null;
if (isset($_COOKIE['sdt_sid']) || session_status() === PHP_SESSION_ACTIVE) {
    try { $session = authenticate(); } catch (Throwable $e) { $session = null; }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($session) {
        $stmt = $pdo->prepare('SELECT * FROM tickets WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([(int)$session['user_id']]);
        jsonResponse(['items' => $stmt->fetchAll(), 'csrf_token' => $_SESSION['csrf_token'] ?? '']);
    }
    jsonResponse(['items' => []]);
}

requirePost();
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');
$contact_email = trim($_POST['contact_email'] ?? '');
$contact_phone = trim($_POST['contact_phone'] ?? '');
if (!$subject || !$message || !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'Invalid input'], 400);
}
$ins = $pdo->prepare('INSERT INTO tickets (user_id, subject, message, status, priority, contact_email, contact_phone, created_at) VALUES (?, ?, ?, "open", ?, ?, ?, NOW())');
$ins->execute([$session['user_id'] ?? null, $subject, $message, $_POST['priority'] ?? 'medium', $contact_email, $contact_phone ?: null]);
jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
?>
