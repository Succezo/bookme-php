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

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && isset($segments[2])) {
    $staffId = preg_replace("/[^a-zA-Z0-9_-]/", "", $segments[2]);
    // Verify staff belongs to this admin
    $own = $pdo->prepare("SELECT id FROM staff WHERE id = ? AND admin_id = ? AND deleted_at IS NULL");
    $own->execute([$staffId, $user['id']]);
    if (!$own->fetchColumn()) json_response(['error' => 'Not found'], 404);

    $stmt = $pdo->prepare("SELECT * FROM staff_schedules WHERE staff_id = ?");
    $stmt->execute([$staffId]);
    json_response(['data' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $data = get_json_input();
    $staffId = preg_replace("/[^a-zA-Z0-9_-]/", "", $data['staff_id'] ?? '');
    $dayOfWeek = isset($data['day_of_week']) ? max(0, min(6, (int)$data['day_of_week'])) : 0;
    $startTime = preg_match('/^\d{2}:\d{2}$/', $data['start_time'] ?? '') ? $data['start_time'] : '09:00';
    $endTime = preg_match('/^\d{2}:\d{2}$/', $data['end_time'] ?? '') ? $data['end_time'] : '17:00';

    if (!$staffId) json_response(['error' => 'staff_id required'], 400);

    // Verify ownership
    $own = $pdo->prepare("SELECT id FROM staff WHERE id = ? AND admin_id = ? AND deleted_at IS NULL");
    $own->execute([$staffId, $user['id']]);
    if (!$own->fetchColumn()) json_response(['error' => 'Staff not found'], 404);

    $id = generate_token(16);
    $stmt = $pdo->prepare("INSERT INTO staff_schedules (id, staff_id, day_of_week, start_time, end_time) VALUES (?,?,?,?,?)");
    $stmt->execute([$id, $staffId, $dayOfWeek, $startTime, $endTime]);
    json_response(['id' => $id], 201);
}

if ($method === 'DELETE') {
    $scheduleId = preg_replace("/[^a-zA-Z0-9_-]/", "", ($segments[2] ?? ($data['id'] ?? '')));
    if (!$scheduleId) json_response(['error' => 'Invalid id'], 400);

    $stmt = $pdo->prepare("DELETE ss FROM staff_schedules ss JOIN staff s ON ss.staff_id = s.id WHERE ss.id = ? AND s.admin_id = ?");
    $stmt->execute([$scheduleId, $user['id']]);
    json_response(['message' => 'Deleted']);
}

json_response(['error' => 'Not found'], 404);
