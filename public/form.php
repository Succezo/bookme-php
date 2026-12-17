<?php if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = Database::getConnection();
$formId = $_GET['form'] ?? '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { die('Invalid request'); }
    $stmt = $pdo->prepare("SELECT * FROM contact_forms WHERE id = ? AND is_active = 1");
    $stmt->execute([$formId]);
    $form = $stmt->fetch();
    if ($form) {
        $fields = json_decode($form['fields'] ?? '[]', true) ?: [];
        $data = [];
        foreach ($fields as $field) {
            $key = $field['name'] ?? $field['id'] ?? '';
            $data[$key] = sanitize($_POST[$key] ?? '');
        }
        $stmt = $pdo->prepare("INSERT INTO form_submissions (form_id, data) VALUES (?, ?)");
        $stmt->execute([$formId, json_encode($data)]);
        $success = $form['success_message'] ?? 'Thank you for your submission!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Form - <?= htmlspecialchars(get_setting('site_name', 'BookMe')) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<style>body{font-family:-apple-system,sans-serif}</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<?php if ($success): ?>
<div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-8 text-center">
  <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-check text-green-600 text-2xl"></i></div>
  <h2 class="text-xl font-bold text-gray-800">Thank You!</h2>
  <p class="text-gray-600 mt-2"><?= htmlspecialchars($success) ?></p>
</div>
<?php else: ?>
<?php if ($formId && $form ?? false): ?>
<div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
  <h2 class="text-xl font-bold mb-1"><?= htmlspecialchars($form['name']) ?></h2>
  <p class="text-sm text-gray-500 mb-4"><?= htmlspecialchars($form['description'] ?? '') ?></p>
  <form method="POST" class="space-y-3">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <?php foreach ($fields as $field): $name = $field['name'] ?? $field['id'] ?? ''; $label = $field['label'] ?? $name; $type = $field['type'] ?? 'text'; ?>
    <div>
      <label class="block text-sm font-medium mb-1"><?= htmlspecialchars($label) ?></label>
      <?php if ($type === 'textarea'): ?>
        <textarea name="<?= htmlspecialchars($name) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" rows="3"></textarea>
      <?php else: ?>
        <input type="<?= htmlspecialchars($type) ?>" name="<?= htmlspecialchars($name) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" <?= $field['required'] ? 'required' : '' ?>>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <button type="submit" class="w-full bg-brand-600 text-white py-2 rounded-lg hover:bg-brand-700 text-sm">Submit</button>
  </form>
</div>
<?php else: ?>
<p class="text-gray-500">Form not found.</p>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
