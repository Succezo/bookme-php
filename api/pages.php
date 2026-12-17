<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
require_once __DIR__ . '/../includes/env.php';

if (!is_logged_in()) { http_response_code(401); echo json_encode(['error' => 'unauthorized']); exit; }
guard_api();

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$user = current_user();

if ($method === 'POST') {
    $id = $_POST['id'] ?? $_GET['id'] ?? null;
    if (!$id) { echo json_encode(['error' => 'ID required']); exit; }

    $content = $_POST['content'] ?? '{}';
    // Verify ownership
    $stmt = $pdo->prepare("UPDATE pages SET content = ?, updated_at = NOW() WHERE id = ? AND admin_id = ?");
    $stmt->execute([$content, $id, $user['id']]);
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    if (!$id) { echo json_encode(['error' => 'ID required']); exit; }
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ? AND admin_id = ?");
    $stmt->execute([$id, $user['id']]);
    $page = $stmt->fetch();
    if (!$page) { echo json_encode(['error' => 'Not found']); exit; }
    echo json_encode($page);
    exit;
}
