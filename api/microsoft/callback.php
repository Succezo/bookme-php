<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/microsoft/microsoft365.php';

$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);

if (!isset($_GET['code'])) {
    header('Location: /admin.php?view=microsoft'); exit;
}

$settings = get_admin_settings($adminId);
$ms365 = new Microsoft365(
    $settings['ms_client_id'] ?? '',
    $settings['ms_client_secret'] ?? '',
    $settings['ms_tenant_id'] ?? 'common',
    rtrim(($settings['site_url'] ?? $_SERVER['HTTP_HOST']), '/') . '/api/microsoft/callback.php'
);

$tokenData = $ms365->exchangeCode($_GET['code']);

if ($tokenData['access_token']) {
    $stmt = $pdo->prepare("INSERT INTO settings (id, admin_id, `key`, value, group_key, created_at) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE value=VALUES(value)");
    $stmt->execute([bin2hex(random_bytes(8)), $adminId, 'ms_access_token', $tokenData['access_token'], 'microsoft']);
    if ($tokenData['refresh_token']) {
        $stmt->execute([bin2hex(random_bytes(8)), $adminId, 'ms_refresh_token', $tokenData['refresh_token'], 'microsoft']);
    }
    header('Location: /admin.php?view=microsoft&msg=connected');
} else {
    header('Location: /admin.php?view=microsoft&msg=failed');
}
exit;
