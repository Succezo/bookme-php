<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
guard_api();
$pdo = Database::getConnection();
$action = $_GET['action'] ?? '';
try {
    switch ($action) {
        case 'list':
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE is_active = 1 ORDER BY name"); $stmt->execute();
            json_response(['success' => true, 'customers' => $stmt->fetchAll()]);
            break;
        case 'get':
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            json_response(['success' => true, 'customer' => $stmt->fetch()]);
            break;
        default:
            json_response(['success' => true, 'endpoints' => ['list', 'get']]);
    }
} catch (Exception $e) {
    http_response_code(500);
    json_response(['success' => false, 'error' => $e->getMessage()]);
}
