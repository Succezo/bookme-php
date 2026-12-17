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
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$user['id']]);
    json_response(['data' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = get_json_input();
    $action = $data['action'] ?? '';
    if ($action === 'mark_all_read') {
        verify_csrf();
        $pdo->prepare("UPDATE notifications SET is_read=1, read_at=NOW() WHERE admin_id=? AND is_read=0")->execute([$user['id']]);
        json_response(['message' => 'Marked all read']);
    }
    json_response(['error' => 'Invalid action'], 400);
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT' && isset($segments[2])) {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2]);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read=1, read_at=NOW() WHERE id=? AND admin_id=?");
    $stmt->execute([$id, $user['id']]);
    json_response(['message' => 'Updated']);
}

json_response(['error' => 'Method not allowed'], 405);
