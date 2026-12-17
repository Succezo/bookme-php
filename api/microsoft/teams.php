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

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'list_teams':
        $teams = $ms->listTeams();
        echo json_encode(['success' => true, 'teams' => $teams['value'] ?? []]);
        break;
    case 'create_meeting':
        $meeting = $ms->createTeamsMeeting(
            $_POST['subject'] ?? '',
            $_POST['start'] ?? '',
            $_POST['end'] ?? '',
            $_POST['attendees'] ?? []
        );
        $joinUrl = $meeting['joinUrl'] ?? $meeting['joinUrl'] ?? '';
        echo json_encode(['success' => true, 'join_url' => $joinUrl, 'meeting' => $meeting]);
        break;
    case 'send_message':
        $msg = $ms->sendTeamsMessage($_POST['team_id'], $_POST['channel_id'], $_POST['message']);
        echo json_encode(['success' => true, 'result' => $msg]);
        break;
    default:
        echo json_encode(['success' => false]);
}
