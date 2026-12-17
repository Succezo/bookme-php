<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/roles/index.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$rm = new RoleManager($pdo);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'save':
        $roleId = $_POST['role_id'] ?? '';
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $permissions = $_POST['permissions'] ?? [];

        if ($roleId) {
            $rm->updateRole($roleId, $name, $description, $permissions);
        } else {
            $rm->createRole($adminId, $name, $description, $permissions);
        }
        echo json_encode(['success' => true]);
        break;

    case 'delete':
        $roleId = $_GET['role_id'] ?? '';
        $result = $rm->deleteRole($roleId);
        echo json_encode(['success' => $result]);
        break;

    case 'assign':
        $userId = $_POST['user_id'] ?? '';
        $roles = $_POST['roles'] ?? [];
        if (is_string($roles)) $roles = json_decode($roles, true);
        if (is_string($roles) && str_contains($roles, ',')) $roles = explode(',', $roles);
        $rm->assignMultipleRoles($userId, $roles, $adminId);
        echo json_encode(['success' => true]);
        break;

    case 'list':
        $roles = $rm->getRoles($adminId);
        echo json_encode(['success' => true, 'roles' => $roles]);
        break;

    case 'check_permission':
        $userId = $_GET['user_id'] ?? '';
        $permission = $_GET['permission'] ?? '';
        echo json_encode(['success' => true, 'has_permission' => $rm->hasPermission($userId, $permission)]);
        break;

    case 'seed':
        $rm->seedDefaultRoles($adminId);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
