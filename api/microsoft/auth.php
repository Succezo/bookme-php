<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/microsoft/microsoft365.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'connect':
        $settings = get_admin_settings($adminId);
        $ms365 = new Microsoft365(
            $settings['ms_client_id'] ?? '',
            $settings['ms_client_secret'] ?? '',
            $settings['ms_tenant_id'] ?? 'common',
            rtrim(($settings['site_url'] ?? $_SERVER['HTTP_HOST']), '/') . '/api/microsoft/callback.php'
        );
        $scopes = [
            'Mail.ReadWrite', 'Mail.Send', 'Calendars.ReadWrite', 'Contacts.ReadWrite',
            'Files.ReadWrite', 'OnlineMeetings.ReadWrite', 'Team.ReadBasicAll',
            'Sites.Read.All', 'User.ReadWrite.All', 'Directory.ReadWrite.All'
        ];
        $url = $ms365->getAuthUrl($scopes);
        echo json_encode(['success' => true, 'auth_url' => $url]);
        break;

    case 'disconnect':
        $pdo->prepare("UPDATE settings SET value='' WHERE admin_id=? AND key LIKE 'ms_%'")->execute([$adminId]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
