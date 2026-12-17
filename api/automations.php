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
    $stmt = $pdo->prepare("SELECT * FROM automations WHERE admin_id = ? AND deleted_at IS NULL ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    json_response(['data' => $stmt->fetchAll()]);
}

$data = get_json_input();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(substr(trim($data['name'] ?? ''), 0, 100), ENT_QUOTES, 'UTF-8');
    $trigger = htmlspecialchars(substr(trim($data['trigger'] ?? ''), 0, 50), ENT_QUOTES, 'UTF-8');
    $actionType = htmlspecialchars(substr(trim($data['action'] ?? ''), 0, 50), ENT_QUOTES, 'UTF-8');
    $msgTemplate = htmlspecialchars(substr(trim($data['message_template'] ?? ''), 0, 2000), ENT_QUOTES, 'UTF-8');
    $isActive = !empty($data['is_active']) ? 1 : 0;

    if (!$name || !$trigger || !$actionType) json_response(['error' => 'Name, trigger, and action required'], 400);

    $id = generate_token(16);
    $stmt = $pdo->prepare("INSERT INTO automations (id, admin_id, name, trigger_event, action_type, message_template, is_active) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$id, $user['id'], $name, $trigger, $actionType, $msgTemplate, $isActive]);
    json_response(['id' => $id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", ($segments[2] ?? ($_POST['id'] ?? '')));
    if (!$id) json_response(['error' => 'Invalid id'], 400);
    $stmt = $pdo->prepare("UPDATE automations SET deleted_at = NOW() WHERE id = ? AND admin_id = ?");
    $stmt->execute([$id, $user['id']]);
    json_response(['message' => 'Deleted']);
}

json_response(['error' => 'Method not allowed'], 405);
