<?php
/**
 * Shared view initializer - included at the top of every admin view.
 * Sets up $user, $csrfToken, $siteName, $themeColor, $settings, $pdo.
 */
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../includes/functions.php';
    require_once __DIR__ . '/../includes/security.php';
}

// camelCase aliases used in views
if (!function_exists('requireAuth')) {
    function requireAuth() { return require_auth(); }
}
if (!function_exists('csrfToken')) {
    function csrfToken() { return csrf_token(); }
}
if (!function_exists('requireCsrfToken')) {
    function requireCsrfToken() { return verify_csrf(); }
}

$pdo = Database::getConnection();
$user = null;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id, email, name, role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
if (!$user) { header('Location: /login.php'); exit; }

$csrfToken = csrfToken();
$siteName = get_setting('site_name', 'BookMe');
$themeColor = get_setting('theme_color', '#3b82f6');
$settings = get_admin_settings('global');
