<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/google/google_workspace.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$action = $_GET['action'] ?? '';

$settings = get_admin_settings($adminId);
$token = $settings['google_access_token'] ?? '';

if (!$token) { echo json_encode(['success' => false, 'error' => 'Not connected']); exit; }

$gw = new GoogleWorkspace(
    $settings['google_client_id'] ?? '',
    $settings['google_client_secret'] ?? '',
    rtrim(($settings['site_url'] ?? $_SERVER['HTTP_HOST']), '/') . '/api/google/auth/callback',
    $token
);

$result = ['success' => true];

switch ($action) {
    case 'test':
        $service = $_GET['service'] ?? 'gmail';
        $profile = $gw->getProfile();
        $result['message'] = $profile['name'] ?? 'Connected: ' . $service;
        break;
    case 'sync_contacts':
        $result = $gw->syncContacts($pdo, $adminId);
        break;
    case 'sync_calendar':
        $events = $gw->listCalendarEvents(20);
        $synced = 0;
        foreach ($events['items'] ?? [] as $event) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO external_events (id, admin_id, source, external_id, title, start_time, end_time, created_at) VALUES (?,?,?,?,?,?,?,NOW())");
            $stmt->execute([bin2hex(random_bytes(16)), $adminId, 'google_calendar', $event['id'] ?? '', $event['summary'] ?? '', $event['start']['dateTime'] ?? '', $event['end']['dateTime'] ?? '']);
            $synced++;
        }
        $result['synced'] = $synced;
        break;
    case 'list_drive':
        $result['files'] = $gw->listFiles();
        break;
    default:
        $result['success'] = false;
        $result['error'] = 'Unknown action';
}

echo json_encode($result);
