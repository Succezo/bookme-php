<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/microsoft/microsoft365.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$settings = get_admin_settings($adminId);

$token = $settings['ms_access_token'] ?? '';
if (!$token) { echo json_encode(['success' => false, 'error' => 'Not connected']); exit; }

$ms = new Microsoft365(
    $settings['ms_client_id'] ?? '', $settings['ms_client_secret'] ?? '',
    $settings['ms_tenant_id'] ?? 'common', '', $token
);

$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        $files = $ms->listDriveFiles(20);
        echo json_encode(['success' => true, 'files' => $files['value'] ?? []]);
        break;
    case 'upload':
        $content = file_get_contents($_FILES['file']['tmp_name']);
        $result = $ms->uploadFile($_FILES['file']['name'], $content);
        echo json_encode(['success' => true, 'result' => $result]);
        break;
    default:
        echo json_encode(['success' => false]);
}
