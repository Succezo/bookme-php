<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
$pdo = Database::getConnection();
cors();
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
$user = require_auth();
guard_api();

$segments = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$segments = array_slice($segments, 2);
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT id, admin_id, event_type, url, is_active, created_at FROM webhooks WHERE admin_id = ? AND deleted_at IS NULL");
    $stmt->execute([$user['id']]);
    json_response(['data' => $stmt->fetchAll()]);
}

$data = get_json_input();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $url = filter_var(trim($data['url'] ?? ''), FILTER_VALIDATE_URL);
    $eventType = htmlspecialchars(substr(trim($data['event_type'] ?? ''), 0, 50), ENT_QUOTES, 'UTF-8');
    if (!$url || !$eventType) json_response(['error' => 'Valid URL and event_type required'], 400);

    $id = generate_token(16);
    $stmt = $pdo->prepare("INSERT INTO webhooks (id, admin_id, event_type, url, is_active) VALUES (?,?,?,?,1)");
    $stmt->execute([$id, $user['id'], $eventType, $url]);
    json_response(['id' => $id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", ($segments[2] ?? ($data['id'] ?? '')));
    if (!$id) json_response(['error' => 'Invalid id'], 400);
    $stmt = $pdo->prepare("UPDATE webhooks SET deleted_at = NOW() WHERE id = ? AND admin_id = ?");
    $stmt->execute([$id, $user['id']]);
    json_response(['message' => 'Deleted']);
}

json_response(['error' => 'Method not allowed'], 405);
