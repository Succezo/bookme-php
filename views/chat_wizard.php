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

$currentView = 'chat_wizard';
$pageTitle = 'Chat Wizard';
$csrfToken = csrf_token();
include __DIR__ . '/../templates/layout.php';
?>
<div class="flex gap-2 mb-6 border-b border-gray-200">
<?php $tab = $_GET['tab'] ?? 'sessions'; ?>
<?php foreach (['sessions'=>'Sessions','rules'=>'Automation Rules'] as $k=>$v): ?>
  <a href="?view=chat_wizard&tab=<?= $k ?>" class="px-4 py-2 text-sm font-medium border-b-2 <?= $tab===$k?'border-brand-500 text-brand-600':'border-transparent text-gray-500' ?>"><?= $v ?></a>
<?php endforeach; ?>
</div>
