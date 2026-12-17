<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
$pdo = Database::getConnection();
cors();

$segments = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_rate_limit("chat:" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 10, 60);

    $data = get_json_input();
    $message = trim($data['message'] ?? '');
    if (strlen($message) < 1) json_response(['error' => 'Message required'], 400);
    if (strlen($message) > 2000) json_response(['error' => 'Message too long (max 2000 chars)'], 400);
    if (preg_match('/[\r\n]{3,}/', $message)) json_response(['error' => 'Invalid message format'], 400);

    $pageId = preg_replace("/[^a-zA-Z0-9_-]/", "", $data['page_id'] ?? '');
    if (!$pageId) json_response(['error' => 'page_id required'], 400);

    $adminId = null;
    $adminIdStmt = $pdo->prepare("SELECT admin_id FROM pages WHERE id = ? AND deleted_at IS NULL");
    $adminIdStmt->execute([$pageId]);
    $adminId = $adminIdStmt->fetchColumn();
    if (!$adminId) json_response(['error' => 'Invalid page'], 404);

    // Admin reply mode (authenticated)
    if (($segments[2] ?? '') === 'reply' && !empty($segments[3])) {
        $user = require_auth();
guard_api();
        if ($user['id'] !== $adminId) json_response(['error' => 'Forbidden'], 403);
        $sessionId = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[3]);
        $pdo->prepare("INSERT INTO chat_messages (id, session_id, sender_type, message) VALUES (?,?, 'admin', ?)")
            ->execute([generate_token(16), $sessionId, $message]);
        json_response(['message' => 'Sent']);
    }

    // Visitor message - find or create session
    $sess = $pdo->prepare("SELECT id FROM chat_sessions WHERE page_id = ? AND status = 'open' AND ended_at IS NULL ORDER BY started_at DESC LIMIT 1");
    $sess->execute([$pageId]);
    $sessId = $sess->fetchColumn();

    if (!$sessId) {
        $sessId = generate_token(16);
        $visitorName = htmlspecialchars($data['visitor_name'] ?? 'Visitor', ENT_QUOTES, 'UTF-8');
        $visitorEmail = filter_var($data['visitor_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '';
        $pg = $pdo->prepare("SELECT admin_id FROM pages WHERE id = ? AND deleted_at IS NULL");
        $pg->execute([$pageId]);
        $row = $pg->fetch();
        if (!$row) json_response(['error' => 'Invalid page'], 404);
        $pdo->prepare("INSERT INTO chat_sessions (id, admin_id, page_id, visitor_name, visitor_email, status) VALUES (?,?,?,?,?,'open')")
            ->execute([$sessId, $row['admin_id'], $pageId, $visitorName, $visitorEmail]);
    }

    $pdo->prepare("INSERT INTO chat_messages (id, session_id, sender_type, message) VALUES (?,?, 'visitor', ?)")
        ->execute([generate_token(16), $sessId, $message]);

    // Auto-reply
    $msg = strtolower($message);
    $reply = 'Thanks for reaching out! Our team will respond shortly.';
    if (strpos($msg, 'price') !== false) $reply = 'Our prices vary by service. Check our services page!';
    elseif (strpos($msg, 'book') !== false) $reply = 'You can book online using our booking form above!';
    elseif (strpos($msg, 'contact') !== false) $reply = 'You can fill in our contact form or call us directly!';
    elseif (strpos($msg, 'hour') !== false) $reply = 'Our business hours: Mon-Fri 9am-5pm.';

    $pdo->prepare("INSERT INTO chat_messages (id, session_id, sender_type, message) VALUES (?,?, 'bot', ?)")
        ->execute([generate_token(16), $sessId, $reply]);
    json_response(['reply' => $reply]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sessionId = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2] ?? '');
    if (!$sessionId) json_response(['error' => 'session_id required'], 400);

    $msgs = $pdo->prepare("SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC");
    $msgs->execute([$sessionId]);
    json_response(['messages' => $msgs->fetchAll()]);
}

json_response(['error' => 'Method not allowed'], 405);
