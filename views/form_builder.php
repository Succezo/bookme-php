<?php
require_once __DIR__ . "/_init.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'create_form') {
        $id = bin2hex(random_bytes(16));
        $fields = !empty($_POST['fields']) ? json_encode($_POST['fields']) : '[]';
        $pdo->prepare("INSERT INTO forms (id, admin_id, name, title, description, fields, submit_button, success_message, is_active) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $user['id'], $_POST['name'], $_POST['title'] ?? $_POST['name'], $_POST['description'] ?? '', $fields, $_POST['submit_button'] ?? 'Submit', $_POST['success_message'] ?? 'Thank you!', 1]);
        $msg = 'Form created!';
    }
    if ($_POST['action'] === 'update_form') {
        $allowed = ['name', 'title', 'description', 'submit_button', 'success_message', 'is_active'];
        $updates = []; $params = [];
        foreach ($allowed as $f) { if (isset($_POST[$f])) { $updates[] = "$f = ?"; $params[] = $_POST[$f]; } }
        if (isset($_POST['fields'])) { $updates[] = "fields = ?"; $params[] = json_encode($_POST['fields']); }
        if ($updates) { $params[] = $_POST['id']; $params[] = $user['id']; $pdo->prepare("UPDATE forms SET " . implode(',', $updates) . " WHERE id = ? AND admin_id = ?")->execute($params); }
        $msg = 'Form updated';
    }
    if ($_POST['action'] === 'delete_form') {
        $pdo->prepare("DELETE FROM forms WHERE id = ? AND admin_id = ?")->execute([$_POST['id'], $user['id']]);
        $msg = 'Form deleted';
    }
}
$forms = $pdo->prepare("SELECT * FROM forms WHERE admin_id = ? ORDER BY created_at DESC");
$forms->execute([$user['id']]);
$formsList = $forms->fetchAll();
$currentView = 'form_builder'; $pageTitle = 'Form Builder';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Form Builder</h1>
        <p class="text-sm text-gray-500">Build custom forms for your landing pages</p></div>
        <button onclick="openFormBuilder()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i> New Form</button>
    </div>
    <?php if (!empty($msg)): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($formsList as $f): ?>
        <div class="bg-white rounded-xl p-4 border border-gray-100">
            <div class="flex items-start justify-between mb-2">
                <h3 class="font-semibold"><?= htmlspecialchars($f['name']) ?></h3>
                <span class="text-xs px-2 py-1 rounded <?= $f['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>"><?= $f['is_active'] ? 'Active' : 'Inactive' ?></span>
            </div>
            <p class="text-xs text-gray-500 mb-3"><?= htmlspecialchars($f['description'] ?? '') ?></p>
            <div class="text-xs text-gray-400 mb-3">Created <?= htmlspecialchars($f['created_at'] ?? '') ?></div>
            <div class="flex gap-2">
                <button class="text-xs text-brand-600 hover:underline">Edit</button>
                <form method="post" class="inline" onsubmit="return confirm('Delete this form?')">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete_form">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($f['id']) ?>">
                    <button class="text-xs text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($formsList)): ?>
        <div class="col-span-full bg-white rounded-xl p-8 text-center text-gray-400 text-sm border border-gray-100">
            <i class="fas fa-wpforms text-3xl mb-2"></i><p>No forms yet. Create your first form to capture leads.</p>
        </div>
        <?php endif; ?>
    </div>
</div>
