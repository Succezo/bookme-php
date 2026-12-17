<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$userId = $_SESSION['user_id'] ?? 0;
if ($userId && function_exists('audit_log')) {
    audit_log($userId, 'logout', 'admin', $userId);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
if (!empty($_COOKIE['remember_token'])) {
    try {
        $pdo = Database::getConnection();
        $pdo->prepare("DELETE FROM api_tokens WHERE token = ? AND name = 'remember-me'")->execute([$_COOKIE['remember_token']]);
    } catch (Exception $e) {}
    setcookie('remember_token', '', time() - 3600, '/');
}
session_destroy();
header('Location: /login.php');
exit;
