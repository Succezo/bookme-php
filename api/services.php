<?php
/**
 * BookMe — Services API
 */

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
    $stmt = $pdo->prepare("SELECT * FROM services WHERE admin_id = ? AND deleted_at IS NULL ORDER BY position ASC, created_at DESC");
    $stmt->execute([$user['id']]);
    json_response(['data' => $stmt->fetchAll()]);
}

$data = get_json_input();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(substr(trim($data['name'] ?? ''), 0, 100), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars(substr(trim($data['description'] ?? ''), 0, 2000), ENT_QUOTES, 'UTF-8');
    $icon = preg_replace("/[^a-zA-Z0-9_ -]/", "", $data['icon'] ?? 'fas fa-check');
    $color = preg_replace("/[^a-fA-F0-9#]/", "", $data['color'] ?? '#2563eb');
    $price = !empty($data['price']) ? max(0, (float)$data['price']) : null;
    $duration = !empty($data['duration']) ? max(5, (int)$data['duration']) : 30;
    $currency = preg_replace("/[^A-Z]/", "", substr($data['currency'] ?? 'USD', 0, 3)) ?: 'USD';

    if (!$name) json_response(['error' => 'Name required'], 400);

    $id = generate_token(16);
    $posStmt = $pdo->prepare("SELECT COALESCE(MAX(position), 0) + 1 FROM services WHERE admin_id = ?");
    $posStmt->execute([$user['id']]);
    $position = (int)$posStmt->fetchColumn();

    $stmt = $pdo->prepare("INSERT INTO services (id, admin_id, name, description, icon, color, price, duration, currency, position, active) VALUES (?,?,?,?,?,?,?,?,?,?,1)");
    $stmt->execute([$id, $user['id'], $name, $desc, $icon, $color, $price, $duration, $currency, $position]);
    json_response(['id' => $id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT' && isset($segments[2])) {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2]);
    $own = $pdo->prepare("SELECT id FROM services WHERE id = ? AND admin_id = ?");
    $own->execute([$id, $user['id']]);
    if (!$own->fetchColumn()) json_response(['error' => 'Not found'], 404);

    $name = htmlspecialchars(substr(trim($data['name'] ?? ''), 0, 100), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars(substr(trim($data['description'] ?? ''), 0, 2000), ENT_QUOTES, 'UTF-8');
    $icon = preg_replace("/[^a-zA-Z0-9_ -]/", "", $data['icon'] ?? 'fas fa-check');
    $color = preg_replace("/[^a-fA-F0-9#]/", "", $data['color'] ?? '#2563eb');
    $price = !empty($data['price']) ? max(0, (float)$data['price']) : null;
    $duration = !empty($data['duration']) ? max(5, (int)$data['duration']) : 30;
    $currency = preg_replace("/[^A-Z]/", "", substr($data['currency'] ?? 'USD', 0, 3)) ?: 'USD';
    $active = !empty($data['active']) ? 1 : 0;

    $stmt = $pdo->prepare("UPDATE services SET name=?,description=?,icon=?,color=?,price=?,duration=?,currency=?,active=? WHERE id=? AND admin_id=?");
    $stmt->execute([$name, $desc, $icon, $color, $price, $duration, $currency, $active, $id, $user['id']]);
    json_response(['message' => 'Updated']);
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($segments[2])) {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2]);
    $stmt = $pdo->prepare("UPDATE services SET deleted_at = NOW() WHERE id = ? AND admin_id = ?");
    $stmt->execute([$id, $user['id']]);
    json_response(['message' => 'Deleted']);
}

json_response(['error' => 'Method not allowed'], 405);
