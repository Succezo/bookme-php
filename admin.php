<?php
require_once __DIR__ . '/.admin-headers.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/landing.php';

$pdo = Database::getConnection();
$user = null;
enforce_session_security();
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id, email, name, role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
if (!$user) { header('Location: /login.php'); exit; }

$view = $_GET['view'] ?? 'dashboard';
$allowedViews = ['dashboard','bookings','pos','inventory','customers','billing','labels','reports','industry_templates','landing_builder','form_builder','chat_wizard','whatsapp','meetings','payments','shipments','google','microsoft','roles','settings','team','finance','marketing','integrations','resources','tools','shop'];
if (!in_array($view, $allowedViews)) $view = 'dashboard';

// Check for subdirectory views (e.g. views/google/index.php) first, then flat files
$viewFile = __DIR__ . '/views/' . $view . '/index.php';
if (!file_exists($viewFile)) {
    $viewFile = __DIR__ . '/views/' . $view . '.php';
}
if (!file_exists($viewFile)) { http_response_code(404); echo "View not found"; exit; }

$siteName = get_setting('site_name', 'BookMe');
$themeColor = get_setting('theme_color', '#3b82f6');
$csrfToken = csrfToken();
$currentView = $view;
$pageTitle = ucfirst(str_replace('_', ' ', $view));

include $viewFile;
