<?php
/**
 * BookMe — Staff API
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
$segments = array_slice($segments, 2); // Remove ['api', 'staff.php']

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT id, admin_id, name, email, phone, role, bio, color, active, created_at FROM staff WHERE admin_id = ? AND deleted_at IS NULL ORDER BY name");
    $stmt->execute([$user['id']]);
    json_response(['data' => $stmt->fetchAll()]);
}

$data = get_json_input();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(substr(trim($data['name'] ?? ''), 0, 100), ENT_QUOTES, 'UTF-8');
    $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $role = htmlspecialchars(substr(trim($data['role'] ?? ''), 0, 50), ENT_QUOTES, 'UTF-8');
    $bio = htmlspecialchars(substr(trim($data['bio'] ?? ''), 0, 1000), ENT_QUOTES, 'UTF-8');
    $color = preg_replace("/[^a-fA-F0-9#]/", "", $data['color'] ?? '#6366f1');
    $phone = preg_replace("/[^0-9+\- ]/", "", substr($data['phone'] ?? '', 0, 30));

    if (!$name) json_response(['error' => 'Name required'], 400);

    $id = generate_token(16);
    $stmt = $pdo->prepare("INSERT INTO staff (id, admin_id, name, email, phone, role, bio, color, active) VALUES (?,?,?,?,?,?,?,?,1)");
    $stmt->execute([$id, $user['id'], $name, $email ?: '', $phone, $role, $bio, $color]);
    json_response(['id' => $id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT' && isset($segments[2])) {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2]);
    if (!$id) json_response(['error' => 'Invalid id'], 400);

    // Verify ownership
    $own = $pdo->prepare("SELECT id FROM staff WHERE id = ? AND admin_id = ?");
    $own->execute([$id, $user['id']]);
    if (!$own->fetchColumn()) json_response(['error' => 'Not found'], 404);

    $name = htmlspecialchars(substr(trim($data['name'] ?? ''), 0, 100), ENT_QUOTES, 'UTF-8');
    $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $role = htmlspecialchars(substr(trim($data['role'] ?? ''), 0, 50), ENT_QUOTES, 'UTF-8');
    $bio = htmlspecialchars(substr(trim($data['bio'] ?? ''), 0, 1000), ENT_QUOTES, 'UTF-8');
    $color = preg_replace("/[^a-fA-F0-9#]/", "", $data['color'] ?? '#6366f1');
    $active = !empty($data['active']) ? 1 : 0;
    $phone = preg_replace("/[^0-9+\- ]/", "", substr($data['phone'] ?? '', 0, 30));

    $stmt = $pdo->prepare("UPDATE staff SET name=?,email=?,phone=?,role=?,bio=?,color=?,active=? WHERE id=? AND admin_id=?");
    $stmt->execute([$name, $email ?: '', $phone, $role, $bio, $color, $active, $id, $user['id']]);
    json_response(['message' => 'Updated']);
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($segments[2])) {
    $id = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2]);
    if (!$id) json_response(['error' => 'Invalid id'], 400);

    $stmt = $pdo->prepare("UPDATE staff SET deleted_at = NOW() WHERE id = ? AND admin_id = ?");
    $stmt->execute([$id, $user['id']]);
    json_response(['message' => 'Deleted']);
}

json_response(['error' => 'Method not allowed'], 405);
