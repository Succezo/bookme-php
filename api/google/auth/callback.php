<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/security_guard.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../includes/google/google_workspace.php';

$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);

if (!isset($_GET['code'])) {
    header('Location: /admin.php?view=google'); exit;
}

$settings = get_admin_settings($adminId);
$clientId = $settings['google_client_id'] ?? '';
$clientSecret = $settings['google_client_secret'] ?? '';
$redirectUri = rtrim(($settings['site_url'] ?? $_SERVER['HTTP_HOST']), '/') . '/api/google/auth/callback';

$gw = new GoogleWorkspace($clientId, $clientSecret, $redirectUri);
$tokenData = $gw->exchangeCode($_GET['code']);

if ($tokenData['access_token']) {
    $stmt = $pdo->prepare("INSERT INTO settings (id, admin_id, `key`, value, group_key, created_at) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE value=VALUES(value)");
    $stmt->execute([bin2hex(random_bytes(8)), $adminId, 'google_access_token', $tokenData['access_token'], 'google']);
    if ($tokenData['refresh_token']) {
        $stmt->execute([bin2hex(random_bytes(8)), $adminId, 'google_refresh_token', $tokenData['refresh_token'], 'google']);
    }
    header('Location: /admin.php?view=google&msg=connected');
} else {
    header('Location: /admin.php?view=google&msg=failed');
}
exit;
