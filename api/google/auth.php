<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/google/google_workspace.php';
require_once __DIR__ . '/../../includes/google/google_my_business.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'connect':
        $settings = get_admin_settings($adminId);
        $clientId = $settings['google_client_id'] ?? '';
        $clientSecret = $settings['google_client_secret'] ?? '';
        $redirectUri = rtrim(($settings['site_url'] ?? $_SERVER['HTTP_HOST']), '/') . '/api/google/auth/callback';

        $gw = new GoogleWorkspace($clientId, $clientSecret, $redirectUri);
        $_SESSION['google_auth_state'] = bin2hex(random_bytes(16));
        $scope = implode(' ', [
            'openid', 'profile', 'email',
            'https://www.googleapis.com/auth/gmail.send',
            'https://www.googleapis.com/auth/gmail.readonly',
            'https://www.googleapis.com/auth/calendar',
            'https://www.googleapis.com/auth/drive.file',
            'https://www.googleapis.com/auth/contacts',
            'https://www.googleapis.com/auth/contacts.other.readonly'
        ]);
        $authUrl = $gw->getAuthUrl($scope);
        echo json_encode(['success' => true, 'auth_url' => $authUrl]);
        break;

    case 'disconnect':
        $pdo->prepare("UPDATE settings SET value='' WHERE admin_id=? AND key IN ('google_access_token','google_refresh_token','google_client_id','google_client_secret')")->execute([$adminId]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
