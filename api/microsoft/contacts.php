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

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

switch ($action) {
    case 'list':
        $contacts = $ms->listContacts(50);
        echo json_encode(['success' => true, 'contacts' => $contacts['value'] ?? []]);
        break;
    case 'sync':
        $contacts = $ms->listContacts(200);
        $synced = 0;
        foreach ($contacts['value'] ?? [] as $c) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO outlook_contacts (id, admin_id, first_name, last_name, email, phone, company, title, outlook_id, created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())");
            $stmt->execute([
                bin2hex(random_bytes(16)), $adminId,
                $c['givenName'] ?? '', $c['surname'] ?? '',
                $c['emailAddresses'][0]['address'] ?? '',
                $c['businessPhones'][0] ?? '',
                $c['companyName'] ?? '', $c['jobTitle'] ?? '',
                $c['id'] ?? ''
            ]);
            $synced++;
        }
        echo json_encode(['success' => true, 'synced' => $synced]);
        break;
    default:
        echo json_encode(['success' => false]);
}
