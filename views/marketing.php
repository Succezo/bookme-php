<?php
require_once __DIR__ . '/../includes/functions.php';
$pdo = Database::getConnection();
$user = null;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id, email, name, role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
if (!$user) { header("Location: /login.php"); exit; }

$currentView = 'marketing';
$pageTitle = 'Marketing';
$csrfToken = csrf_token();
include __DIR__ . '/../templates/layout.php';
?>
