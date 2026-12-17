<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'save_config':
        $fields = ['ms_client_id', 'ms_client_secret', 'ms_tenant_id', 'ms_redirect_uri'];
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $stmt = $pdo->prepare("INSERT INTO settings (id, admin_id, `key`, value, group_key, created_at) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE value=VALUES(value)");
                $stmt->execute([bin2hex(random_bytes(8)), $adminId, $field, $_POST[$field], 'microsoft']);
            }
        }
        echo json_encode(['success' => true, 'message' => 'Configuration saved']);
        break;
    default:
        echo json_encode(['success' => false]);
}
